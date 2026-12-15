<?php

declare(strict_types=1);

namespace Imamx95\Bip\Security;

use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Message of the "bip" translation domain, with an English fallback
 * (language without a Bip catalogue, or Translation component not installed).
 *
 * @internal
 */
final class BipMessage implements TranslatableInterface
{
    /**
     * @param array<string, string> $parameters
     */
    public function __construct(
        private readonly string $key,
        private readonly string $default,
        private readonly array $parameters = [],
    ) {
    }

    public function trans(TranslatorInterface $translator, ?string $locale = null): string
    {
        $text = $translator->trans($this->key, $this->parameters, 'bip', $locale);

        // Without a catalogue (or with the fallback translator), the translator returns the key
        return $text === strtr($this->key, $this->parameters) ? strtr($this->default, $this->parameters) : $text;
    }
}
