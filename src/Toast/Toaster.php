<?php

declare(strict_types=1);

namespace Imamx95\Bip\Toast;

use Imamx95\Bip\Turbo\ToastStream;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\Flash\FlashBagInterface;
use Symfony\Component\HttpFoundation\Session\FlashBagAwareSessionInterface;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Contracts\Service\ResetInterface;
use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Server-side entry point: queues the toasts in the session (like flashes)
 * until the next time {{ bip_toaster() }} is rendered.
 *
 * Translatable messages are translated as soon as they are added, in the language of the current request,
 * and the CSRF tokens of POST actions are generated at that time.
 */
final class Toaster implements ResetInterface
{
    public const FLASH_KEY = '_bip_toast';

    /** @var list<array{channel: string, toast: array<string, mixed>}> */
    private array $sent = [];

    /** @var list<array<string, mixed>> */
    private array $displayed = [];

    /** @var list<array<string, mixed>> toasts queued during the request and not read yet */
    private array $queued = [];

    /**
     * @param bool        $convertFlashes         also convert regular flashes (addFlash) to toasts
     * @param string|null $flashTranslationDomain domain used to translate regular flashes; null = no translation
     * @param bool        $collect                keep track of the toasts of the request for the Profiler
     */
    public function __construct(
        private readonly RequestStack $requestStack,
        private readonly bool $convertFlashes = true,
        private readonly ?TranslatorInterface $translator = null,
        private readonly ?string $flashTranslationDomain = null,
        private readonly ?CsrfTokenManagerInterface $csrfTokenManager = null,
        private readonly bool $collect = false,
    ) {
    }

    public function add(Toast $toast): void
    {
        $bag = $this->flashBag();
        if (null === $bag) {
            return;
        }

        $data = $this->normalize($toast);
        $bag->add(self::FLASH_KEY, $data);
        $this->record($data, 'session');
        if ($this->collect) {
            $this->queued[] = $data;
        }
    }

    public function success(string|TranslatableInterface $title, string|TranslatableInterface|null $description = null): void
    {
        $this->add(Toast::success($title)->description($description));
    }

    public function error(string|TranslatableInterface $title, string|TranslatableInterface|null $description = null): void
    {
        $this->add(Toast::error($title)->description($description));
    }

    public function warning(string|TranslatableInterface $title, string|TranslatableInterface|null $description = null): void
    {
        $this->add(Toast::warning($title)->description($description));
    }

    public function info(string|TranslatableInterface $title, string|TranslatableInterface|null $description = null): void
    {
        $this->add(Toast::info($title)->description($description));
    }

    /**
     * Toast data ready for the browser: translated messages, generated CSRF tokens.
     *
     * @return array<string, mixed>
     */
    public function normalize(Toast $toast, ?string $locale = null): array
    {
        return $this->withCsrfTokens($toast)->toArray($this->translator, $locale);
    }

    /**
     * Turbo Stream fragment that shows the toasts, with translated messages.
     */
    public function stream(Toast ...$toasts): string
    {
        $payloads = array_map($this->normalize(...), $toasts);
        foreach ($payloads as $data) {
            $this->record($data, 'turbo_stream');
        }

        return ToastStream::renderPayloads($payloads);
    }

    /**
     * Turbo Stream response that shows the toasts, with translated messages.
     */
    public function streamResponse(Toast ...$toasts): Response
    {
        return ToastStream::createResponse($this->stream(...$toasts));
    }

    /**
     * Empties the queue and returns the toasts to display, in the order they were added.
     *
     * @return list<Toast>
     */
    public function consume(): array
    {
        // New visitor: nothing is queued. Reading the flashes would start the session, and Symfony would make
        // the page private (no more shared HTTP cache).
        $request = $this->requestStack->getCurrentRequest();
        if (null === $request || !$request->hasSession() || (!$request->hasPreviousSession() && !$request->getSession()->isStarted())) {
            return [];
        }

        $bag = $this->flashBag();
        if (null === $bag) {
            return [];
        }

        $toasts = [];
        foreach ($bag->get(self::FLASH_KEY) as $data) {
            if (\is_array($data)) {
                $toasts[] = Toast::fromArray($data);
            }
        }

        if ($this->convertFlashes) {
            foreach ($bag->all() as $type => $messages) {
                foreach ($messages as $message) {
                    if (\is_string($message) && '' !== trim($message)) {
                        $toasts[] = Toast::create(ToastType::fromFlashType((string) $type), $this->translateFlash($message));
                    }
                }
            }
        }

        $this->queued = [];
        if ($this->collect) {
            foreach ($toasts as $toast) {
                $this->displayed[] = $toast->toArray();
            }
        }

        return $toasts;
    }

    /**
     * Keeps track of a sent toast, for the Profiler.
     *
     * @internal
     *
     * @param array<string, mixed> $data    normalized toast
     * @param string               $channel session, turbo_stream, live_component, mercure…
     */
    public function record(array $data, string $channel): void
    {
        if ($this->collect) {
            $this->sent[] = ['channel' => $channel, 'toast' => $data];
        }
    }

    /**
     * Toasts sent during the request, and toasts displayed by {{ bip_toaster() }}.
     *
     * @internal used by the Profiler
     *
     * @return array{sent: list<array{channel: string, toast: array<string, mixed>}>, displayed: list<array<string, mixed>>, queued: list<array<string, mixed>>}
     */
    public function getJournal(): array
    {
        return ['sent' => $this->sent, 'displayed' => $this->displayed, 'queued' => $this->queued];
    }

    /**
     * Toasts queued in the session, without removing them. The session must already be started.
     *
     * @internal used by the Profiler
     *
     * @return list<array<string, mixed>>
     */
    public function peek(): array
    {
        $pending = [];
        foreach ($this->flashBag()?->peek(self::FLASH_KEY) ?? [] as $data) {
            if (\is_array($data)) {
                $pending[] = $data;
            }
        }

        return $pending;
    }

    public function reset(): void
    {
        $this->sent = [];
        $this->displayed = [];
        $this->queued = [];
    }

    private function withCsrfTokens(Toast $toast): Toast
    {
        $needsToken = array_filter($toast->getActions(), static fn (ToastAction $a): bool => $a->needsToken());
        if ([] === $needsToken) {
            return $toast;
        }

        $manager = $this->csrfTokenManager ?? throw new \LogicException('A toast action needs a CSRF token, but CSRF protection is not available. Install symfony/security-csrf and enable framework.csrf_protection.');

        return $toast->withCsrfTokens(static fn (string $id): string => $manager->getToken($id)->getValue());
    }

    private function translateFlash(string $message): string
    {
        if (null === $this->translator || null === $this->flashTranslationDomain) {
            return $message;
        }

        return $this->translator->trans($message, [], $this->flashTranslationDomain);
    }

    private function flashBag(): ?FlashBagInterface
    {
        $request = $this->requestStack->getCurrentRequest();
        if (null === $request || !$request->hasSession()) {
            return null;
        }

        $session = $request->getSession();

        return $session instanceof FlashBagAwareSessionInterface ? $session->getFlashBag() : null;
    }
}
