<?php

declare(strict_types=1);

namespace Imamx95\Bip;

use Imamx95\Bip\Command\ToastCommand;
use Imamx95\Bip\DataCollector\BipDataCollector;
use Imamx95\Bip\DependencyInjection\Compiler\MessengerToastPass;
use Imamx95\Bip\Exception\ExceptionToastSubscriber;
use Imamx95\Bip\Mercure\ToastPublisher;
use Imamx95\Bip\Messenger\ToastMiddleware;
use Imamx95\Bip\Security\SecurityToastSubscriber;
use Imamx95\Bip\Toast\Toaster;
use Imamx95\Bip\Twig\BipExtension;
use Imamx95\Bip\Twig\BipRuntime;
use Symfony\Bundle\FrameworkBundle\DataCollector\AbstractDataCollector;
use Symfony\Component\AssetMapper\AssetMapperInterface;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\DependencyInjection\Compiler\PassConfig;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;
use Symfony\Component\Mercure\Authorization;
use Symfony\Component\Mercure\HubRegistry;
use Symfony\Component\Messenger\Event\WorkerMessageFailedEvent;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;

use function Symfony\Component\DependencyInjection\Loader\Configurator\param;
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
        $children = $definition->rootNode()->children();

        $children->enumNode('position')
            ->values(BipRuntime::POSITIONS)
            ->defaultValue('bottom-right');

        $children->integerNode('max_visible')
            ->min(1)
            ->defaultValue(5)
            ->info('Nombre maximum de toasts visibles en même temps.');

        $children->enumNode('stack')
            ->values(['expanded', 'collapsed'])
            ->defaultValue('expanded')
            ->info('expanded : toasts empilés les uns au-dessus des autres. collapsed : pile repliée, dépliée au survol.');

        $spring = $children->arrayNode('spring')
            ->info('Ressort qui anime les toasts.')
            ->addDefaultsIfNotSet()
            ->children();
        // Au-delà, l'intégration à pas fixe (1/240 s) n'est plus stable ; sans amortissement, le toast oscillerait sans fin
        $spring->floatNode('stiffness')->min(1)->max(10000)->defaultValue(380)->info('Raideur : plus elle est haute, plus le mouvement est vif.');
        $spring->floatNode('damping')->min(1)->max(400)->defaultValue(30)->info('Amortissement : plus il est bas, plus le toast rebondit.');

        $children->booleanNode('convert_flashes')
            ->defaultTrue()
            ->info('Afficher aussi les flashes classiques (addFlash) sous forme de toasts.');

        $children->scalarNode('flash_translation_domain')
            ->defaultNull()
            ->info('Domaine de traduction des flashes classiques (addFlash) convertis en toasts, par exemple "messages". null = pas de traduction.')
            ->validate()
                ->ifTrue(static fn (mixed $v): bool => null !== $v && (!\is_string($v) || '' === $v))
                ->thenInvalid('Le domaine de traduction doit être une chaîne non vide ou null, %s donné.')
            ->end();

        $children->booleanNode('turbo_confirm')
            ->defaultTrue()
            ->info('Remplacer la boîte confirm() du navigateur par le dialogue Bip pour data-turbo-confirm.');

        $autoErrors = $children->arrayNode('auto_errors')
            ->info('Toasts d\'erreur automatiques pour les formulaires et frames Turbo, et la connexion réseau.')
            ->canBeDisabled()
            ->children();
        $autoErrors->booleanNode('server_error')->defaultTrue()->info('Réponse 5xx : « Une erreur est survenue ».');
        $autoErrors->booleanNode('network')->defaultTrue()->info('Requête impossible : « Connexion au serveur impossible ».');
        $autoErrors->booleanNode('forbidden')->defaultTrue()->info('Réponse 403 : « Vous n\'avez pas l\'autorisation ».');
        $autoErrors->booleanNode('session_expired')->defaultTrue()->info('Réponse 401 : « Votre session a expiré ».');
        $autoErrors->scalarNode('login_route')->defaultNull()->info('Route de connexion : ajoute un bouton « Se reconnecter » au toast de session expirée.');
        $autoErrors->booleanNode('offline')->defaultTrue()->info('Hors ligne / retour en ligne.');
        // scalarNode et non booleanNode : null est une valeur valide (« automatique »)
        $autoErrors->scalarNode('keep_page')
            ->defaultNull()
            ->info('401, 403 et 5xx : garder la page et afficher le toast au lieu de la page d\'erreur rendue par Turbo. null = oui, sauf pour une 5xx en mode debug (page d\'exception de Symfony).')
            ->validate()
                ->ifTrue(static fn (mixed $v): bool => null !== $v && !\is_bool($v))
                ->thenInvalid('keep_page doit être true, false ou null, %s donné.')
            ->end();

        $children->arrayNode('exceptions')
            ->info('Exceptions métier affichées en toast au lieu de la page d\'erreur, dans l\'ordre : { App\\Domain\\StockInsuffisant: warning }. Titre par défaut : le message de l\'exception.')
            ->useAttributeAsKey('class')
            ->arrayPrototype()
                ->beforeNormalization()
                    ->ifString()->then(static fn (string $v): array => ['type' => $v])
                ->end()
                ->beforeNormalization()
                    ->ifNull()->then(static fn (): array => [])
                ->end()
                ->children()
                    ->enumNode('type')->values(['error', 'warning', 'info'])->defaultValue('error')->end()
                    ->scalarNode('title')
                        ->defaultNull()
                        ->info('Titre du toast (clé de traduction si translation_domain est défini) ; null = message de l\'exception.')
                    ->end()
                    ->scalarNode('translation_domain')
                        ->defaultNull()
                        ->info('Domaine de traduction du titre ; null = pas de traduction.')
                    ->end()
                ->end()
            ->end()
            ->validate()
                ->always(static function (array $exceptions): array {
                    foreach (array_keys($exceptions) as $class) {
                        if (!is_a((string) $class, \Throwable::class, true)) {
                            throw new InvalidConfigurationException(\sprintf('bip.exceptions : « %s » n\'est pas une classe ou une interface d\'exception.', $class));
                        }
                    }

                    return $exceptions;
                })
            ->end();

        $mercure = $children->arrayNode('mercure')
            ->info('Toasts en temps réel via Mercure (symfony/mercure-bundle) : ToastPublisher et abonnement automatique.')
            ->canBeEnabled()
            ->children();
        $mercure->scalarNode('topic')
            ->defaultValue('bip/toasts/{user}')
            ->info('Topic privé de chaque utilisateur ; {user} est remplacé par son identifiant.')
            ->validate()
                ->ifTrue(static fn (mixed $v): bool => !\is_string($v) || !str_contains($v, ToastPublisher::USER_PLACEHOLDER))
                ->thenInvalid('Le topic doit contenir {user}, %s donné.')
            ->end();
        $mercure->scalarNode('hub')->defaultNull()->info('Nom du hub Mercure ; null = hub par défaut.');

        $security = $children->arrayNode('security')
            ->info('Toasts de connexion, déconnexion, page protégée et prise de contrôle d\'un compte (symfony/security-bundle).')
            ->canBeEnabled()
            ->children();
        $security->arrayNode('firewalls')
            ->info('Pare-feux concernés ; vide = tous (les pare-feux sans session sont toujours ignorés).')
            ->scalarPrototype()->end();
        $security->booleanNode('login')->defaultTrue()->info('« Bienvenue, … » après la connexion.');
        $security->booleanNode('logout')->defaultTrue()->info('« Vous êtes déconnecté » après la déconnexion.');
        $security->booleanNode('login_required')->defaultTrue()->info('« Connectez-vous pour accéder à cette page » à la redirection vers la connexion.');
        $security->booleanNode('switch_user')->defaultTrue()->info('Rappel « Vous agissez en tant que … » avec un bouton Quitter, puis « Vous êtes de retour sur votre compte ».');
        $security->scalarNode('user_name')->defaultNull()->info('Propriété ou méthode de l\'utilisateur pour son nom (firstName lit getFirstName()) ; null = getUserIdentifier().');
        $security->booleanNode('remember_me')->defaultFalse()->info('Dire « Bienvenue » aussi lors d\'une reconnexion automatique (se souvenir de moi).');

        $feedback = $children->arrayNode('feedback')
            ->info('Son et vibration des toasts (désactivés par défaut).')
            ->addDefaultsIfNotSet()
            ->children();
        $feedback->booleanNode('sound')->defaultFalse()->info('Jouer un son selon le type du toast.');
        $feedback->booleanNode('vibrate')->defaultFalse()->info('Faire vibrer l\'appareil selon le type (Android).');
        $feedback->floatNode('volume')->min(0)->max(1)->defaultValue(0.4);
        $feedback->arrayNode('types')
            ->info('Types de toasts qui sonnent et vibrent.')
            ->enumPrototype()->values(['success', 'error', 'warning', 'info'])->end()
            ->defaultValue(['error', 'warning', 'success']);
        $feedback->arrayNode('sounds')
            ->info('Fichiers audio à la place des sons générés, par type : { error: /sons/erreur.mp3 }.')
            ->useAttributeAsKey('type')
            ->scalarPrototype()->end();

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
     * @param array{position: string, max_visible: int, stack: string, spring: array{stiffness: float, damping: float}, convert_flashes: bool, flash_translation_domain: string|null, turbo_confirm: bool, auto_errors: array{enabled: bool, server_error: bool, network: bool, forbidden: bool, session_expired: bool, login_route: string|null, offline: bool, keep_page: bool|null}, exceptions: array<string, array{type: string, title: string|null, translation_domain: string|null}>, mercure: array{enabled: bool, topic: string, hub: string|null}, security: array{enabled: bool, firewalls: list<string>, login: bool, logout: bool, login_required: bool, switch_user: bool, user_name: string|null, remember_me: bool}, feedback: array{sound: bool, vibrate: bool, volume: float, types: list<string>, sounds: array<string, string>}, durations: array<string, int|null>} $config
     */
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $services = $container->services();

        $services->set(Toaster::class)
            ->args([
                service('request_stack'),
                $config['convert_flashes'],
                service('translator')->nullOnInvalid(),
                $config['flash_translation_domain'],
                service('security.csrf.token_manager')->nullOnInvalid(),
                param('kernel.debug'),
            ])
            ->tag('kernel.reset', ['method' => 'reset']);
        $services->alias('bip.toaster', Toaster::class)->public();

        // Panneau du Profiler (utilisé seulement si le Profiler est activé)
        if (class_exists(AbstractDataCollector::class)) {
            $services->set(BipDataCollector::class)
                ->args([
                    service(Toaster::class),
                    [
                        'position' => $config['position'],
                        'max_visible' => $config['max_visible'],
                        'stack' => $config['stack'],
                        'spring' => $config['spring'],
                        'convert_flashes' => $config['convert_flashes'],
                        'flash_translation_domain' => $config['flash_translation_domain'],
                        'turbo_confirm' => $config['turbo_confirm'],
                        'auto_errors' => $config['auto_errors']['enabled'] ? $config['auto_errors'] : false,
                        'exceptions' => $config['exceptions'],
                        'mercure' => $config['mercure']['enabled'] ? $config['mercure'] : false,
                        'security' => $config['security']['enabled'] ? $config['security'] : false,
                        'feedback' => $config['feedback'],
                        'durations' => $config['durations'],
                    ],
                ])
                ->tag('data_collector', ['template' => BipDataCollector::getTemplate(), 'id' => 'bip']);
        }

        if ($config['mercure']['enabled']) {
            if (!class_exists(HubRegistry::class)) {
                throw new \LogicException('bip.mercure demande Mercure : composer require symfony/mercure-bundle');
            }

            $services->set(ToastPublisher::class)
                ->args([
                    service(HubRegistry::class),
                    service(Toaster::class),
                    $config['mercure']['topic'],
                    $config['mercure']['hub'],
                ]);
            $services->alias('bip.toast_publisher', ToastPublisher::class)->public();
        }

        $services->set(ExceptionToastSubscriber::class)
            ->args([
                service(Toaster::class),
                $config['exceptions'],
                service('translator')->nullOnInvalid(),
                service('logger')->nullOnInvalid(),
            ])
            ->tag('kernel.event_subscriber')
            ->tag('monolog.logger', ['channel' => 'request']);

        // Toujours enregistrée : sans Mercure, elle explique comment l'activer
        if (class_exists(Command::class)) {
            $services->set(ToastCommand::class)
                ->args([service(ToastPublisher::class)->nullOnInvalid()])
                ->tag('console.command', ['command' => ToastCommand::NAME, 'description' => 'Envoie un toast à un utilisateur par Mercure']);
        }

        // ToastStamp : le middleware est ajouté à chaque bus par MessengerToastPass
        if (interface_exists(MessageBusInterface::class)) {
            $services->set(MessengerToastPass::MIDDLEWARE_ID, ToastMiddleware::class)
                ->args([
                    service(ToastPublisher::class)->nullOnInvalid(),
                    service('logger')->nullOnInvalid(),
                ])
                ->tag('kernel.event_listener', ['event' => WorkerMessageFailedEvent::class, 'method' => 'onWorkerMessageFailed'])
                ->tag('monolog.logger', ['channel' => 'messenger']);
        }

        if ($config['security']['enabled']) {
            if (!class_exists(LoginSuccessEvent::class)) {
                throw new \LogicException('bip.security demande SecurityBundle : composer require symfony/security-bundle');
            }

            $services->set(SecurityToastSubscriber::class)
                ->args([
                    service(Toaster::class),
                    array_diff_key($config['security'], ['enabled' => true]),
                    service('security.token_storage')->nullOnInvalid(),
                    service('security.helper')->nullOnInvalid(),
                ])
                ->tag('kernel.event_subscriber');
        }

        $services->set(BipExtension::class)
            ->tag('twig.extension');

        $services->set(BipRuntime::class)
            ->args([
                service('twig'),
                service(Toaster::class),
                [
                    'position' => $config['position'],
                    'max_visible' => $config['max_visible'],
                    'stack' => $config['stack'],
                    'spring' => $config['spring'],
                    'durations' => $config['durations'],
                    'turbo_confirm' => $config['turbo_confirm'],
                    'auto_errors' => $config['auto_errors'],
                    'security' => $config['security'],
                    'feedback' => $config['feedback'],
                    'debug' => param('kernel.debug'),
                ],
                service('translator')->nullOnInvalid(),
                service('router')->nullOnInvalid(),
                service(ToastPublisher::class)->nullOnInvalid(),
                service('security.token_storage')->nullOnInvalid(),
                service(Authorization::class)->nullOnInvalid(),
                service('request_stack'),
                service('security.impersonate_url_generator')->nullOnInvalid(),
                service('logger')->nullOnInvalid(),
            ])
            ->tag('twig.runtime')
            ->tag('monolog.logger', ['channel' => 'request']);
    }

    public function build(ContainerBuilder $container): void
    {
        parent::build($container);

        // Avant MessengerPass (priorité 0), qui construit les bus à partir de leur liste de middlewares
        $container->addCompilerPass(new MessengerToastPass(), PassConfig::TYPE_BEFORE_OPTIMIZATION, 10);
    }

    public function prependExtension(ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        if (!$this->isAssetMapperAvailable($builder)) {
            return;
        }

        $paths = [__DIR__.'/../assets/src' => '@imamx95/bip'];

        // Symfony 8.2+ : AssetMapper a son propre bundle et sa propre clé de configuration
        if ($builder->hasExtension('asset_mapper')) {
            $builder->prependExtensionConfig('asset_mapper', ['paths' => $paths]);
        } else {
            $builder->prependExtensionConfig('framework', ['asset_mapper' => ['paths' => $paths]]);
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

        // Même vérification que les paquets officiels Symfony UX (3.8)
        $bundlesMetadata = $builder->getParameter('kernel.bundles_metadata');
        if (!\is_array($bundlesMetadata) || !isset($bundlesMetadata['FrameworkBundle'])) {
            return false;
        }

        // Symfony 8.2+ : AssetMapperBundle ; avant : configuration fournie par FrameworkBundle
        return isset($bundlesMetadata['AssetMapperBundle'])
            || is_file($bundlesMetadata['FrameworkBundle']['path'].'/Resources/config/asset_mapper.php');
    }
}
