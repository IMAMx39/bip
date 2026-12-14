<?php

declare(strict_types=1);

namespace Imamx95\Bip\DependencyInjection\Compiler;

use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * Ajoute le middleware des ToastStamp à chaque bus Messenger, juste avant l'envoi et le traitement
 * du message. Passe avant MessengerPass, qui construit les bus à partir du paramètre <bus>.middleware.
 *
 * Fonctionne avec toutes les versions de Symfony supportées (le tag messenger.middleware
 * n'existe qu'à partir de Symfony 8.2).
 *
 * @internal
 */
final class MessengerToastPass implements CompilerPassInterface
{
    public const MIDDLEWARE_ID = 'bip.messenger.toast_middleware';

    /** Middlewares du framework devant lesquels se placer, dans l'ordre de préférence. */
    private const BEFORE = ['send_message', 'messenger.middleware.send_message', 'handle_message', 'messenger.middleware.handle_message'];

    public function process(ContainerBuilder $container): void
    {
        if (!$container->hasDefinition(self::MIDDLEWARE_ID)) {
            return;
        }

        foreach (array_keys($container->findTaggedServiceIds('messenger.bus')) as $busId) {
            $parameter = $busId.'.middleware';
            if (!$container->hasParameter($parameter)) {
                continue;
            }

            /** @var list<array{id: string, arguments?: array<mixed>}> $middleware */
            $middleware = $container->getParameter($parameter);
            $ids = array_column($middleware, 'id');
            if (\in_array(self::MIDDLEWARE_ID, $ids, true)) {
                continue; // déjà placé à la main dans la configuration du bus
            }

            $position = \count($middleware);
            foreach (self::BEFORE as $before) {
                $index = array_search($before, $ids, true);
                if (false !== $index) {
                    $position = (int) $index;
                    break;
                }
            }

            array_splice($middleware, $position, 0, [['id' => self::MIDDLEWARE_ID]]);
            $container->setParameter($parameter, $middleware);
        }
    }
}
