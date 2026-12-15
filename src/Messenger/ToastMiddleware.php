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
 * Pousse les toasts d'un ToastStamp. Ajouté à tous les bus par le bundle.
 *
 * - Succès : quand un handler a traité le message (worker, transport sync://, ou sans transport).
 *   Un message seulement envoyé vers un transport n'est pas encore traité : rien n'est poussé.
 * - Échec dans un worker : à l'abandon définitif seulement (WorkerMessageFailedEvent sans nouvelle tentative).
 * - Échec sans worker : au niveau du dispatch(), une seule fois.
 *
 * Une erreur de Mercure ne fait jamais échouer le message : le handler serait relancé.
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

        // Reçu d'un transport (worker ou sync://) : c'est ici que le handler s'exécute
        $received = null !== $envelope->last(ReceivedStamp::class);

        try {
            $result = $stack->next()->handle($envelope, $stack);
        } catch (\Throwable $e) {
            // Reçu d'un transport : le worker décide des nouvelles tentatives (onWorkerMessageFailed),
            // et un échec avec sync:// remonte jusqu'au dispatch() d'origine, qui le signale.
            if (!$received) {
                $this->push($stamp, $stamp->getFailure());
            }

            throw $e;
        }

        $handled = [] !== $result->all(HandledStamp::class);
        // Envoyé à un transport sans être reçu ici : pas encore traité (asynchrone), ou déjà signalé (sync://)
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
