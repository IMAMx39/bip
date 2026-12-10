<?php

declare(strict_types=1);

namespace Imamx95\Bip\Security;

use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Message du domaine de traduction « bip », avec un texte anglais de repli
 * (langue sans catalogue Bip, ou composant Translation absent).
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

        // Sans catalogue (ou avec le traducteur de repli), le traducteur renvoie la clé
        return $text === strtr($this->key, $this->parameters) ? strtr($this->default, $this->parameters) : $text;
    }
}
