<?php

declare(strict_types=1);

namespace Imamx95\Bip\LiveComponent;

use Imamx95\Bip\Toast\Toast;
use Imamx95\Bip\Toast\Toaster;
use Symfony\Contracts\Service\Attribute\Required;
use Symfony\UX\LiveComponent\LiveResponder;

/**
 * Affiche un toast depuis une LiveAction, sans JavaScript :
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
 *             $this->toast(Toast::success('Devis enregistré'));
 *         }
 *     }
 *
 * Le toast est envoyé avec la réponse du composant (événement navigateur bip:toast) :
 * messages traduits et jetons CSRF générés comme avec le ToastTrait des contrôleurs.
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
            throw new \LogicException(\sprintf('LiveToastTrait n\'a pas été initialisé dans "%s". Le composant est-il autowiré ?', static::class));
        }

        $data = $this->bipLiveToaster->normalize($toast);
        $this->bipLiveToaster->record($data, 'live_component');
        $this->bipLiveResponder->dispatchBrowserEvent('bip:toast', $data);
    }
}
