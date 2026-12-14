<?php

declare(strict_types=1);

namespace Imamx95\Bip\Tests\Integration\Fixtures\Exception;

use Imamx95\Bip\Exception\ToastableException;
use Imamx95\Bip\Toast\Toast;

final class OrderLocked extends \RuntimeException implements ToastableException
{
    public function toToast(): Toast
    {
        return Toast::error('Commande verrouillée');
    }
}
