<?php

declare(strict_types=1);

namespace Imamx95\Bip\Toast;

use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\Contracts\Translation\TranslatorTrait;

/**
 * Toast immuable : chaque méthode "with" renvoie une nouvelle instance.
 *
 *     Toast::success('Facture validée')
 *         ->description('Envoyée à compta@client.fr')
 *         ->action('Ouvrir', '/factures/118')
 *         ->id('invoice-118');
 *
 * Le titre et la description acceptent un message traduisible :
 *
 *     Toast::success(new TranslatableMessage('invoice.validated', ['%number%' => 'FA-118']))
 */
final class Toast
{
    private string|TranslatableInterface|null $description = null;
    private ?string $id = null;
    private ?int $duration = null;
    private bool $durationSet = false;

    private static ?TranslatorInterface $fallbackTranslator = null;

    /** @var list<ToastAction> */
    private array $actions = [];

    private function __construct(
        private readonly ToastType $type,
        private readonly string|TranslatableInterface $title,
    ) {
        if (\is_string($title) && '' === trim($title)) {
            throw new \InvalidArgumentException('Le titre d\'un toast ne peut pas être vide.');
        }
    }

    public static function create(ToastType $type, string|TranslatableInterface $title): self
    {
        return new self($type, $title);
    }

    public static function success(string|TranslatableInterface $title): self
    {
        return new self(ToastType::Success, $title);
    }

    public static function error(string|TranslatableInterface $title): self
    {
        return new self(ToastType::Error, $title);
    }

    public static function warning(string|TranslatableInterface $title): self
    {
        return new self(ToastType::Warning, $title);
    }

    public static function info(string|TranslatableInterface $title): self
    {
        return new self(ToastType::Info, $title);
    }

    public static function loading(string|TranslatableInterface $title): self
    {
        return new self(ToastType::Loading, $title);
    }

    public function description(string|TranslatableInterface|null $description): self
    {
        $clone = clone $this;
        $clone->description = $description;

        return $clone;
    }

    /**
     * Un toast affiché avec un id déjà visible se transforme sur place au lieu d'en créer un nouveau.
     */
    public function id(?string $id): self
    {
        $clone = clone $this;
        $clone->id = $id;

        return $clone;
    }

    /**
     * Durée d'affichage en millisecondes. null = reste affiché jusqu'à fermeture.
     * Sans appel, la durée configurée pour le type s'applique.
     */
    public function duration(?int $milliseconds): self
    {
        if (null !== $milliseconds && $milliseconds <= 0) {
            throw new \InvalidArgumentException('La durée doit être positive ou null.');
        }

        $clone = clone $this;
        $clone->duration = $milliseconds;
        $clone->durationSet = true;

        return $clone;
    }

    public function persistent(): self
    {
        return $this->duration(null);
    }

    public function action(string $label, string $url): self
    {
        $clone = clone $this;
        $clone->actions[] = new ToastAction($label, $url);

        return $clone;
    }

    public function getType(): ToastType
    {
        return $this->type;
    }

    public function getTitle(): string|TranslatableInterface
    {
        return $this->title;
    }

    public function getDescription(): string|TranslatableInterface|null
    {
        return $this->description;
    }

    /**
     * Données envoyées au navigateur. Les messages traduisibles sont traduits avec $translator ;
     * sans traducteur, seuls leurs paramètres sont remplacés.
     *
     * @return array{type: string, title: string, description?: string, id?: string, duration?: int|null, actions?: list<array{label: string, url: string}>}
     */
    public function toArray(?TranslatorInterface $translator = null, ?string $locale = null): array
    {
        $data = ['type' => $this->type->value, 'title' => self::text($this->title, $translator, $locale)];

        $description = null === $this->description ? '' : self::text($this->description, $translator, $locale);
        if ('' !== $description) {
            $data['description'] = $description;
        }
        if (null !== $this->id) {
            $data['id'] = $this->id;
        }
        if ($this->durationSet) {
            $data['duration'] = $this->duration;
        }
        if ([] !== $this->actions) {
            $data['actions'] = array_map(static fn (ToastAction $a): array => $a->toArray(), $this->actions);
        }

        return $data;
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $toast = new self(
            ToastType::tryFrom((string) ($data['type'] ?? '')) ?? ToastType::Info,
            (string) ($data['title'] ?? ''),
        );

        if (isset($data['description'])) {
            $toast = $toast->description((string) $data['description']);
        }
        if (isset($data['id'])) {
            $toast = $toast->id((string) $data['id']);
        }
        if (\array_key_exists('duration', $data)) {
            $toast = $toast->duration(null === $data['duration'] ? null : (int) $data['duration']);
        }
        foreach ((array) ($data['actions'] ?? []) as $action) {
            if (\is_array($action) && isset($action['label'], $action['url'])) {
                $toast = $toast->action((string) $action['label'], (string) $action['url']);
            }
        }

        return $toast;
    }

    private static function text(string|TranslatableInterface $message, ?TranslatorInterface $translator, ?string $locale): string
    {
        if (\is_string($message)) {
            return $message;
        }

        return $message->trans($translator ?? self::fallbackTranslator(), $locale);
    }

    /**
     * Sans composant Translation : remplace seulement les paramètres (comportement du TranslatorTrait).
     */
    private static function fallbackTranslator(): TranslatorInterface
    {
        return self::$fallbackTranslator ??= new class implements TranslatorInterface {
            use TranslatorTrait;
        };
    }
}
