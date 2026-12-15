<?php

declare(strict_types=1);

namespace Imamx95\Bip\Tests\Integration;

use Imamx95\Bip\Test\BipAssertionsTrait;
use Imamx95\Bip\Tests\Integration\Fixtures\TestKernel;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;

final class SecurityToastsTest extends WebTestCase
{
    use BipAssertionsTrait;

    /** @var array<string, mixed> */
    private static array $bip = ['security' => true];

    /** @var array<string, mixed> */
    private static array $framework = [];

    /** @param array<string, mixed> $options */
    protected static function createKernel(array $options = []): KernelInterface
    {
        return new TestKernel(self::$bip, self::$framework, securityConfig: [
            'password_hashers' => [PasswordAuthenticatedUserInterface::class => 'plaintext'],
            'providers' => ['users' => ['memory' => ['users' => [
                'imam@exemple.fr' => ['password' => 'secret', 'roles' => ['ROLE_USER', 'ROLE_ALLOWED_TO_SWITCH']],
                'paul@exemple.fr' => ['password' => 'secret', 'roles' => ['ROLE_USER']],
            ]]]],
            'firewalls' => [
                'api' => ['pattern' => '^/api', 'stateless' => true, 'http_basic' => true, 'provider' => 'users'],
                'main' => [
                    'lazy' => true,
                    'provider' => 'users',
                    'form_login' => ['login_path' => 'login', 'check_path' => 'login', 'enable_csrf' => false, 'default_target_path' => '/page'],
                    'logout' => ['path' => 'logout', 'target' => '/page'],
                    'switch_user' => true,
                    'remember_me' => ['secret' => 'test', 'always_remember_me' => true],
                ],
            ],
            'access_control' => [
                ['path' => '^/admin', 'roles' => 'ROLE_USER'],
                ['path' => '^/api', 'roles' => 'ROLE_USER'],
            ],
        ]);
    }

    protected function tearDown(): void
    {
        self::$bip = ['security' => true];
        self::$framework = [];
        parent::tearDown();
    }

    /**
     * Lire l'utilisateur connecté suffit à rendre la page privée, même avec un pare-feu lazy et sans session démarrée.
     *
     * @param array<string, mixed> $bip
     */
    #[DataProvider('cacheability')]
    public function testPublicPageOfAnAnonymousVisitor(array $bip, bool $public): void
    {
        self::$bip = $bip;
        $client = static::createClient();
        $this->makeResponsesPublic($client);
        $client->request('GET', '/page');

        self::assertStringContainsString('id="bip-toaster"', (string) $client->getResponse()->getContent());
        self::assertSame($public, $client->getResponse()->headers->hasCacheControlDirective('public'));
        self::assertSame(!$public, $client->getResponse()->headers->hasCacheControlDirective('private'));
    }

    /**
     * @return iterable<string, array{array<string, mixed>, bool}>
     */
    public static function cacheability(): iterable
    {
        yield 'configuration par défaut' => [[], true];
        yield 'toasts de sécurité sans rappel switch_user' => [['security' => ['switch_user' => false]], true];
        // Le contenu dépend de l'utilisateur : la page ne doit pas être partagée
        yield 'rappel switch_user' => [['security' => true], false];
    }

    public function testPageOfALoggedInUserStaysPrivate(): void
    {
        self::$bip = [];
        $client = $this->logIn();
        $this->makeResponsesPublic($client);
        $client->request('GET', '/page');

        self::assertTrue($client->getResponse()->headers->hasCacheControlDirective('private'));
    }

    private function makeResponsesPublic(KernelBrowser $client): void
    {
        $client->disableReboot();
        $client->getContainer()->get('event_dispatcher')->addListener(
            KernelEvents::RESPONSE,
            static fn (ResponseEvent $event) => $event->getResponse()->setPublic()->setSharedMaxAge(600),
        );
    }

    public function testProtectedPageAsksToLogIn(): void
    {
        $client = static::createClient();
        $client->request('GET', '/admin');
        self::assertResponseRedirects('http://localhost/login');

        $client->followRedirect();
        self::assertToastDisplayed('warning', 'Log in to access this page.');
    }

    public function testWelcomeAfterLoginThenLoggedOut(): void
    {
        $client = $this->logIn();
        self::assertToastDisplayed('success', 'Welcome, imam@exemple.fr');
        self::assertToastCount(1);

        $client->request('GET', '/logout');
        $client->followRedirect();
        self::assertToastDisplayed('info', 'You have been logged out.');
        self::assertToastCount(1);
    }

    public function testMessagesFollowTheApplicationLanguage(): void
    {
        self::$framework = ['default_locale' => 'fr', 'translator' => ['default_path' => '%kernel.project_dir%/translations']];
        $client = $this->logIn();
        self::assertToastDisplayed('success', 'Bienvenue, imam@exemple.fr');

        $client->request('GET', '/page?_switch_user=paul@exemple.fr');
        $client->followRedirect();
        self::assertToastDisplayed('warning', 'Vous agissez en tant que paul@exemple.fr');
        self::assertSame('Quitter', self::getDisplayedToasts()[0]['actions'][0]['label']);
    }

    public function testImpersonationReminderOnEveryPageThenBackToOwnAccount(): void
    {
        $client = $this->logIn();

        $client->request('GET', '/page?_switch_user=paul@exemple.fr');
        $client->followRedirect();
        self::assertToastDisplayed('warning', 'You are acting as paul@exemple.fr');
        $reminder = array_values(array_filter(self::getDisplayedToasts(), static fn (array $t): bool => 'bip-switch-user' === ($t['id'] ?? null)))[0];
        self::assertNull($reminder['duration']);
        self::assertFalse($reminder['sound']);
        self::assertSame('Exit', $reminder['actions'][0]['label']);
        self::assertStringContainsString('_switch_user=_exit', $reminder['actions'][0]['url']);

        // Toujours là à la page suivante
        $client->request('GET', '/page');
        self::assertToastDisplayed('warning', 'You are acting as paul@exemple.fr');

        $client->request('GET', $reminder['actions'][0]['url']);
        $client->followRedirect();
        self::assertToastDisplayed('info', 'You are back on your account.');
        self::assertNoToast('warning');
    }

    public function testNoWelcomeOnRememberMeLogin(): void
    {
        $client = $this->logIn();
        $client->getCookieJar()->expire('MOCKSESSID');

        $client->request('GET', '/admin');
        self::assertResponseIsSuccessful(); // reconnecté par le cookie « se souvenir de moi »
        self::assertNoToast();
    }

    public function testWelcomeOnRememberMeLoginWhenAsked(): void
    {
        self::$bip = ['security' => ['remember_me' => true]];
        $client = $this->logIn();
        $client->getCookieJar()->expire('MOCKSESSID');

        $client->request('GET', '/admin');
        self::assertToastDisplayed('success', 'Welcome, imam@exemple.fr');
    }

    public function testStatelessFirewallIsIgnored(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/data');
        self::assertResponseStatusCodeSame(401);

        $client->request('GET', '/api/data', server: ['PHP_AUTH_USER' => 'imam@exemple.fr', 'PHP_AUTH_PW' => 'secret']);
        self::assertResponseIsSuccessful();
        self::assertNoToast();
    }

    public function testEachToastCanBeTurnedOff(): void
    {
        self::$bip = ['security' => ['login' => false, 'login_required' => false]];
        $client = static::createClient();
        $client->request('GET', '/admin');
        $client->followRedirect();
        self::assertNoToast();

        $client->request('POST', '/login', ['_username' => 'imam@exemple.fr', '_password' => 'secret']);
        $client->followRedirect();
        self::assertNoToast();
    }

    public function testFirewallFilter(): void
    {
        self::$bip = ['security' => ['firewalls' => ['admin_area']]];
        $client = $this->logIn();
        self::assertNoToast();
    }

    public function testDisabledByDefault(): void
    {
        self::$bip = [];
        $client = $this->logIn();
        self::assertNoToast();
    }

    private function logIn(): KernelBrowser
    {
        $client = static::createClient();
        $client->request('POST', '/login', ['_username' => 'imam@exemple.fr', '_password' => 'secret']);
        self::assertResponseRedirects('http://localhost/page');
        $client->followRedirect();

        return $client;
    }
}
