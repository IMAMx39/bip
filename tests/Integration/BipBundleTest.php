<?php

declare(strict_types=1);

namespace Imamx95\Bip\Tests\Integration;

use Imamx95\Bip\Exception\ExceptionToastSubscriber;
use Imamx95\Bip\Tests\Integration\Fixtures\TestKernel;
use Imamx95\Bip\Toast\Toast;
use Imamx95\Bip\Toast\Toaster;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\AssetMapper\AssetMapperInterface;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Twig\Environment;

final class BipBundleTest extends TestCase
{
    private TestKernel $kernel;

    /**
     * @param array<string, mixed>      $config
     * @param array<string, mixed>      $framework
     * @param array<string, mixed>|null $mercure
     */
    private function boot(array $config = [], array $framework = [], ?array $mercure = null): ContainerInterface
    {
        $this->kernel = new TestKernel($config, $framework, $mercure);
        $this->kernel->boot();
        $container = $this->kernel->getContainer()->get('test.service_container');

        $request = Request::create('http://localhost/');
        $request->setSession(new Session(new MockArraySessionStorage()));
        $container->get('request_stack')->push($request);

        return $container;
    }

    protected function tearDown(): void
    {
        if (isset($this->kernel)) {
            $this->kernel->shutdown();
        }
    }

    private function render(ContainerInterface $container, string $template): string
    {
        $twig = $container->get('twig');
        \assert($twig instanceof Environment);

        return $twig->createTemplate($template)->render();
    }

    public function testToasterRendersQueuedToastsAndOptions(): void
    {
        $container = $this->boot();
        $container->get(Toaster::class)->add(Toast::success('Commande enregistrée')->id('order'));

        $html = $this->render($container, '{{ bip_toaster() }}');

        self::assertStringContainsString('id="bip-toaster"', $html);
        self::assertStringContainsString('data-turbo-permanent', $html);
        self::assertStringContainsString('data-controller="imamx95--bip--toaster"', $html);
        self::assertStringContainsString('data-position="bottom-right"', $html);
        self::assertStringContainsString('&quot;maxVisible&quot;:5', $html);
        self::assertStringContainsString('data-bip-payload="[{&quot;type&quot;:&quot;success&quot;,&quot;title&quot;:&quot;Commande enregistr', $html);

        // consommé : un second rendu n'affiche plus rien
        self::assertStringNotContainsString('data-bip-payload', $this->render($container, '{{ bip_toaster() }}'));
    }

    public function testToasterDoesNotStartASessionForANewVisitor(): void
    {
        $container = $this->boot();

        self::assertStringContainsString('id="bip-toaster"', $this->render($container, '{{ bip_toaster() }}'));
        self::assertFalse($container->get('request_stack')->getCurrentRequest()->getSession()->isStarted());
    }

    public function testConfigurationIsApplied(): void
    {
        $container = $this->boot([
            'position' => 'top-center',
            'max_visible' => 3,
            'durations' => ['success' => 2500, 'warning' => null],
        ]);

        $html = $this->render($container, '{{ bip_toaster() }}');

        self::assertStringContainsString('data-position="top-center"', $html);
        self::assertStringContainsString('&quot;maxVisible&quot;:3', $html);
        self::assertStringContainsString('&quot;success&quot;:2500', $html);
        self::assertStringContainsString('&quot;warning&quot;:null', $html);
        self::assertStringContainsString('&quot;loading&quot;:null', $html);
    }

    public function testSpringOption(): void
    {
        $html = $this->render($this->boot(), '{{ bip_toaster() }}');
        self::assertStringContainsString('&quot;spring&quot;:{&quot;stiffness&quot;:380,&quot;damping&quot;:30}', $html);

        $html = $this->render($this->boot(['spring' => ['stiffness' => 600, 'damping' => 18.5]]), '{{ bip_toaster() }}');
        self::assertStringContainsString('&quot;spring&quot;:{&quot;stiffness&quot;:600,&quot;damping&quot;:18.5}', $html);
    }

    public function testSpringWithoutDampingIsRejected(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->boot(['spring' => ['damping' => 0]]);
    }

    public function testStackOption(): void
    {
        self::assertStringContainsString('&quot;stack&quot;:&quot;expanded&quot;', $this->render($this->boot(), '{{ bip_toaster() }}'));
        self::assertStringContainsString('&quot;stack&quot;:&quot;collapsed&quot;', $this->render($this->boot(['stack' => 'collapsed']), '{{ bip_toaster() }}'));
    }

    public function testFeedbackOptions(): void
    {
        $html = $this->render($this->boot(), '{{ bip_toaster() }}');
        self::assertStringContainsString('&quot;feedback&quot;:{&quot;sound&quot;:false,&quot;vibrate&quot;:false,&quot;volume&quot;:0.4,&quot;types&quot;:[&quot;error&quot;,&quot;warning&quot;,&quot;success&quot;],&quot;sounds&quot;:[]}', $html);

        $container = $this->boot(['feedback' => ['sound' => true, 'volume' => 0.8, 'types' => ['error'], 'sounds' => ['error' => '/sons/erreur.mp3']]]);
        $html = $this->render($container, '{{ bip_toaster() }}');
        self::assertStringContainsString('&quot;sound&quot;:true,&quot;vibrate&quot;:false,&quot;volume&quot;:0.8,&quot;types&quot;:[&quot;error&quot;],&quot;sounds&quot;:{&quot;error&quot;:&quot;\\/sons\\/erreur.mp3&quot;}', $html);

        // Réglage par page : sur les terminaux seulement, par exemple
        $html = $this->render($container, '{{ bip_toaster(sound: false, vibrate: true) }}');
        self::assertStringContainsString('&quot;sound&quot;:false,&quot;vibrate&quot;:true', $html);
    }

    public function testInvalidFeedbackTypeIsRejected(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->boot(['feedback' => ['types' => ['loading']]]);
    }

    public function testExceptionsMustBeThrowableClasses(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('« App\\Domain\\Inconnue » n\'est pas une classe ou une interface d\'exception');
        $this->boot(['exceptions' => ['App\\Domain\\Inconnue' => 'warning']]);
    }

    public function testExceptionsAcceptAShortAndALongForm(): void
    {
        $container = $this->boot(['exceptions' => [
            \DomainException::class => 'warning',
            \LengthException::class => null,
            \RuntimeException::class => ['type' => 'info', 'title' => 'order.failed', 'translation_domain' => 'messages'],
        ]]);

        self::assertTrue($container->has(ExceptionToastSubscriber::class));
    }

    public function testToastCommandIsAvailable(): void
    {
        $this->kernel = new TestKernel(
            [],
            [],
            ['hubs' => ['default' => ['url' => 'http://localhost/.well-known/mercure', 'jwt' => ['secret' => str_repeat('s', 32), 'publish' => '*']]]],
        );
        $application = new Application($this->kernel);
        $application->setAutoExit(false);

        $tester = new CommandTester($application->find('bip:toast'));
        $tester->execute(['user' => '42', 'title' => 'Titre']);

        // Mercure installé mais bip.mercure désactivé : la commande explique quoi faire
        self::assertSame(1, $tester->getStatusCode());
        self::assertStringContainsString('activez bip.mercure', preg_replace('/\s+/', ' ', $tester->getDisplay()) ?? '');
    }

    public function testToastCommandUsesTheToastPublisher(): void
    {
        $this->kernel = new TestKernel(
            ['mercure' => true],
            [],
            ['hubs' => ['default' => ['url' => 'http://localhost/.well-known/mercure', 'jwt' => ['secret' => str_repeat('s', 32), 'publish' => '*']]]],
        );
        $application = new Application($this->kernel);
        $application->setAutoExit(false);

        // Une saisie invalide est refusée avant tout envoi : aucun hub n'est contacté
        $tester = new CommandTester($application->find('bip:toast'));
        $tester->execute(['user' => '42', 'title' => 'Titre', '--type' => 'danger']);

        self::assertSame(2, $tester->getStatusCode());
        self::assertStringContainsString('Type "danger" inconnu', $tester->getDisplay());
    }

    public function testSecurityNeedsSecurityBundleClassesOnly(): void
    {
        // SecurityBundle absent du noyau de test, mais ses classes sont installées : pas d'erreur, et pas de rappel
        $html = $this->render($this->boot(['security' => true]), '{{ bip_toaster() }}');
        self::assertStringNotContainsString('bip-switch-user', $html);
    }

    public function testInvalidStackIsRejected(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->boot(['stack' => 'pile']);
    }

    public function testInvalidDurationIsRejected(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->boot(['durations' => ['success' => -5]]);
    }

    public function testInvalidPositionIsRejectedAtCompileTime(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->boot(['position' => 'middle']);
    }

    public function testPositionCanBeOverriddenInTwig(): void
    {
        $html = $this->render($this->boot(), "{{ bip_toaster('top-left') }}");

        self::assertStringContainsString('data-position="top-left"', $html);
    }

    public function testToastStreamFunction(): void
    {
        $container = $this->boot();
        $twig = $container->get('twig');
        $html = $twig->createTemplate('{{ bip_toast_stream(toast) }}')->render(['toast' => Toast::info('Mis à jour')]);

        self::assertStringStartsWith('<turbo-stream action="append" target="bip-toaster">', $html);
    }

    public function testAlertComponent(): void
    {
        $html = $this->render($this->boot(), <<<'TWIG'
            <twig:Bip:Alert type="warning" title="Stock bas" dismissible class="mb-4">Il reste 4 unités.</twig:Bip:Alert>
            TWIG);

        self::assertStringContainsString('class="bip-alert bip-alert--warning mb-4"', $html);
        self::assertStringContainsString('role="alert"', $html);
        self::assertStringContainsString('<p class="bip-alert__title">Stock bas</p>', $html);
        self::assertStringContainsString('Il reste 4 unités.', $html);
        self::assertStringContainsString('data-controller="imamx95--bip--alert"', $html);
        self::assertStringContainsString('bip-alert__close', $html);
    }

    public function testAlertWithoutDismissHasNoController(): void
    {
        $html = $this->render($this->boot(), '<twig:Bip:Alert type="success">OK</twig:Bip:Alert>');

        self::assertStringNotContainsString('data-controller', $html);
        self::assertStringNotContainsString('bip-alert__close', $html);
        self::assertStringContainsString('role="status"', $html);
    }

    public function testDialogComponent(): void
    {
        $html = $this->render($this->boot(), <<<'TWIG'
            <twig:Bip:Dialog id="new-contact" title="Nouveau contact" size="lg" open>
                <p>Formulaire</p>
                <twig:block name="footer"><button type="button" data-bip-dismiss>Annuler</button></twig:block>
            </twig:Bip:Dialog>
            TWIG);

        self::assertStringContainsString('<dialog', $html);
        self::assertStringContainsString('id="new-contact"', $html);
        self::assertStringContainsString('class="bip-dialog bip-dialog--lg"', $html);
        self::assertStringContainsString('aria-labelledby="new-contact-title"', $html);
        self::assertStringContainsString('data-imamx95--bip--dialog-open-value="true"', $html);
        self::assertStringContainsString('<h2 class="bip-dialog__title" id="new-contact-title">Nouveau contact</h2>', $html);
        self::assertStringContainsString('<p>Formulaire</p>', $html);
        self::assertMatchesRegularExpression('#<div class="bip-dialog__footer">\s*<button type="button" data-bip-dismiss>Annuler</button>#', $html);
    }

    public function testAssetsAreExposedToAssetMapper(): void
    {
        $mapper = $this->boot()->get('asset_mapper');
        \assert($mapper instanceof AssetMapperInterface);

        self::assertNotNull($mapper->getAsset('@imamx95/bip/controllers/toaster_controller.js'));
        self::assertNotNull($mapper->getAsset('@imamx95/bip/styles/bip.css'));
        self::assertNotNull($mapper->getAsset('@imamx95/bip/styles/bip-bootstrap.css'));
        self::assertNotNull($mapper->getAsset('@imamx95/bip/styles/bip-tailwind.css'));
    }

    public function testLabelsFollowTheLocale(): void
    {
        $container = $this->boot();
        $container->get('translator')->setLocale('fr');

        $html = $this->render($container, <<<'TWIG'
            {{ bip_toaster() }}
            <twig:Bip:Dialog id="d" title="T"><p>x</p></twig:Bip:Dialog>
            <twig:Bip:Alert dismissible>x</twig:Bip:Alert>
            TWIG);

        self::assertStringContainsString('&quot;labels&quot;:{&quot;close&quot;:&quot;Fermer&quot;', $html);
        self::assertStringContainsString('&quot;cancel&quot;:&quot;Annuler&quot;', $html);
        self::assertStringContainsString('aria-label="Notifications"', $html);
        self::assertStringContainsString('data-bip-dismiss aria-label="Fermer"', $html);
        self::assertStringContainsString('aria-label="Masquer"', $html);
    }

    public function testLabelsDefaultToEnglish(): void
    {
        $html = $this->render($this->boot(), "{{ bip_label('close') }} {{ bip_label('cancel') }}");

        self::assertSame('Close Cancel', trim($html));
    }

    public function testLocaleWithoutCatalogueFallsBackToEnglish(): void
    {
        $container = $this->boot();
        $container->get('translator')->setLocale('ja');

        self::assertSame('Close', $this->render($container, "{{ bip_label('close') }}"));
    }

    public function testUnknownLabelIsRejected(): void
    {
        $this->expectException(\Twig\Error\RuntimeError::class);
        $this->render($this->boot(), "{{ bip_label('nope') }}");
    }

    public function testFlashTranslationDomainIsApplied(): void
    {
        $container = $this->boot(['flash_translation_domain' => 'bip']);
        $container->get('translator')->setLocale('fr');
        $container->get('request_stack')->getCurrentRequest()->getSession()->getFlashBag()->add('success', 'bip.close');

        $html = $this->render($container, '{{ bip_toaster() }}');

        self::assertStringContainsString('&quot;title&quot;:&quot;Fermer&quot;', $html);
    }

    public function testToastStreamFunctionTranslates(): void
    {
        $container = $this->boot();
        $container->get('translator')->setLocale('fr');
        $html = $container->get('twig')->createTemplate('{{ bip_toast_stream(toast) }}')
            ->render(['toast' => Toast::info(new \Symfony\Component\Translation\TranslatableMessage('bip.cancel', [], 'bip'))]);

        self::assertStringContainsString('&quot;title&quot;:&quot;Annuler&quot;', $html);
    }

    public function testPostActionGetsAValidCsrfToken(): void
    {
        $container = $this->boot([], ['csrf_protection' => true]);
        $container->get(Toaster::class)->add(
            Toast::success('Client supprimé')->action('Annuler', '/clients/42/restaurer', 'POST', 'restore-42'),
        );

        $html = html_entity_decode($this->render($container, '{{ bip_toaster() }}'), \ENT_QUOTES);

        self::assertStringContainsString('"url":"\\/clients\\/42\\/restaurer","method":"POST","token":"', $html);
        preg_match('#"token":"([^"]+)"#', $html, $m);
        $manager = $container->get('security.csrf.token_manager');
        self::assertTrue($manager->isTokenValid(new \Symfony\Component\Security\Csrf\CsrfToken('restore-42', $m[1])));
    }

    public function testAutoErrorsAreEnabledByDefault(): void
    {
        $html = html_entity_decode($this->render($this->boot(), '{{ bip_toaster() }}'), \ENT_QUOTES);

        self::assertStringContainsString('"autoErrors":{"serverError":true,"network":true,"forbidden":true,"sessionExpired":true,"loginUrl":null,"offline":true,"keepPage":true,"exceptionPage":true}', $html);
        self::assertStringContainsString('"sessionExpired":"Your session has expired."', $html);
        self::assertStringContainsString('"mercure":false', $html);
    }

    public function testAutoErrorsCanBeConfiguredOrDisabled(): void
    {
        $html = html_entity_decode($this->render(
            $this->boot(['auto_errors' => ['offline' => false, 'login_route' => 'page']]),
            '{{ bip_toaster() }}',
        ), \ENT_QUOTES);
        self::assertStringContainsString('"loginUrl":"\/page","offline":false', $html);

        $this->kernel->shutdown();
        $html = html_entity_decode($this->render($this->boot(['auto_errors' => false]), '{{ bip_toaster() }}'), \ENT_QUOTES);
        self::assertStringContainsString('"autoErrors":false', $html);
    }

    public function testKeepPageDefaultsToTheExceptionPageInDebugOnly(): void
    {
        // Le kernel de test est en mode debug : une 5xx affiche la page d'exception
        $html = html_entity_decode($this->render($this->boot(), '{{ bip_toaster() }}'), \ENT_QUOTES);
        self::assertStringContainsString('"keepPage":true,"exceptionPage":true', $html);

        $this->kernel->shutdown();
        $html = html_entity_decode($this->render($this->boot(['auto_errors' => ['keep_page' => true]]), '{{ bip_toaster() }}'), \ENT_QUOTES);
        self::assertStringContainsString('"keepPage":true,"exceptionPage":false', $html);

        $this->kernel->shutdown();
        $html = html_entity_decode($this->render($this->boot(['auto_errors' => ['keep_page' => false]]), '{{ bip_toaster() }}'), \ENT_QUOTES);
        self::assertStringContainsString('"keepPage":false,"exceptionPage":false', $html);
    }

    public function testKeepPageRejectsANonBooleanValue(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('keep_page doit être true, false ou null');

        $this->boot(['auto_errors' => ['keep_page' => 'oui']]);
    }

    public function testMercureSubscriptionForTheLoggedInUser(): void
    {
        $container = $this->boot(
            ['mercure' => ['topic' => 'app/{user}/toasts']],
            [],
            ['hubs' => ['default' => ['url' => 'http://localhost/.well-known/mercure', 'jwt' => ['secret' => str_repeat('s', 32), 'subscribe' => '*']]]],
        );
        $container->get('security.token_storage')->setToken(new \Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken(
            new \Symfony\Component\Security\Core\User\InMemoryUser('imam@exemple.fr', null, ['ROLE_USER']),
            'main',
            ['ROLE_USER'],
        ));

        $html = html_entity_decode($this->render($container, '{{ bip_toaster() }}'), \ENT_QUOTES);

        // Hub 1.0 avec symfony/mercure 0.10+ (abonnement par match=), 0.x avant
        $protocol = enum_exists(\Symfony\Component\Mercure\ProtocolVersion::class) ? '1.0' : '0.x';
        self::assertStringContainsString('"mercure":{"hub":"http:\/\/localhost\/.well-known\/mercure","topic":"app\/imam%40exemple.fr\/toasts","protocol":"'.$protocol.'"}', $html);
        $cookies = $container->get('request_stack')->getCurrentRequest()->attributes->get('_mercure_authorization_cookies');
        self::assertNotEmpty($cookies, 'Le cookie d\'autorisation Mercure doit être préparé pour la réponse.');
        self::assertInstanceOf(\Imamx95\Bip\Mercure\ToastPublisher::class, $container->get('bip.toast_publisher'));
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function hubsWithoutCookie(): iterable
    {
        // Page sur localhost, hub sur 127.0.0.1 : RuntimeException
        yield 'autre domaine' => [['url' => 'http://127.0.0.1/.well-known/mercure']];
        // Cookie « __Secure- » (protocole 1.0 hors mode debug) avec un hub en HTTP : InvalidArgumentException
        yield 'cookie __Secure- en HTTP' => [['url' => 'http://localhost/.well-known/mercure', 'cookie_name' => '__Secure-mercure_access_token']];
    }

    /**
     * @param array<string, mixed> $hub
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('hubsWithoutCookie')]
    public function testHubWithoutCookieDoesNotBreakThePage(array $hub): void
    {
        if (isset($hub['cookie_name']) && !enum_exists(\Symfony\Component\Mercure\ProtocolVersion::class)) {
            self::markTestSkipped('L\'option cookie_name arrive avec symfony/mercure-bundle 0.7.');
        }

        $container = $this->boot(
            ['mercure' => true],
            [],
            ['hubs' => ['default' => $hub + ['jwt' => ['secret' => str_repeat('s', 32), 'subscribe' => '*']]]],
        );
        $container->get('security.token_storage')->setToken(new \Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken(
            new \Symfony\Component\Security\Core\User\InMemoryUser('imam@exemple.fr', null, ['ROLE_USER']),
            'main',
            ['ROLE_USER'],
        ));
        $container->get(Toaster::class)->add(Toast::success('Order saved'));

        $html = html_entity_decode($this->render($container, '{{ bip_toaster() }}'), \ENT_QUOTES);

        self::assertStringContainsString('"mercure":false', $html);
        self::assertStringContainsString('Order saved', $html);
    }

    public function testNoMercureSubscriptionForAnonymousUsers(): void
    {
        $container = $this->boot(
            ['mercure' => true],
            [],
            ['hubs' => ['default' => ['url' => 'http://localhost/.well-known/mercure', 'jwt' => ['secret' => str_repeat('s', 32)]]]],
        );

        $html = html_entity_decode($this->render($container, '{{ bip_toaster() }}'), \ENT_QUOTES);

        self::assertStringContainsString('"mercure":false', $html);
    }

    public function testMercureTopicMustContainTheUser(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->boot(['mercure' => ['topic' => 'bip/toasts']]);
    }
}
