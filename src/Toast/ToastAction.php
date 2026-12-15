<?php

declare(strict_types=1);

namespace Imamx95\Bip\Toast;

use Symfony\Contracts\Translation\TranslatableInterface;

/**
 * Bouton affiché dans un toast : un lien (GET) ou un petit formulaire (POST, avec jeton CSRF).
 */
final readonly class ToastAction
{
    public const METHODS = ['GET', 'POST'];

    /**
     * @param string|null $csrfTokenId identifiant du jeton CSRF à générer (actions POST), comme pour isCsrfTokenValid()
     * @param string|null $token       jeton CSRF déjà généré (rempli par le Toaster)
     */
    public function __construct(
        public string|TranslatableInterface $label,
        public string $url,
        public string $method = 'GET',
        public ?string $csrfTokenId = null,
        public ?string $token = null,
    ) {
        if (!\in_array($method, self::METHODS, true)) {
            throw new \InvalidArgumentException(\sprintf('Method "%s" is not supported for a toast action. Possible values: %s.', $method, implode(', ', self::METHODS)));
        }
        if ('GET' === $method && null !== $csrfTokenId) {
            throw new \InvalidArgumentException('A CSRF token only makes sense for a POST action.');
        }
    }

    public function withToken(string $token): self
    {
        return new self($this->label, $this->url, $this->method, $this->csrfTokenId, $token);
    }

    public function needsToken(): bool
    {
        return null !== $this->csrfTokenId && null === $this->token;
    }

    /**
     * @param \Closure(string|TranslatableInterface): string $translate
     *
     * @return array{label: string, url: string, method?: 'POST', token?: string}
     */
    public function toArray(\Closure $translate): array
    {
        if ($this->needsToken()) {
            throw new \LogicException(\sprintf('The action "%s" needs a CSRF token: add the toast with the Toaster ($this->toast(), $this->toastStream(), Toaster::streamResponse()) rather than with ToastStream.', $this->url));
        }

        $data = ['label' => $translate($this->label), 'url' => $this->url];
        if ('POST' === $this->method) {
            $data['method'] = 'POST';
        }
        if (null !== $this->token) {
            $data['token'] = $this->token;
        }

        return $data;
    }
}
