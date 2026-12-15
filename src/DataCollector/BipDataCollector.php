<?php

declare(strict_types=1);

namespace Imamx95\Bip\DataCollector;

use Imamx95\Bip\Toast\Toaster;
use Symfony\Bundle\FrameworkBundle\DataCollector\AbstractDataCollector;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * "Bip" panel of the Profiler: toasts sent during the request (and through which channel),
 * toasts displayed by {{ bip_toaster() }}, toasts still queued for the next page.
 *
 * @internal
 */
final class BipDataCollector extends AbstractDataCollector
{
    /**
     * @param array<string, mixed> $config bundle configuration
     */
    public function __construct(
        private readonly Toaster $toaster,
        private readonly array $config,
    ) {
    }

    public function collect(Request $request, Response $response, ?\Throwable $exception = null): void
    {
        $journal = $this->toaster->getJournal();

        // Session still open: full queue (including toasts from previous requests).
        // Otherwise (already saved, depending on the Symfony version): toasts queued by this request.
        // The session is never started for the Profiler.
        $pending = $request->hasSession() && $request->getSession()->isStarted() ? $this->toaster->peek() : $journal['queued'];

        $this->data = [
            'sent' => $journal['sent'],
            'displayed' => $journal['displayed'],
            'pending' => $pending,
            'config' => $this->config,
        ];
    }

    public function getName(): string
    {
        return 'bip';
    }

    public static function getTemplate(): string
    {
        return '@Bip/Collector/bip.html.twig';
    }

    /**
     * @return list<array{channel: string, toast: array<string, mixed>}>
     */
    public function getSent(): array
    {
        return $this->data['sent'] ?? [];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getDisplayed(): array
    {
        return $this->data['displayed'] ?? [];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getPending(): array
    {
        return $this->data['pending'] ?? [];
    }

    /**
     * @return array<string, mixed>
     */
    public function getConfig(): array
    {
        return $this->data['config'] ?? [];
    }

    /**
     * Toasts the user sees because of this request: displayed on the page,
     * queued for the next page, or sent through a channel other than the session.
     */
    public function getCount(): int
    {
        $direct = array_filter($this->getSent(), static fn (array $entry): bool => 'session' !== $entry['channel']);

        return \count($this->getDisplayed()) + \count($this->getPending()) + \count($direct);
    }

    public function hasErrors(): bool
    {
        foreach ([...$this->getDisplayed(), ...$this->getPending(), ...array_column($this->getSent(), 'toast')] as $toast) {
            if ('error' === ($toast['type'] ?? null)) {
                return true;
            }
        }

        return false;
    }
}
