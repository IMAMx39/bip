<?php

declare(strict_types=1);

namespace Imamx95\Bip\Tests\Integration\Fixtures;

use Imamx95\Bip\BipBundle;
use Imamx95\Bip\Tests\Integration\Fixtures\Controller\ToastController;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Bundle\MercureBundle\MercureBundle;
use Symfony\Bundle\SecurityBundle\SecurityBundle;
use Symfony\Bundle\TwigBundle\TwigBundle;
use Symfony\Bundle\WebProfilerBundle\WebProfilerBundle;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Kernel;
use Symfony\Component\Messenger\MessengerBundle;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorage;
use Symfony\UX\StimulusBundle\StimulusBundle;
use Symfony\UX\TwigComponent\TwigComponentBundle;

final class TestKernel extends Kernel
{
    use MicroKernelTrait;

    /**
     * @param array<string, mixed>      $bipConfig
     * @param array<string, mixed>      $frameworkConfig ajouts à la configuration de FrameworkBundle
     * @param array<string, mixed>|null $mercureConfig   configuration de MercureBundle ; null = bundle absent
     * @param bool                      $profiler        activer le Profiler et WebProfilerBundle
     * @param array<string, mixed>|null $securityConfig  configuration de SecurityBundle ; null = bundle absent
     * @param array<string, mixed>|null $messengerConfig configuration de Messenger ; null = configuration par défaut
     */
    public function __construct(
        private readonly array $bipConfig = [],
        private readonly array $frameworkConfig = [],
        private readonly ?array $mercureConfig = null,
        private readonly bool $profiler = false,
        private readonly ?array $securityConfig = null,
        private readonly ?array $messengerConfig = null,
    ) {
        parent::__construct('test', true);
    }

    public function registerBundles(): iterable
    {
        yield new FrameworkBundle();
        yield new TwigBundle();
        yield new TwigComponentBundle();
        yield new StimulusBundle();
        yield new BipBundle();

        if (null !== $this->mercureConfig) {
            yield new MercureBundle();
        }

        if ($this->profiler) {
            yield new WebProfilerBundle();
        }

        if (null !== $this->securityConfig) {
            yield new SecurityBundle();
        }
    }

    public function getProjectDir(): string
    {
        return __DIR__;
    }

    public function getCacheDir(): string
    {
        // Le chemin du projet évite de réutiliser le cache d'une autre copie (autre version de Symfony)
        return sys_get_temp_dir().'/bip-tests/'.md5(__DIR__.serialize($this->bipConfig).serialize($this->frameworkConfig).serialize($this->mercureConfig).($this->profiler ? 'profiler' : '').serialize($this->securityConfig).serialize($this->messengerConfig)).'/cache';
    }

    public function getLogDir(): string
    {
        return sys_get_temp_dir().'/bip-tests/logs';
    }

    protected function configureContainer(ContainerConfigurator $container): void
    {
        $container->extension('framework', [
            'secret' => 'test',
            'test' => true,
            'http_method_override' => false,
            'session' => ['storage_factory_id' => 'session.storage.factory.mock_file'],
            'asset_mapper' => ['paths' => []],
            // Symfony 7.4 does not enable it by default: symfony/translation is a dev requirement, framework-bundle is not
            'translator' => ['enabled' => true],
            'handle_all_throwables' => true,
            'php_errors' => ['log' => true],
            ...($this->profiler ? ['profiler' => ['enabled' => true, 'collect' => true]] : []),
            ...$this->frameworkConfig,
        ]);

        if ($this->profiler) {
            $container->extension('web_profiler', ['toolbar' => false, 'intercept_redirects' => false]);
        }
        $container->extension('twig', ['default_path' => __DIR__.'/templates']);
        $container->extension('twig_component', ['anonymous_template_directory' => 'components/', 'defaults' => []]);

        $container->services()
            ->set(ToastController::class)
            ->autowire()
            ->autoconfigure()
            ->public()
            ->tag('controller.service_arguments');

        if (null !== $this->mercureConfig) {
            $container->extension('mercure', self::withAccessTokenClaims($this->mercureConfig));
            if (null === $this->securityConfig) {
                // Remplace SecurityBundle : les tests y placent l'utilisateur connecté
                $container->services()->set('security.token_storage', TokenStorage::class)->public();
            }
        }

        if (null !== $this->securityConfig) {
            $container->extension('security', $this->securityConfig);
        }

        if (null !== $this->messengerConfig) {
            // Symfony 8.2+ : Messenger a son propre bundle (chargé par FrameworkBundle) et sa propre clé
            if (class_exists(MessengerBundle::class)) {
                $container->extension('messenger', $this->messengerConfig);
            } else {
                $container->extension('framework', ['messenger' => $this->messengerConfig]);
            }
        }

        if ([] !== $this->bipConfig) {
            $container->extension('bip', $this->bipConfig);
        }
    }

    protected function configureRoutes(RoutingConfigurator $routes): void
    {
        $routes->add('save', '/save')->controller([ToastController::class, 'save']);
        $routes->add('page', '/page')->controller([ToastController::class, 'page']);
        $routes->add('stream', '/stream')->controller([ToastController::class, 'addToCart']);
        $routes->add('fail', '/fail/{kind}')->controller([ToastController::class, 'fail']);

        if (null !== $this->securityConfig) {
            $routes->add('login', '/login')->controller([ToastController::class, 'page']);
            $routes->add('logout', '/logout')->methods(['GET']);
            $routes->add('admin', '/admin')->controller([ToastController::class, 'page']);
            $routes->add('api', '/api/data')->controller([ToastController::class, 'page']);
        }

        if ($this->profiler) {
            $routes->import('@WebProfilerBundle/Resources/config/routing/profiler.php')->prefix('/_profiler');
            $routes->import('@WebProfilerBundle/Resources/config/routing/wdt.php')->prefix('/_wdt');
        }
    }

    /**
     * Protocole Mercure 1.0 (symfony/mercure 0.10+) : le jeton est un jeton d'accès RFC 9068,
     * qui exige les claims iss, sub et client_id.
     *
     * @param array<string, mixed> $config
     *
     * @return array<string, mixed>
     */
    private static function withAccessTokenClaims(array $config): array
    {
        if (!enum_exists(\Symfony\Component\Mercure\ProtocolVersion::class)) {
            return $config;
        }

        foreach ($config['hubs'] ?? [] as $name => $hub) {
            $config['hubs'][$name]['jwt']['claims'] = ['iss' => 'https://localhost', 'sub' => 'app', 'client_id' => 'app'];
        }

        return $config;
    }
}
