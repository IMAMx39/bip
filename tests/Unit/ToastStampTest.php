<?php

declare(strict_types=1);

namespace Imamx95\Bip\Tests\Unit;

use Imamx95\Bip\Mercure\ToastPublisher;
use Imamx95\Bip\Messenger\ToastMiddleware;
use Imamx95\Bip\Messenger\ToastStamp;
use Imamx95\Bip\Toast\Toast;
use Imamx95\Bip\Toast\Toaster;
use PHPUnit\Framework\TestCase;
use Psr\Log\AbstractLogger;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Mercure\HubRegistry;
use Symfony\Component\Mercure\Jwt\StaticTokenProvider;
use Symfony\Component\Mercure\MockHub;
use Symfony\Component\Mercure\Update;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Event\WorkerMessageFailedEvent;
use Symfony\Component\Messenger\Exception\HandlerFailedException;
use Symfony\Component\Messenger\Handler\HandlersLocator;
use Symfony\Component\Messenger\MessageBus;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Middleware\HandleMessageMiddleware;
use Symfony\Component\Messenger\Middleware\SendMessageMiddleware;
use Symfony\Component\Messenger\Stamp\ConsumedByWorkerStamp;
use Symfony\Component\Messenger\Stamp\ReceivedStamp;
use Symfony\Component\Messenger\Transport\InMemory\InMemoryTransport;
use Symfony\Component\Messenger\Transport\Sender\SenderInterface;
use Symfony\Component\Messenger\Transport\Sender\SendersLocator;
use Symfony\Component\Messenger\Transport\Sync\SyncTransport;
use Symfony\Component\Security\Core\User\InMemoryUser;

final class ToastStampTest extends TestCase
{
    /** @var list<array<string, mixed>> toasts poussés, dans l'ordre */
    private array $pushed = [];

    /** @var list<string> */
    private array $warnings = [];

    private bool $hubDown = false;

    private function middleware(bool $withPublisher = true): ToastMiddleware
    {
        $hub = new MockHub('https://hub.example.com/.well-known/mercure', new StaticTokenProvider('jwt'), function (Update $update): string {
            if ($this->hubDown) {
                throw new \RuntimeException('Hub injoignable');
            }
            foreach (json_decode($update->getData(), true) as $toast) {
                $this->pushed[] = $toast + ['topic' => $update->getTopics()[0]];
            }

            return 'id';
        });

        $logger = new class($this->warnings) extends AbstractLogger {
            /** @param list<string> $warnings */
            public function __construct(private array &$warnings)
            {
            }

            public function log($level, \Stringable|string $message, array $context = []): void
            {
                $this->warnings[] = (string) $message;
            }
        };

        return new ToastMiddleware(
            $withPublisher ? new ToastPublisher(new HubRegistry($hub), new Toaster(new RequestStack())) : null,
            $logger,
        );
    }

    /**
     * @param \Closure(object): mixed $handler
     */
    private function bus(ToastMiddleware $middleware, \Closure $handler, ?SenderInterface $transport = null): MessageBus
    {
        $stack = [$middleware];
        if (null !== $transport) {
            $stack[] = new SendMessageMiddleware(new SendersLocator(
                [\stdClass::class => ['async']],
                new class($transport) implements \Psr\Container\ContainerInterface {
                    public function __construct(private readonly SenderInterface $transport)
                    {
                    }

                    public function get(string $id): SenderInterface
                    {
                        return $this->transport;
                    }

                    public function has(string $id): bool
                    {
                        return 'async' === $id;
                    }
                },
            ));
        }
        $stack[] = new HandleMessageMiddleware(new HandlersLocator([\stdClass::class => [$handler]]));

        return new MessageBus($stack);
    }

    private function stamp(): ToastStamp
    {
        return new ToastStamp(
            new InMemoryUser('imam@exemple.fr', null),
            success: Toast::success('Export prêt'),
            failure: Toast::error('Export échoué'),
            id: 'export-42',
        );
    }

    public function testStampKeepsTheUserIdentifierAndGivesBothToastsTheSameId(): void
    {
        $stamp = new ToastStamp(new InMemoryUser('imam@exemple.fr', null), success: Toast::success('OK'), failure: Toast::error('KO'));

        self::assertSame('imam@exemple.fr', $stamp->getUser());
        self::assertStringStartsWith('bip-messenger-', $stamp->getId());
        self::assertSame($stamp->getId(), $stamp->getSuccess()?->getId());
        self::assertSame($stamp->getId(), $stamp->getFailure()?->getId());

        // Un toast qui a déjà son id le garde
        $stamp = new ToastStamp('42', success: Toast::success('OK')->id('mon-id'), id: 'commun');
        self::assertSame('mon-id', $stamp->getSuccess()?->getId());
        self::assertSame('commun', $stamp->getId());
    }

    public function testStampSurvivesSerialization(): void
    {
        $stamp = unserialize(serialize(new Envelope(new \stdClass(), [$this->stamp()])))->last(ToastStamp::class);

        self::assertInstanceOf(ToastStamp::class, $stamp);
        self::assertSame('Export prêt', $stamp->getSuccess()?->getTitle());
        self::assertSame('export-42', $stamp->getFailure()?->getId());
    }

    public function testStampNeedsAToastAndAUser(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new ToastStamp('42');
    }

    public function testSuccessIsPushedWhenTheMessageIsHandledDirectly(): void
    {
        $this->bus($this->middleware(), static fn () => null)->dispatch(new \stdClass(), [$this->stamp()]);

        self::assertSame([['type' => 'success', 'title' => 'Export prêt', 'id' => 'export-42', 'topic' => 'bip/toasts/imam%40exemple.fr']], $this->pushed);
    }

    public function testNothingIsPushedWhenTheMessageIsOnlySentToATransport(): void
    {
        $transport = new InMemoryTransport();
        $this->bus($this->middleware(), static fn () => null, $transport)->dispatch(new \stdClass(), [$this->stamp()]);

        self::assertCount(1, $transport->getSent());
        self::assertSame([], $this->pushed);
    }

    public function testSuccessIsPushedWhenTheWorkerHandlesTheMessage(): void
    {
        $this->bus($this->middleware(), static fn () => null)->dispatch(
            new Envelope(new \stdClass(), [$this->stamp(), new ReceivedStamp('async'), new ConsumedByWorkerStamp()]),
        );

        self::assertSame(['Export prêt'], array_column($this->pushed, 'title'));
    }

    public function testWorkerFailureWaitsForTheLastRetry(): void
    {
        $middleware = $this->middleware();
        $envelope = new Envelope(new \stdClass(), [$this->stamp(), new ReceivedStamp('async'), new ConsumedByWorkerStamp()]);

        try {
            $this->bus($middleware, static fn () => throw new \RuntimeException('Disque plein'))->dispatch($envelope);
            self::fail('Le handler devait échouer.');
        } catch (HandlerFailedException) {
        }
        self::assertSame([], $this->pushed, 'le worker décide : pas de toast dans le middleware');

        $event = new WorkerMessageFailedEvent($envelope, 'async', new \RuntimeException('Disque plein'));
        $event->setForRetry();
        $middleware->onWorkerMessageFailed($event);
        self::assertSame([], $this->pushed, 'une nouvelle tentative est prévue');

        $middleware->onWorkerMessageFailed(new WorkerMessageFailedEvent($envelope, 'async', new \RuntimeException('Disque plein')));
        self::assertSame([['type' => 'error', 'title' => 'Export échoué', 'id' => 'export-42', 'topic' => 'bip/toasts/imam%40exemple.fr']], $this->pushed);
    }

    public function testFailureIsPushedOnceWhenTheMessageIsHandledInProcess(): void
    {
        $middleware = $this->middleware();
        // Transport sync:// : le message est reçu dans le même processus, l'erreur remonte au dispatch() d'origine
        $inner = $this->bus($middleware, static fn () => throw new \RuntimeException('Disque plein'));

        try {
            $inner->dispatch(new Envelope(new \stdClass(), [$this->stamp(), new ReceivedStamp('sync')]));
        } catch (HandlerFailedException) {
        }
        self::assertSame([], $this->pushed);

        try {
            $this->bus($middleware, static fn () => throw new \RuntimeException('Disque plein'))->dispatch(new \stdClass(), [$this->stamp()]);
            self::fail('Le handler devait échouer.');
        } catch (HandlerFailedException) {
        }
        self::assertSame(['Export échoué'], array_column($this->pushed, 'title'));
    }

    /**
     * Transport sync:// réel : le message repasse dans le même bus, avec un ReceivedStamp.
     *
     * @param \Closure(object): mixed $handler
     */
    private function syncBus(ToastMiddleware $middleware, \Closure $handler): MessageBus
    {
        $proxy = new class implements MessageBusInterface {
            public ?MessageBusInterface $bus = null;

            public function dispatch(object $message, array $stamps = []): Envelope
            {
                return $this->bus?->dispatch($message, $stamps) ?? throw new \LogicException('Bus absent');
            }
        };

        return $proxy->bus = $this->bus($middleware, $handler, new SyncTransport($proxy));
    }

    public function testSyncTransportPushesTheSuccessOnce(): void
    {
        $this->syncBus($this->middleware(), static fn () => null)->dispatch(new \stdClass(), [$this->stamp()]);

        self::assertSame(['Export prêt'], array_column($this->pushed, 'title'));
    }

    public function testSyncTransportPushesTheFailureOnce(): void
    {
        try {
            $this->syncBus($this->middleware(), static fn () => throw new \RuntimeException('Disque plein'))->dispatch(new \stdClass(), [$this->stamp()]);
            self::fail('Le handler devait échouer.');
        } catch (HandlerFailedException) {
        }

        self::assertSame(['Export échoué'], array_column($this->pushed, 'title'));
    }

    public function testMessagesWithoutStampAreLeftAlone(): void
    {
        $handled = false;
        $this->bus($this->middleware(withPublisher: false), static function () use (&$handled): void {
            $handled = true;
        })->dispatch(new \stdClass());

        self::assertTrue($handled);
        self::assertSame([], $this->pushed);
    }

    public function testStampWithoutMercureIsAClearError(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('bip.mercure');

        $this->bus($this->middleware(withPublisher: false), static fn () => null)->dispatch(new \stdClass(), [$this->stamp()]);
    }

    public function testAMercureErrorNeverFailsTheMessage(): void
    {
        $this->hubDown = true;
        $envelope = $this->bus($this->middleware(), static fn () => 'fait')->dispatch(new \stdClass(), [$this->stamp()]);

        self::assertNotNull($envelope->last(\Symfony\Component\Messenger\Stamp\HandledStamp::class));
        self::assertCount(1, $this->warnings);
        self::assertStringContainsString('Mercure', $this->warnings[0]);
    }
}
