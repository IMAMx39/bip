<?php

declare(strict_types=1);

namespace Imamx95\Bip\Tests\Unit;

use Imamx95\Bip\DependencyInjection\Compiler\MessengerToastPass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;

final class MessengerToastPassTest extends TestCase
{
    /**
     * @param array<string, list<array{id: string}>> $buses middlewares de chaque bus
     */
    private function process(array $buses, bool $withMiddleware = true): ContainerBuilder
    {
        $container = new ContainerBuilder();
        if ($withMiddleware) {
            $container->register(MessengerToastPass::MIDDLEWARE_ID, \stdClass::class);
        }
        foreach ($buses as $busId => $middleware) {
            $container->register($busId, \stdClass::class)->addTag('messenger.bus');
            $container->setParameter($busId.'.middleware', $middleware);
        }

        (new MessengerToastPass())->process($container);

        return $container;
    }

    /**
     * @return list<string>
     */
    private static function ids(ContainerBuilder $container, string $busId): array
    {
        /** @var list<array{id: string}> $middleware */
        $middleware = $container->getParameter($busId.'.middleware');

        return array_column($middleware, 'id');
    }

    public function testInsertedJustBeforeSendingTheMessage(): void
    {
        $container = $this->process([
            'command.bus' => [['id' => 'add_bus_name_stamp_middleware'], ['id' => 'validation'], ['id' => 'send_message'], ['id' => 'chain'], ['id' => 'handle_message']],
            'query.bus' => [['id' => 'traceable'], ['id' => 'handle_message']],
        ]);

        self::assertSame(['add_bus_name_stamp_middleware', 'validation', MessengerToastPass::MIDDLEWARE_ID, 'send_message', 'chain', 'handle_message'], self::ids($container, 'command.bus'));
        // Bus sans middleware par défaut : avant le traitement
        self::assertSame(['traceable', MessengerToastPass::MIDDLEWARE_ID, 'handle_message'], self::ids($container, 'query.bus'));
    }

    public function testKeepsAPositionChosenInTheConfiguration(): void
    {
        $middleware = [['id' => MessengerToastPass::MIDDLEWARE_ID], ['id' => 'validation'], ['id' => 'send_message']];
        $container = $this->process(['command.bus' => $middleware]);

        self::assertSame([MessengerToastPass::MIDDLEWARE_ID, 'validation', 'send_message'], self::ids($container, 'command.bus'));
    }

    public function testAppendedWhenNoKnownMiddlewareIsFound(): void
    {
        $container = $this->process(['custom.bus' => [['id' => 'app.audit']]]);

        self::assertSame(['app.audit', MessengerToastPass::MIDDLEWARE_ID], self::ids($container, 'custom.bus'));
    }

    public function testNothingChangesWithoutMessenger(): void
    {
        $container = $this->process(['command.bus' => [['id' => 'send_message']]], withMiddleware: false);

        self::assertSame(['send_message'], self::ids($container, 'command.bus'));
    }
}
