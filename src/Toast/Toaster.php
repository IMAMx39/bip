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
 * Point d'entrée côté serveur : met les toasts en file dans la session (comme des flashes)
 * jusqu'au prochain rendu de {{ bip_toaster() }}.
 *
 * Les messages traduisibles sont traduits dès l'ajout, dans la langue de la requête en cours,
 * et les jetons CSRF des actions POST sont générés à ce moment-là.
 */
final class Toaster implements ResetInterface
{
    public const FLASH_KEY = '_bip_toast';

    /** @var list<array{channel: string, toast: array<string, mixed>}> */
    private array $sent = [];

    /** @var list<array<string, mixed>> */
    private array $displayed = [];

    /** @var list<array<string, mixed>> toasts mis en file pendant la requête et pas encore lus */
    private array $queued = [];

    /**
     * @param bool        $convertFlashes         convertir aussi les flashes classiques (addFlash) en toasts
     * @param string|null $flashTranslationDomain domaine utilisé pour traduire les flashes classiques ; null = pas de traduction
     * @param bool        $collect                garder la trace des toasts de la requête pour le Profiler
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
     * Données d'un toast prêtes pour le navigateur : messages traduits, jetons CSRF générés.
     *
     * @return array<string, mixed>
     */
    public function normalize(Toast $toast, ?string $locale = null): array
    {
        return $this->withCsrfTokens($toast)->toArray($this->translator, $locale);
    }

    /**
     * Fragment Turbo Stream qui affiche les toasts, messages traduits.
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
     * Réponse Turbo Stream qui affiche les toasts, messages traduits.
     */
    public function streamResponse(Toast ...$toasts): Response
    {
        return ToastStream::createResponse($this->stream(...$toasts));
    }

    /**
     * Vide la file et renvoie les toasts à afficher, dans l'ordre d'ajout.
     *
     * @return list<Toast>
     */
    public function consume(): array
    {
        // Nouveau visiteur : rien en attente. Lire les flashes démarrerait la session, et Symfony rendrait
        // la page privée (plus de cache HTTP partagé).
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
     * Garde la trace d'un toast envoyé, pour le Profiler.
     *
     * @internal
     *
     * @param array<string, mixed> $data    toast normalisé
     * @param string               $channel session, turbo_stream, live_component, mercure…
     */
    public function record(array $data, string $channel): void
    {
        if ($this->collect) {
            $this->sent[] = ['channel' => $channel, 'toast' => $data];
        }
    }

    /**
     * Toasts envoyés pendant la requête, et toasts affichés par {{ bip_toaster() }}.
     *
     * @internal utilisé par le Profiler
     *
     * @return array{sent: list<array{channel: string, toast: array<string, mixed>}>, displayed: list<array<string, mixed>>, queued: list<array<string, mixed>>}
     */
    public function getJournal(): array
    {
        return ['sent' => $this->sent, 'displayed' => $this->displayed, 'queued' => $this->queued];
    }

    /**
     * Toasts en file dans la session, sans les retirer. La session doit déjà être démarrée.
     *
     * @internal utilisé par le Profiler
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

        $manager = $this->csrfTokenManager ?? throw new \LogicException('Une action de toast demande un jeton CSRF, mais la protection CSRF n\'est pas disponible. Installez symfony/security-csrf et activez framework.csrf_protection.');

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
