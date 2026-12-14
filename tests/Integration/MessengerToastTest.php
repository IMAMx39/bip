<?php

declare(strict_types=1);

namespace Imamx95\Bip\Tests\Integration;

use Imamx95\Bip\Messenger\ToastStamp;
use Imamx95\Bip\Tests\Integration\Fixtures\TestKernel;
use Imamx95\Bip\Toast\Toast;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Messenger\MessageBusInterface;

/**
 * Le middleware des ToastStamp est ajouté à chaque bus, sans configuration.
 */
final class MessengerToastTest extends TestCase
{
    private ?TestKernel $kernel = null;

    protected function tearDown(): void
    {
        $this->kernel?->shutdown();
    }

    /**
     * @param array<string, mixed> $messenger
     */
    private function boot(array $messenger): TestKernel
    {
        $this->kernel = new TestKernel(messengerConfig: $messenger);
        $this->kernel->boot();

        return $this->kernel;
    }

    public function testMiddlewareIsAddedToEveryBus(): void
    {
        $this->boot([
            'default_bus' => 'command.bus',
            'buses' => [
                'command.bus' => [],
                'query.bus' => ['default_middleware' => ['allow_no_handlers' => true]],
            ],
        ]);
        $container = $this->kernel?->getContainer()->get('test.service_container');

        foreach (['command.bus', 'query.bus'] as $busId) {
            /** @var MessageBusInterface $bus */
            $bus = $container->get($busId);

            try {
                // Sans bip.mercure, un ToastStamp est une erreur de configuration : elle prouve que le middleware est passé
                $bus->dispatch(new \stdClass(), [new ToastStamp('42', success: Toast::success('Export prêt'))]);
                self::fail(\sprintf('Le middleware de Bip n\'est pas dans %s.', $busId));
            } catch (\LogicException $e) {
                self::assertStringContainsString('bip.mercure', $e->getMessage());
            }
        }
    }

    public function testMiddlewareRunsInTheRealBus(): void
    {
        // Sans bip.mercure, un ToastStamp est une erreur de configuration : elle prouve que le middleware est passé
        $this->boot(['buses' => ['messenger.bus.default' => []]]);

        /** @var MessageBusInterface $bus */
        $bus = $this->kernel?->getContainer()->get('test.service_container')->get('messenger.default_bus');

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('bip.mercure');

        $bus->dispatch(new \stdClass(), [new ToastStamp('42', success: Toast::success('Export prêt'))]);
    }
}
