<?php

declare(strict_types=1);

namespace Imamx95\Bip\Controller;

use Imamx95\Bip\Toast\Toast;
use Imamx95\Bip\Toast\Toaster;
use Symfony\Contracts\Service\Attribute\Required;

/**
 * À utiliser dans un contrôleur autowiré :
 *
 *     use ToastTrait;
 *     $this->toast(Toast::success('Commande enregistrée'));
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
        if (null === $this->bipToaster) {
            throw new \LogicException(\sprintf('Le Toaster n\'a pas été injecté dans "%s". Le contrôleur est-il autowiré ?', static::class));
        }

        $this->bipToaster->add($toast);
    }
}
