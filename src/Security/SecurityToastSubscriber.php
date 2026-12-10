<?php

declare(strict_types=1);

namespace Imamx95\Bip\Security;

use Imamx95\Bip\Toast\Toast;
use Imamx95\Bip\Toast\Toaster;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Core\Authentication\AuthenticationTrustResolver;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\SwitchUserToken;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Http\Authenticator\RememberMeAuthenticator;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;
use Symfony\Component\Security\Http\Event\LogoutEvent;
use Symfony\Component\Security\Http\Event\SwitchUserEvent;
use Symfony\Component\Security\Http\SecurityEvents;

/**
 * Toasts de connexion, de déconnexion, de page protégée et de fin de prise de contrôle d'un compte.
 * Le rappel « Vous agissez en tant que… » est rendu par {{ bip_toaster() }} (voir BipRuntime).
 *
 * @internal
 */
final class SecurityToastSubscriber implements EventSubscriberInterface
{
    private const LOGIN_REQUIRED = '_bip_login_required';

    /** Jeton intermédiaire de scheb/2fa-bundle : la connexion n'est pas terminée */
    private const TWO_FACTOR_TOKEN = 'Scheb\TwoFactorBundle\Security\Authentication\Token\TwoFactorTokenInterface';

    private readonly AuthenticationTrustResolver $trustResolver;

    /**
     * @param array{firewalls: list<string>, login: bool, logout: bool, login_required: bool, switch_user: bool, user_name: string|null, remember_me: bool} $config
     */
    public function __construct(
        private readonly Toaster $toaster,
        private readonly array $config,
        private readonly ?TokenStorageInterface $tokenStorage = null,
        private readonly ?Security $security = null,
    ) {
        $this->trustResolver = new AuthenticationTrustResolver();
    }

    public static function getSubscribedEvents(): array
    {
        return [
            LoginSuccessEvent::class => 'onLoginSuccess',
            // Après SessionLogoutListener (priorité 0), qui vide la session
            LogoutEvent::class => ['onLogout', -64],
            SecurityEvents::SWITCH_USER => 'onSwitchUser',
            // Avant l'ExceptionListener du pare-feu (priorité 1), qui redirige vers la connexion
            KernelEvents::EXCEPTION => ['onKernelException', 2],
            KernelEvents::RESPONSE => 'onKernelResponse',
        ];
    }

    public function onLoginSuccess(LoginSuccessEvent $event): void
    {
        $token = $event->getAuthenticatedToken();

        if (!$this->config['login']
            || !$this->watches($event->getFirewallName())
            || (!$this->config['remember_me'] && $event->getAuthenticator() instanceof RememberMeAuthenticator)
            || (interface_exists(self::TWO_FACTOR_TOKEN) && is_a($token, self::TWO_FACTOR_TOKEN))
            || $this->isStateless($event->getRequest())
        ) {
            return;
        }

        $user = $token->getUser();
        if (!$user instanceof UserInterface) {
            return;
        }

        $this->toaster->add(Toast::success(new BipMessage('bip.security.welcome', 'Welcome, %name%', ['%name%' => UserName::of($user, $this->config['user_name'])])));
    }

    public function onLogout(LogoutEvent $event): void
    {
        if ($this->config['logout'] && $this->watchesRequest($event->getRequest())) {
            $this->toaster->add(Toast::info(new BipMessage('bip.security.logged_out', 'You have been logged out.')));
        }
    }

    public function onSwitchUser(SwitchUserEvent $event): void
    {
        $token = $event->getToken();

        // Retour au compte d'origine : le jeton n'est plus un SwitchUserToken
        if ($this->config['switch_user'] && null !== $token && !$token instanceof SwitchUserToken && $this->watchesRequest($event->getRequest())) {
            $this->toaster->add(Toast::info(new BipMessage('bip.security.impersonation_ended', 'You are back on your account.')));
        }
    }

    public function onKernelException(ExceptionEvent $event): void
    {
        if (!$this->config['login_required'] || !$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        if ($request->isXmlHttpRequest() || !$this->watchesRequest($request) || !$this->requiresLogin($event->getThrowable())) {
            return;
        }

        $request->attributes->set(self::LOGIN_REQUIRED, true);
    }

    /**
     * Le toast n'est ajouté que si le pare-feu redirige vers la connexion (pas pour une réponse 401 d'API).
     */
    public function onKernelResponse(ResponseEvent $event): void
    {
        $request = $event->getRequest();
        if (!$event->isMainRequest() || !$request->attributes->getBoolean(self::LOGIN_REQUIRED)) {
            return;
        }

        $request->attributes->remove(self::LOGIN_REQUIRED);
        if ($event->getResponse()->isRedirection()) {
            $this->toaster->add(Toast::warning(new BipMessage('bip.security.login_required', 'Log in to access this page.')));
        }
    }

    /**
     * Même parcours que l'ExceptionListener du pare-feu : il redirige vers la connexion pour une
     * AuthenticationException, ou un accès refusé à un utilisateur qui n'est pas pleinement connecté.
     */
    private function requiresLogin(\Throwable $exception): bool
    {
        do {
            if ($exception instanceof AuthenticationException) {
                return true;
            }
            if ($exception instanceof AccessDeniedException) {
                return !$this->trustResolver->isFullFledged($this->tokenStorage?->getToken());
            }
        } while (null !== $exception = $exception->getPrevious());

        return false;
    }

    private function watchesRequest(Request $request): bool
    {
        $firewall = $this->security?->getFirewallConfig($request);
        if (null !== $firewall && $firewall->isStateless()) {
            return false;
        }

        return [] === $this->config['firewalls'] || (null !== $firewall && \in_array($firewall->getName(), $this->config['firewalls'], true));
    }

    private function watches(string $firewallName): bool
    {
        return [] === $this->config['firewalls'] || \in_array($firewallName, $this->config['firewalls'], true);
    }

    private function isStateless(Request $request): bool
    {
        return true === $this->security?->getFirewallConfig($request)?->isStateless();
    }
}
