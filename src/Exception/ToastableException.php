<?php

declare(strict_types=1);

namespace Imamx95\Bip\Exception;

use Imamx95\Bip\Toast\Toast;

/**
 * Exception métier qui s'affiche en toast au lieu de la page d'erreur.
 *
 *     final class StockInsuffisant extends \DomainException implements ToastableException
 *     {
 *         public function toToast(): Toast
 *         {
 *             return Toast::warning('Stock insuffisant')->description($this->getMessage());
 *         }
 *     }
 *
 * Pour garder le domaine indépendant de Bip, listez plutôt l'exception dans bip.exceptions.
 */
interface ToastableException extends \Throwable
{
    public function toToast(): Toast;
}
