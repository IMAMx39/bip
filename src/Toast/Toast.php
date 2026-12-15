<?php

declare(strict_types=1);

namespace Imamx95\Bip\Toast;

use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\Contracts\Translation\TranslatorTrait;

/**
 * Immutable toast: each method returns a new instance.
 *
 *     Toast::success('Invoice validated')
 *         ->description('Sent to billing@example.com')
 *         ->action('Open', '/invoices/118')
 *         ->id('invoice-118');
 *
 * The title and the description accept a translatable message:
 *
 *     Toast::success(new TranslatableMessage('invoice.validated', ['%number%' => 'FA-118']))
 *
 * POST action protected by a CSRF token ("Undo" button after a deletion):
 *
 *     Toast::success('Customer deleted')
 *         ->action('Undo', '/customers/42/restore', method: 'POST', csrfTokenId: 'restore-42')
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
            throw new \InvalidArgumentException('A toast title cannot be empty.');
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
     * A toast shown with the id of a visible one morphs in place instead of creating a new one.
     */
    public function id(?string $id): self
    {
        $clone = clone $this;
        $clone->id = $id;

        return $clone;
    }

    /**
     * Display time in milliseconds. null = stays visible until dismissed.
     * If not called, the duration configured for the type applies.
     */
    public function duration(?int $milliseconds): self
    {
        if (null !== $milliseconds && $milliseconds <= 0) {
            throw new \InvalidArgumentException('The duration must be positive or null.');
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
     * Progress bar, from 0 to 100. null = no bar.
     *
     * Sending the same toast again (same id) with another value only moves the bar:
     *
     *     $publisher->push($user, Toast::loading('Importing products…')->id('import-7')->progress(40));
     */
    public function progress(int|float|null $percent): self
    {
        if (null !== $percent && ($percent < 0 || $percent > 100 || is_nan((float) $percent))) {
            throw new \InvalidArgumentException(\sprintf('The progress must be between 0 and 100, %s given.', $percent));
        }

        $clone = clone $this;
        $clone->progress = $percent;

        return $clone;
    }

    /**
     * Sound of this toast: true = always, false = never, null = depends on the configuration (bip.feedback).
     */
    public function sound(?bool $sound = true): self
    {
        $clone = clone $this;
        $clone->sound = $sound;

        return $clone;
    }

    /**
     * Vibration of this toast: true = always, false = never, null = depends on the configuration (bip.feedback).
     */
    public function vibrate(?bool $vibrate = true): self
    {
        $clone = clone $this;
        $clone->vibrate = $vibrate;

        return $clone;
    }

    /**
     * No sound and no vibration, whatever the configuration.
     */
    public function silent(): self
    {
        return $this->sound(false)->vibrate(false);
    }

    /**
     * Adds a button. The first one is highlighted.
     *
     * - GET (default): a link.
     * - POST: a small form submitted on click (handled by Turbo if it is installed).
     *   With $csrfTokenId, a CSRF token is added in the _token field: check it with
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
     * Generates the CSRF tokens of the POST actions that need one.
     *
     * @internal used by the Toaster
     *
     * @param \Closure(string): string $generate receives the token id, returns its value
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
     * Data sent to the browser. Translatable messages are translated with $translator;
     * without a translator, only their parameters are replaced.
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
     * Without the Translation component: only replaces the parameters (same behavior as TranslatorTrait).
     */
    private static function fallbackTranslator(): TranslatorInterface
    {
        return self::$fallbackTranslator ??= new class implements TranslatorInterface {
            use TranslatorTrait;
        };
    }
}
