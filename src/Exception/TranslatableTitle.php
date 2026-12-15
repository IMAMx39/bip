<?php

declare(strict_types=1);

namespace Imamx95\Bip\Exception;

use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Title translated in a given domain, without depending on symfony/translation.
 *
 * @internal
 */
final class TranslatableTitle implements TranslatableInterface
{
    public function __construct(
        private readonly string $message,
        private readonly string $domain,
    ) {
    }

    public function trans(TranslatorInterface $translator, ?string $locale = null): string
    {
        return $translator->trans($this->message, [], $this->domain, $locale);
    }
}
