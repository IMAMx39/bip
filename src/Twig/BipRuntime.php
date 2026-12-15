<?php

declare(strict_types=1);

namespace Imamx95\Bip\Twig;

use Imamx95\Bip\Mercure\ToastPublisher;
use Imamx95\Bip\Security\BipMessage;
use Imamx95\Bip\Security\UserName;
use Imamx95\Bip\Toast\Toast;
use Imamx95\Bip\Toast\Toaster;
use Imamx95\Bip\Turbo\ToastStream;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Mercure\Authorization;
use Symfony\Component\Mercure\Exception\ExceptionInterface as MercureException;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\SwitchUserToken;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Http\Impersonate\ImpersonateUrlGenerator;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Environment;
use Twig\Extension\RuntimeExtensionInterface;

final class BipRuntime implements RuntimeExtensionInterface
{
    public const POSITIONS = ['top-left', 'top-center', 'top-right', 'bottom-left', 'bottom-center', 'bottom-right'];

    public const TRANSLATION_DOMAIN = 'bip';

    /**
     * Libellés de l'interface : nom => [clé de traduction, texte par défaut sans traduction].
     */
    public const LABELS = [
        'close' => ['bip.close', 'Close'],
        'dismiss' => ['bip.dismiss', 'Dismiss'],
        'confirm' => ['bip.confirm', 'Confirm'],
        'cancel' => ['bip.cancel', 'Cancel'],
        'confirmTitle' => ['bip.confirm_title', 'Confirm?'],
        'notifications' => ['bip.notifications', 'Notifications'],
        'serverError' => ['bip.error.server', 'Something went wrong. Please try again.'],
        'networkError' => ['bip.error.network', 'Unable to reach the server.'],
        'sessionExpired' => ['bip.error.session_expired', 'Your session has expired.'],
        'login' => ['bip.error.login', 'Log in again'],
        'forbidden' => ['bip.error.forbidden', 'You are not allowed to do this.'],
        'offline' => ['bip.offline', 'You are offline.'],
        'online' => ['bip.online', 'Back online.'],
        'required' => ['bip.required', 'This field is required.'],
    ];

    /**
     * @param array{position: string, max_visible: int, stack?: string, spring?: array{stiffness: float|int, damping: float|int}, durations: array<string, int|null>, turbo_confirm: bool, security?: array{enabled: bool, firewalls: list<string>, switch_user: bool, user_name: string|null}, feedback?: array{sound: bool, vibrate: bool, volume: float|int, types: list<string>, sounds: array<string, string>}, auto_errors?: array{enabled: bool, server_error: bool, network: bool, forbidden: bool, session_expired: bool, login_route: string|null, offline: bool, keep_page?: bool|null}, debug?: bool} $options
     */
    public function __construct(
        private readonly Environment $twig,
        private readonly Toaster $toaster,
        private readonly array $options,
        private readonly ?TranslatorInterface $translator = null,
        private readonly ?UrlGeneratorInterface $urlGenerator = null,
        private readonly ?ToastPublisher $publisher = null,
        private readonly ?TokenStorageInterface $tokenStorage = null,
        private readonly ?Authorization $mercureAuthorization = null,
        private readonly ?RequestStack $requestStack = null,
        private readonly ?ImpersonateUrlGenerator $impersonateUrlGenerator = null,
        private readonly ?LoggerInterface $logger = null,
    ) {
    }

    /**
     * À placer une fois dans base.html.twig, juste avant </body>.
     *
     * @param bool|null $sound   son des toasts sur cette page (null = configuration bip.feedback.sound)
     * @param bool|null $vibrate vibration sur cette page (null = configuration bip.feedback.vibrate)
     */
    public function renderToaster(?string $position = null, ?bool $sound = null, ?bool $vibrate = null): string
    {
        $position ??= $this->options['position'];
        if (!\in_array($position, self::POSITIONS, true)) {
            throw new \InvalidArgumentException(\sprintf('Position "%s" inconnue. Valeurs possibles : %s.', $position, implode(', ', self::POSITIONS)));
        }

        return $this->twig->render('@Bip/toaster.html.twig', [
            'id' => ToastStream::TARGET_ID,
            'options' => [
                'position' => $position,
                'maxVisible' => $this->options['max_visible'],
                'stack' => $this->options['stack'] ?? 'expanded',
                'spring' => $this->options['spring'] ?? ['stiffness' => 380, 'damping' => 30],
                'durations' => $this->options['durations'],
                'turboConfirm' => $this->options['turbo_confirm'],
                'labels' => $this->labels(),
                'autoErrors' => $this->autoErrors(),
                'mercure' => $this->mercureSubscription(),
                'feedback' => $this->feedback($sound, $vibrate),
            ],
            'payload' => [
                ...$this->impersonationReminder(),
                ...array_map(static fn (Toast $t): array => $t->toArray(), $this->toaster->consume()),
            ],
        ]);
    }

    public function renderToastStream(Toast ...$toasts): string
    {
        return $this->toaster->stream(...$toasts);
    }

    /**
     * Libellé traduit de l'interface (bouton Fermer, Annuler…), dans la langue de la requête.
     */
    public function label(string $name): string
    {
        if (!isset(self::LABELS[$name])) {
            throw new \InvalidArgumentException(\sprintf('Libellé "%s" inconnu. Valeurs possibles : %s.', $name, implode(', ', array_keys(self::LABELS))));
        }

        [$key, $default] = self::LABELS[$name];
        if (null === $this->translator) {
            return $default;
        }

        $label = $this->translator->trans($key, [], self::TRANSLATION_DOMAIN);

        // Langue sans catalogue Bip et sans langue de repli : le traducteur renvoie la clé
        return $label === $key ? $default : $label;
    }

    /**
     * Abonnement de l'utilisateur connecté à son topic Mercure privé (cookie d'autorisation compris).
     *
     * @return array{hub: string, topic: string, protocol: string}|false
     */
    private function mercureSubscription(): array|false
    {
        // Avant de lire l'utilisateur : cela suffit à rendre la page privée (plus de cache HTTP partagé)
        if (null === $this->publisher) {
            return false;
        }

        $user = $this->tokenStorage?->getToken()?->getUser();
        if (!$user instanceof UserInterface) {
            return false;
        }

        $topic = $this->publisher->topicFor($user);
        $request = $this->requestStack?->getCurrentRequest();
        if (null !== $request && null !== $this->mercureAuthorization) {
            try {
                $this->mercureAuthorization->setCookie($request, [$topic], [], [], $this->publisher->getHubName());
            } catch (MercureException $e) {
                // Hub sur un autre domaine (page sur localhost, hub sur 127.0.0.1), ou cookie « __Secure- » avec un hub
                // en HTTP : sans cookie, le hub refuserait l'abonnement.
                // La page reste affichée, sans les toasts temps réel.
                $this->logger?->warning('Bip : toasts temps réel désactivés sur cette page, le cookie d\'autorisation Mercure n\'a pas pu être créé : {error}', [
                    'error' => $e->getMessage(),
                    'exception' => $e,
                ]);

                return false;
            }
        }

        return ['hub' => $this->publisher->getPublicUrl(), 'topic' => $topic, 'protocol' => $this->publisher->getProtocolVersion()];
    }

    /**
     * Rappel affiché à chaque page tant qu'un compte est pris en main (switch_user), avec un bouton Quitter.
     * Même id à chaque page : avec Turbo, le toast déjà affiché est conservé tel quel.
     *
     * @return list<array<string, mixed>>
     */
    private function impersonationReminder(): array
    {
        $security = $this->options['security'] ?? null;
        // Avant de lire l'utilisateur : cela suffit à rendre la page privée (plus de cache HTTP partagé)
        if (null === $security || !$security['enabled'] || !$security['switch_user']) {
            return [];
        }

        $token = $this->tokenStorage?->getToken();
        if (!$token instanceof SwitchUserToken) {
            return [];
        }
        if ([] !== $security['firewalls'] && !\in_array($token->getFirewallName(), $security['firewalls'], true)) {
            return [];
        }

        $user = $token->getUser();
        if (!$user instanceof UserInterface) {
            return [];
        }

        $toast = Toast::warning(new BipMessage('bip.security.impersonating', 'You are acting as %name%', ['%name%' => UserName::of($user, $security['user_name'])]))
            ->id('bip-switch-user')
            ->persistent()
            ->silent();

        $exitPath = $this->impersonateUrlGenerator?->generateExitPath() ?? '';
        if ('' !== $exitPath) {
            $toast = $toast->action(new BipMessage('bip.security.exit_impersonation', 'Exit'), $exitPath);
        }

        return [$this->toaster->normalize($toast)];
    }

    /**
     * @return array{sound: bool, vibrate: bool, volume: float, types: list<string>, sounds: array<string, string>}
     */
    private function feedback(?bool $sound, ?bool $vibrate): array
    {
        $config = $this->options['feedback'] ?? ['sound' => false, 'vibrate' => false, 'volume' => 0.4, 'types' => ['error', 'warning', 'success'], 'sounds' => []];

        return [
            'sound' => $sound ?? $config['sound'],
            'vibrate' => $vibrate ?? $config['vibrate'],
            'volume' => (float) $config['volume'],
            'types' => $config['types'],
            'sounds' => $config['sounds'],
        ];
    }

    /**
     * @return array{serverError: bool, network: bool, forbidden: bool, sessionExpired: bool, loginUrl: string|null, offline: bool, keepPage: bool, exceptionPage: bool}|false
     */
    private function autoErrors(): array|false
    {
        $config = $this->options['auto_errors'] ?? null;
        if (null === $config || !$config['enabled']) {
            return false;
        }

        $loginUrl = null;
        if (null !== $config['login_route']) {
            if (null === $this->urlGenerator) {
                throw new \LogicException('bip.auto_errors.login_route demande le composant Routing.');
            }
            $loginUrl = $this->urlGenerator->generate($config['login_route']);
        }

        return [
            'serverError' => $config['server_error'],
            'network' => $config['network'],
            'forbidden' => $config['forbidden'],
            'sessionExpired' => $config['session_expired'],
            'loginUrl' => $loginUrl,
            'offline' => $config['offline'],
            // Garder la page plutôt que laisser Turbo afficher la page d'erreur (le toast serait perdu)
            'keepPage' => $config['keep_page'] ?? true,
            // Mode debug, réglage automatique : une 5xx affiche quand même la page d'exception de Symfony
            'exceptionPage' => null === ($config['keep_page'] ?? null) && ($this->options['debug'] ?? false),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function labels(): array
    {
        $labels = [];
        foreach (array_keys(self::LABELS) as $name) {
            $labels[$name] = $this->label($name);
        }

        return $labels;
    }
}
