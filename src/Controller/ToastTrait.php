<?php

declare(strict_types=1);

namespace Imamx95\Bip\Controller;

use Imamx95\Bip\Toast\Toast;
use Imamx95\Bip\Toast\Toaster;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Contracts\Service\Attribute\Required;

/**
 * To use in an autowired controller:
 *
 *     use ToastTrait;
 *     $this->toast(Toast::success('Order saved'));
 *
 * Without reloading the page (Turbo Stream):
 *
 *     return $this->toastStream(Toast::success('Added to cart'));
 */
trait ToastTrait
{
    private ?Toaster $bipToaster = null;

    #[Required]
    public function setBipToaster(Toaster $toaster): void
    {
        $this->bipToaster = $toaster;
    }

    protected function toast(Toast $toast): void
    {
        $this->requireBipToaster()->add($toast);
    }

    /**
     * Turbo Stream response that shows the toasts without reloading the page (translated messages).
     */
    protected function toastStream(Toast ...$toasts): Response
    {
        return $this->requireBipToaster()->streamResponse(...$toasts);
    }

    private function requireBipToaster(): Toaster
    {
        if (null === $this->bipToaster) {
            throw new \LogicException(\sprintf('The Toaster was not injected into "%s". Is the controller autowired?', static::class));
        }

        return $this->bipToaster;
    }
}
