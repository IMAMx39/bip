<?php

declare(strict_types=1);

namespace Imamx95\Bip\Tests\E2E;

use Imamx95\Bip\BipBundle;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Bundle\TwigBundle\TwigBundle;
use Symfony\Component\AssetMapper\AssetMapperBundle;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Kernel as BaseKernel;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;
use Symfony\UX\StimulusBundle\StimulusBundle;
use Symfony\UX\TwigComponent\TwigComponentBundle;

/**
 * Petite application pour les tests de bout en bout (Playwright) : vraie session,
 * AssetMapper, Turbo et contrôleurs Stimulus du bundle, servie par `php -S`.
 *
 * Variable d'environnement BIP_E2E_KEEP_PAGE=1 : bip.auto_errors.keep_page à true, pour
 * vérifier le comportement de production (une 5xx garde la page) malgré le mode debug.
 */
final class Kernel extends BaseKernel
{
    use MicroKernelTrait;

    private readonly bool $keepPage;

    public function __construct()
    {
        $this->keepPage = '1' === getenv('BIP_E2E_KEEP_PAGE');
        parent::__construct('e2e', true);
    }

    public function registerBundles(): iterable
    {
        yield new FrameworkBundle();
        // Symfony 8.2+ : AssetMapper a son propre bundle
        if (class_exists(AssetMapperBundle::class)) {
            yield new AssetMapperBundle();
        }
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
        return sys_get_temp_dir().'/bip-e2e/'.md5(__DIR__).($this->keepPage ? '-keep-page' : '').'/cache';
    }

    public function getLogDir(): string
    {
        return sys_get_temp_dir().'/bip-e2e/logs';
    }

    protected function configureContainer(ContainerConfigurator $container): void
    {
        $repository = \dirname(__DIR__, 2);
        $assetPaths = [
            __DIR__.'/assets' => '',
            $repository.'/assets/node_modules/@hotwired/stimulus/dist' => 'vendor/stimulus',
            $repository.'/assets/node_modules/@hotwired/turbo/dist' => 'vendor/turbo',
        ];

        $container->extension('framework', [
            'secret' => 'e2e',
            'http_method_override' => false,
            'session' => [
                'storage_factory_id' => 'session.storage.factory.native',
                'save_path' => sys_get_temp_dir().'/bip-e2e/sessions',
            ],
            'default_locale' => 'fr',
            'enabled_locales' => ['fr', 'en'],
            'translator' => ['fallbacks' => ['en']],
            'handle_all_throwables' => true,
            'php_errors' => ['log' => true],
            ...(class_exists(AssetMapperBundle::class) ? [] : ['asset_mapper' => ['paths' => $assetPaths]]),
        ]);

        if (class_exists(AssetMapperBundle::class)) {
            $container->extension('asset_mapper', ['paths' => $assetPaths]);
        }

        $container->extension('twig', ['default_path' => __DIR__.'/templates']);
        $container->extension('twig_component', ['anonymous_template_directory' => 'components/', 'defaults' => []]);

        $container->extension('bip', [
            'exceptions' => [\DomainException::class => 'warning'],
            ...($this->keepPage ? ['auto_errors' => ['keep_page' => true]] : []),
        ]);

        $container->services()
            ->set(E2EController::class)
            ->autowire()
            ->autoconfigure()
            ->public()
            ->tag('controller.service_arguments');
    }

    protected function configureRoutes(RoutingConfigurator $routes): void
    {
        $routes->import(E2EController::class, 'attribute');
    }
}
