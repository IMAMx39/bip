<?php

declare(strict_types=1);

namespace Imamx95\Bip\LiveComponent;

use Imamx95\Bip\Toast\Toast;
use Imamx95\Bip\Toast\Toaster;
use Symfony\Contracts\Service\Attribute\Required;
use Symfony\UX\LiveComponent\LiveResponder;

/**
 * Shows a toast from a LiveAction, without JavaScript:
 *
 *     #[AsLiveComponent]
 *     final class QuoteLines
 *     {
 *         use DefaultActionTrait;
 *         use LiveToastTrait;
 *
 *         #[LiveAction]
 *         public function save(): void
 *         {
 *             // …
 *             $this->toast(Toast::success('Quote saved'));
 *         }
 *     }
 *
 * The toast is sent with the component response (bip:toast browser event):
 * messages are translated and CSRF tokens generated, as with the ToastTrait of controllers.
 */
trait LiveToastTrait
{
    private ?LiveResponder $bipLiveResponder = null;
    private ?Toaster $bipLiveToaster = null;

    #[Required]
    public function setBipLiveToast(LiveResponder $liveResponder, Toaster $toaster): void
    {
        $this->bipLiveResponder = $liveResponder;
        $this->bipLiveToaster = $toaster;
    }

    protected function toast(Toast $toast): void
    {
        if (null === $this->bipLiveResponder || null === $this->bipLiveToaster) {
            throw new \LogicException(\sprintf('LiveToastTrait was not initialized in "%s". Is the component autowired?', static::class));
        }

        $data = $this->bipLiveToaster->normalize($toast);
        $this->bipLiveToaster->record($data, 'live_component');
        $this->bipLiveResponder->dispatchBrowserEvent('bip:toast', $data);
    }
}
