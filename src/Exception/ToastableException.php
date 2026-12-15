<?php

declare(strict_types=1);

namespace Imamx95\Bip\Exception;

use Imamx95\Bip\Toast\Toast;

/**
 * Business exception shown as a toast instead of the error page.
 *
 *     final class OutOfStock extends \DomainException implements ToastableException
 *     {
 *         public function toToast(): Toast
 *         {
 *             return Toast::warning('Out of stock')->description($this->getMessage());
 *         }
 *     }
 *
 * To keep the domain independent from Bip, list the exception in bip.exceptions instead.
 */
interface ToastableException extends \Throwable
{
    public function toToast(): Toast;
}
