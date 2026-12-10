<?php

declare(strict_types=1);

namespace Imamx95\Bip\Toast;

/**
 * Bouton affiché dans un toast. Côté serveur, une action est un lien.
 */
final readonly class ToastAction
{
    public function __construct(
        public string $label,
        public string $url,
    ) {
    }

    /**
     * @return array{label: string, url: string}
     */
    public function toArray(): array
    {
        return ['label' => $this->label, 'url' => $this->url];
    }
}
