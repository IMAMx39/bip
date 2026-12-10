<?php

declare(strict_types=1);

namespace Imamx95\Bip\Controller;

use Imamx95\Bip\Toast\Toast;
use Imamx95\Bip\Toast\Toaster;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Contracts\Service\Attribute\Required;

/**
 * À utiliser dans un contrôleur autowiré :
 *
 *     use ToastTrait;
 *     $this->toast(Toast::success('Commande enregistrée'));
 *
 * Sans rechargement (Turbo Stream) :
 *
 *     return $this->toastStream(Toast::success('Ajouté au panier'));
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
     * Réponse Turbo Stream qui affiche les toasts sans recharger la page (messages traduits).
     */
    protected function toastStream(Toast ...$toasts): Response
    {
        return $this->requireBipToaster()->streamResponse(...$toasts);
    }

    private function requireBipToaster(): Toaster
    {
        if (null === $this->bipToaster) {
            throw new \LogicException(\sprintf('Le Toaster n\'a pas été injecté dans "%s". Le contrôleur est-il autowiré ?', static::class));
        }

        return $this->bipToaster;
    }
}
