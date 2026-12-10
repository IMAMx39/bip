<?php

declare(strict_types=1);

namespace Imamx95\Bip\Toast;

enum ToastType: string
{
    case Success = 'success';
    case Error = 'error';
    case Warning = 'warning';
    case Info = 'info';
    case Loading = 'loading';

    /**
     * Convertit un type de flash Symfony classique (success, danger, notice…) en type de toast.
     */
    public static function fromFlashType(string $flashType): self
    {
        return match (strtolower($flashType)) {
            'success' => self::Success,
            'error', 'danger' => self::Error,
            'warning' => self::Warning,
            'loading' => self::Loading,
            default => self::Info,
        };
    }
}
