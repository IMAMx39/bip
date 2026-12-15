<?php

declare(strict_types=1);

namespace Imamx95\Bip\DependencyInjection\Compiler;

use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * Adds the ToastStamp middleware to each Messenger bus, right before the message is sent and handled.
 * Runs before MessengerPass, which builds the buses from the <bus>.middleware parameter.
 *
 * Works with every supported Symfony version (the messenger.middleware tag
 * only exists since Symfony 8.2).
 *
 * @internal
 */
final class MessengerToastPass implements CompilerPassInterface
{
    public const MIDDLEWARE_ID = 'bip.messenger.toast_middleware';

    /** Framework middlewares to be placed in front of, in order of preference. */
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
                continue; // already added by hand in the bus configuration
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
