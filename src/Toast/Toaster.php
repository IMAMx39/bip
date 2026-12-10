<?php

declare(strict_types=1);

namespace Imamx95\Bip\Toast;

use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\FlashBagAwareSessionInterface;
use Symfony\Component\HttpFoundation\Session\Flash\FlashBagInterface;

/**
 * Point d'entrée côté serveur : met les toasts en file dans la session (comme des flashes)
 * jusqu'au prochain rendu de {{ bip_toaster() }}.
 */
final class Toaster
{
    public const FLASH_KEY = '_bip_toast';

    /**
     * @param bool $convertFlashes convertir aussi les flashes classiques (addFlash) en toasts
     */
    public function __construct(
        private readonly RequestStack $requestStack,
        private readonly bool $convertFlashes = true,
    ) {
    }

    public function add(Toast $toast): void
    {
        $this->flashBag()?->add(self::FLASH_KEY, $toast->toArray());
    }

    public function success(string $title, ?string $description = null): void
    {
        $this->add(Toast::success($title)->description($description));
    }

    public function error(string $title, ?string $description = null): void
    {
        $this->add(Toast::error($title)->description($description));
    }

    public function warning(string $title, ?string $description = null): void
    {
        $this->add(Toast::warning($title)->description($description));
    }

    public function info(string $title, ?string $description = null): void
    {
        $this->add(Toast::info($title)->description($description));
    }

    /**
     * Vide la file et renvoie les toasts à afficher, dans l'ordre d'ajout.
     *
     * @return list<Toast>
     */
    public function consume(): array
    {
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
                        $toasts[] = Toast::create(ToastType::fromFlashType((string) $type), $message);
                    }
                }
            }
        }

        return $toasts;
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
