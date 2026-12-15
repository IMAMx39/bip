<?php

declare(strict_types=1);

namespace Imamx95\Bip\Messenger;

use Imamx95\Bip\Mercure\ToastPublisher;
use Imamx95\Bip\Toast\Toast;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Event\WorkerMessageFailedEvent;
use Symfony\Component\Messenger\Middleware\MiddlewareInterface;
use Symfony\Component\Messenger\Middleware\StackInterface;
use Symfony\Component\Messenger\Stamp\HandledStamp;
use Symfony\Component\Messenger\Stamp\ReceivedStamp;
use Symfony\Component\Messenger\Stamp\SentStamp;

/**
 * Pushes the toasts of a ToastStamp. Added to every bus by the bundle.
 *
 * - Success: when a handler has processed the message (worker, sync:// transport, or no transport).
 *   A message that was only sent to a transport is not processed yet: nothing is pushed.
 * - Failure in a worker: only when it gives up for good (WorkerMessageFailedEvent without retry).
 * - Failure without a worker: at the dispatch() level, only once.
 *
 * A Mercure error never makes the message fail: the handler would run again.
 *
 * @internal
 */
final class ToastMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly ?ToastPublisher $publisher = null,
        private readonly ?LoggerInterface $logger = null,
    ) {
    }

    public function handle(Envelope $envelope, StackInterface $stack): Envelope
    {
        $stamp = $envelope->last(ToastStamp::class);
        if (null === $stamp) {
            return $stack->next()->handle($envelope, $stack);
        }

        if (null === $this->publisher) {
            throw new \LogicException('ToastStamp requires Mercure: enable bip.mercure. Try running "composer require symfony/mercure-bundle".');
        }

        // Received from a transport (worker or sync://): this is where the handler runs
        $received = null !== $envelope->last(ReceivedStamp::class);

        try {
            $result = $stack->next()->handle($envelope, $stack);
        } catch (\Throwable $e) {
            // Received from a transport: the worker decides about retries (onWorkerMessageFailed),
            // and a sync:// failure bubbles up to the original dispatch(), which reports it.
            if (!$received) {
                $this->push($stamp, $stamp->getFailure());
            }

            throw $e;
        }

        $handled = [] !== $result->all(HandledStamp::class);
        // Sent to a transport without being received here: not processed yet (async), or already reported (sync://)
        $sentAway = !$received && [] !== $result->all(SentStamp::class);

        if ($handled && !$sentAway) {
            $this->push($stamp, $stamp->getSuccess());
        }

        return $result;
    }

    public function onWorkerMessageFailed(WorkerMessageFailedEvent $event): void
    {
        $stamp = $event->getEnvelope()->last(ToastStamp::class);
        if (null !== $stamp && !$event->willRetry()) {
            $this->push($stamp, $stamp->getFailure());
        }
    }

    private function push(ToastStamp $stamp, ?Toast $toast): void
    {
        if (null === $toast || null === $this->publisher) {
            return;
        }

        try {
            $this->publisher->push($stamp->getUser(), $toast, $stamp->getLocale());
        } catch (\Throwable $e) {
            $this->logger?->warning('Bip: the toast of the message could not be sent through Mercure: {error}', [
                'error' => $e->getMessage(),
                'exception' => $e,
            ]);
        }
    }
}
