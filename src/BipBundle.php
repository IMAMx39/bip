<?php

declare(strict_types=1);

namespace Imamx95\Bip;

use Imamx95\Bip\Toast\Toaster;
use Imamx95\Bip\Twig\BipExtension;
use Imamx95\Bip\Twig\BipRuntime;
use Symfony\Component\AssetMapper\AssetMapperInterface;
use Symfony\Component\Config\Definition\Builder\ArrayNodeDefinition;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

final class BipBundle extends AbstractBundle
{
    protected string $extensionAlias = 'bip';

    private const DEFAULT_DURATIONS = [
        'success' => 4000,
        'info' => 4000,
        'warning' => 6000,
        'error' => 8000,
        'loading' => null,
    ];

    public function configure(DefinitionConfigurator $definition): void
    {
        $root = $definition->rootNode();
        if (!$root instanceof ArrayNodeDefinition) {
            throw new \LogicException('La racine de la configuration "bip" doit être un tableau.');
        }

        $children = $root->children();

        $children->enumNode('position')
            ->values(BipRuntime::POSITIONS)
            ->defaultValue('bottom-right');

        $children->integerNode('max_visible')
            ->min(1)
            ->defaultValue(5)
            ->info('Nombre maximum de toasts visibles en même temps.');

        $children->booleanNode('convert_flashes')
            ->defaultTrue()
            ->info('Afficher aussi les flashes classiques (addFlash) sous forme de toasts.');

        $children->booleanNode('turbo_confirm')
            ->defaultTrue()
            ->info('Remplacer la boîte confirm() du navigateur par le dialogue Bip pour data-turbo-confirm.');

        $durations = $children->arrayNode('durations')
            ->info('Durée d\'affichage par type, en millisecondes. null = jusqu\'à fermeture.')
            ->addDefaultsIfNotSet()
            ->children();

        foreach (self::DEFAULT_DURATIONS as $type => $default) {
            // scalarNode et non integerNode : null est une valeur valide (« jusqu'à fermeture »)
            $durations->scalarNode($type)
                ->defaultValue($default)
                ->validate()
                    ->ifTrue(static fn (mixed $v): bool => null !== $v && (!\is_int($v) || $v < 1))
                    ->thenInvalid('La durée doit être un entier positif (millisecondes) ou null, %s donné.');
        }
    }

    /**
     * @param array{position: string, max_visible: int, convert_flashes: bool, turbo_confirm: bool, durations: array<string, int|null>} $config
     */
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $services = $container->services();

        $services->set(Toaster::class)
            ->args([service('request_stack'), $config['convert_flashes']]);
        $services->alias('bip.toaster', Toaster::class)->public();

        $services->set(BipExtension::class)
            ->tag('twig.extension');

        $services->set(BipRuntime::class)
            ->args([
                service('twig'),
                service(Toaster::class),
                [
                    'position' => $config['position'],
                    'max_visible' => $config['max_visible'],
                    'durations' => $config['durations'],
                    'turbo_confirm' => $config['turbo_confirm'],
                ],
            ])
            ->tag('twig.runtime');
    }

    public function prependExtension(ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        if ($this->isAssetMapperAvailable($builder)) {
            $builder->prependExtensionConfig('framework', [
                'asset_mapper' => [
                    'paths' => [__DIR__.'/../assets/src' => '@imamx95/bip'],
                ],
            ]);
        }
    }

    public function getPath(): string
    {
        return \dirname(__DIR__);
    }

    private function isAssetMapperAvailable(ContainerBuilder $builder): bool
    {
        if (!interface_exists(AssetMapperInterface::class)) {
            return false;
        }

        // Même vérification que les paquets officiels Symfony UX
        $bundlesMetadata = $builder->getParameter('kernel.bundles_metadata');
        if (!\is_array($bundlesMetadata) || !isset($bundlesMetadata['FrameworkBundle'])) {
            return false;
        }

        return is_file($bundlesMetadata['FrameworkBundle']['path'].'/Resources/config/asset_mapper.php');
    }
}
