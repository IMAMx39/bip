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
     * Interface labels: name => [translation key, default text without translation].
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
     * To place once in base.html.twig, right before </body>.
     *
     * @param bool|null $sound   sound of the toasts on this page (null = bip.feedback.sound configuration)
     * @param bool|null $vibrate vibration on this page (null = bip.feedback.vibrate configuration)
     */
    public function renderToaster(?string $position = null, ?bool $sound = null, ?bool $vibrate = null): string
    {
        $position ??= $this->options['position'];
        if (!\in_array($position, self::POSITIONS, true)) {
            throw new \InvalidArgumentException(\sprintf('Unknown position "%s". Possible values: %s.', $position, implode(', ', self::POSITIONS)));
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
     * Translated interface label (Close button, Cancel…), in the language of the request.
     */
    public function label(string $name): string
    {
        if (!isset(self::LABELS[$name])) {
            throw new \InvalidArgumentException(\sprintf('Unknown label "%s". Possible values: %s.', $name, implode(', ', array_keys(self::LABELS))));
        }

        [$key, $default] = self::LABELS[$name];
        if (null === $this->translator) {
            return $default;
        }

        $label = $this->translator->trans($key, [], self::TRANSLATION_DOMAIN);

        // Language without a Bip catalogue and without a fallback language: the translator returns the key
        return $label === $key ? $default : $label;
    }

    /**
     * Subscription of the logged-in user to their private Mercure topic (including the authorization cookie).
     *
     * @return array{hub: string, topic: string, protocol: string}|false
     */
    private function mercureSubscription(): array|false
    {
        // Before reading the user: that alone makes the page private (no more shared HTTP cache)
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
                // Hub on another domain (page on localhost, hub on 127.0.0.1), or "__Secure-" cookie with a hub
                // over HTTP: without the cookie, the hub would refuse the subscription.
                // The page is still displayed, without real-time toasts.
                $this->logger?->warning('Bip: real-time toasts are disabled on this page, the Mercure authorization cookie could not be created: {error}', [
                    'error' => $e->getMessage(),
                    'exception' => $e,
                ]);

                return false;
            }
        }

        return ['hub' => $this->publisher->getPublicUrl(), 'topic' => $topic, 'protocol' => $this->publisher->getProtocolVersion()];
    }

    /**
     * Reminder shown on every page while a user is being impersonated (switch_user), with an Exit button.
     * Same id on every page: with Turbo, the toast already displayed is kept as is.
     *
     * @return list<array<string, mixed>>
     */
    private function impersonationReminder(): array
    {
        $security = $this->options['security'] ?? null;
        // Before reading the user: that alone makes the page private (no more shared HTTP cache)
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
                throw new \LogicException('bip.auto_errors.login_route requires the Routing component.');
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
            // Keep the page rather than letting Turbo show the error page (the toast would be lost)
            'keepPage' => $config['keep_page'] ?? true,
            // Debug mode, automatic setting: a 5xx still shows the Symfony exception page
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
