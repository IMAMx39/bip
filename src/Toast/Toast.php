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
 *
 * Action POST protégée par CSRF (bouton « Annuler » après une suppression) :
 *
 *     Toast::success('Client supprimé')
 *         ->action('Annuler', '/clients/42/restaurer', method: 'POST', csrfTokenId: 'restore-42')
 */
final class Toast
{
    private string|TranslatableInterface|null $description = null;
    private ?string $id = null;
    private ?int $duration = null;
    private bool $durationSet = false;
    private int|float|null $progress = null;
    private ?bool $sound = null;
    private ?bool $vibrate = null;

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

    /**
     * Barre de progression, de 0 à 100. null = pas de barre.
     *
     * Renvoyer le même toast (même id) avec une autre valeur fait seulement avancer la barre :
     *
     *     $publisher->push($user, Toast::loading('Import des articles…')->id('import-7')->progress(40));
     */
    public function progress(int|float|null $percent): self
    {
        if (null !== $percent && ($percent < 0 || $percent > 100 || is_nan((float) $percent))) {
            throw new \InvalidArgumentException(\sprintf('La progression doit être comprise entre 0 et 100, %s donné.', $percent));
        }

        $clone = clone $this;
        $clone->progress = $percent;

        return $clone;
    }

    /**
     * Son de ce toast : true = toujours, false = jamais, null = selon la configuration (bip.feedback).
     */
    public function sound(?bool $sound = true): self
    {
        $clone = clone $this;
        $clone->sound = $sound;

        return $clone;
    }

    /**
     * Vibration de ce toast : true = toujours, false = jamais, null = selon la configuration (bip.feedback).
     */
    public function vibrate(?bool $vibrate = true): self
    {
        $clone = clone $this;
        $clone->vibrate = $vibrate;

        return $clone;
    }

    /**
     * Ni son ni vibration, quelle que soit la configuration.
     */
    public function silent(): self
    {
        return $this->sound(false)->vibrate(false);
    }

    /**
     * Ajoute un bouton. Le premier est mis en avant.
     *
     * - GET (par défaut) : un lien.
     * - POST : un petit formulaire envoyé au clic (intercepté par Turbo s'il est présent).
     *   Avec $csrfTokenId, un jeton CSRF est ajouté dans le champ _token : vérifiez-le avec
     *   $this->isCsrfTokenValid($csrfTokenId, $request->getPayload()->getString('_token')).
     */
    public function action(string|TranslatableInterface $label, string $url, string $method = 'GET', ?string $csrfTokenId = null): self
    {
        $clone = clone $this;
        $clone->actions[] = new ToastAction($label, $url, strtoupper($method), $csrfTokenId);

        return $clone;
    }

    public function getId(): ?string
    {
        return $this->id;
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

    public function getProgress(): int|float|null
    {
        return $this->progress;
    }

    /**
     * @return list<ToastAction>
     */
    public function getActions(): array
    {
        return $this->actions;
    }

    /**
     * Génère les jetons CSRF des actions POST qui en demandent un.
     *
     * @internal utilisé par le Toaster
     *
     * @param \Closure(string): string $generate reçoit l'identifiant du jeton, renvoie sa valeur
     */
    public function withCsrfTokens(\Closure $generate): self
    {
        $clone = clone $this;
        $clone->actions = array_map(
            static fn (ToastAction $a): ToastAction => null !== $a->csrfTokenId && $a->needsToken() ? $a->withToken($generate($a->csrfTokenId)) : $a,
            $this->actions,
        );

        return $clone;
    }

    /**
     * Données envoyées au navigateur. Les messages traduisibles sont traduits avec $translator ;
     * sans traducteur, seuls leurs paramètres sont remplacés.
     *
     * @return array{type: string, title: string, description?: string, id?: string, duration?: int|null, progress?: int|float, sound?: bool, vibrate?: bool, actions?: list<array{label: string, url: string, method?: 'POST', token?: string}>}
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
        if (null !== $this->progress) {
            $data['progress'] = $this->progress;
        }
        if (null !== $this->sound) {
            $data['sound'] = $this->sound;
        }
        if (null !== $this->vibrate) {
            $data['vibrate'] = $this->vibrate;
        }
        if ([] !== $this->actions) {
            $translate = static fn (string|TranslatableInterface $text): string => self::text($text, $translator, $locale);
            $data['actions'] = array_map(static fn (ToastAction $a): array => $a->toArray($translate), $this->actions);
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
        $progress = $data['progress'] ?? null;
        if (\is_int($progress) || \is_float($progress) || (\is_string($progress) && is_numeric($progress))) {
            $toast = $toast->progress(max(0, min(100, \is_string($progress) ? (float) $progress : $progress)));
        }
        if (\is_bool($data['sound'] ?? null)) {
            $toast = $toast->sound($data['sound']);
        }
        if (\is_bool($data['vibrate'] ?? null)) {
            $toast = $toast->vibrate($data['vibrate']);
        }
        foreach ((array) ($data['actions'] ?? []) as $action) {
            if (!\is_array($action) || !isset($action['label'], $action['url'])) {
                continue;
            }
            $method = 'POST' === ($action['method'] ?? null) ? 'POST' : 'GET';
            $toast->actions[] = new ToastAction(
                (string) $action['label'],
                (string) $action['url'],
                $method,
                token: 'POST' === $method && isset($action['token']) ? (string) $action['token'] : null,
            );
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
