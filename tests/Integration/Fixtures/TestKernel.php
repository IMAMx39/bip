<?php

declare(strict_types=1);

namespace Imamx95\Bip\Tests\Integration\Fixtures;

use Imamx95\Bip\BipBundle;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Bundle\TwigBundle\TwigBundle;
use Imamx95\Bip\Tests\Integration\Fixtures\Controller\ToastController;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Kernel;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;
use Symfony\UX\StimulusBundle\StimulusBundle;
use Symfony\UX\TwigComponent\TwigComponentBundle;

final class TestKernel extends Kernel
{
    use MicroKernelTrait;

    /**
     * @param array<string, mixed> $bipConfig
     * @param array<string, mixed> $frameworkConfig ajouts à la configuration de FrameworkBundle
     */
    public function __construct(
        private readonly array $bipConfig = [],
        private readonly array $frameworkConfig = [],
    )
    {
        parent::__construct('test', true);
    }

    public function registerBundles(): iterable
    {
        yield new FrameworkBundle();
        yield new TwigBundle();
        yield new TwigComponentBundle();
        yield new StimulusBundle();
        yield new BipBundle();
    }

    public function getProjectDir(): string
    {
        return __DIR__;
    }

    public function getCacheDir(): string
    {
        // Le chemin du projet évite de réutiliser le cache d'une autre copie (autre version de Symfony)
        return sys_get_temp_dir().'/bip-tests/'.md5(__DIR__.serialize($this->bipConfig).serialize($this->frameworkConfig)).'/cache';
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
            'handle_all_throwables' => true,
            'php_errors' => ['log' => true],
            ...$this->frameworkConfig,
        ]);
        $container->extension('twig', ['default_path' => __DIR__.'/templates']);
        $container->extension('twig_component', ['anonymous_template_directory' => 'components/', 'defaults' => []]);

        $container->services()
            ->set(ToastController::class)
            ->autowire()
            ->autoconfigure()
            ->public()
            ->tag('controller.service_arguments');

        if ([] !== $this->bipConfig) {
            $container->extension('bip', $this->bipConfig);
        }
    }

    protected function configureRoutes(RoutingConfigurator $routes): void
    {
        $routes->add('save', '/save')->controller([ToastController::class, 'save']);
        $routes->add('page', '/page')->controller([ToastController::class, 'page']);
        $routes->add('stream', '/stream')->controller([ToastController::class, 'addToCart']);
    }
}
