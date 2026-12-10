<?php

declare(strict_types=1);

namespace Imamx95\Bip\Twig;

use Imamx95\Bip\Toast\Toast;
use Imamx95\Bip\Toast\Toaster;
use Imamx95\Bip\Turbo\ToastStream;
use Twig\Environment;
use Twig\Extension\RuntimeExtensionInterface;

final class BipRuntime implements RuntimeExtensionInterface
{
    public const POSITIONS = ['top-left', 'top-center', 'top-right', 'bottom-left', 'bottom-center', 'bottom-right'];

    /**
     * @param array{position: string, max_visible: int, durations: array<string, int|null>, turbo_confirm: bool} $options
     */
    public function __construct(
        private readonly Environment $twig,
        private readonly Toaster $toaster,
        private readonly array $options,
    ) {
    }

    /**
     * À placer une fois dans base.html.twig, juste avant </body>.
     */
    public function renderToaster(?string $position = null): string
    {
        $position ??= $this->options['position'];
        if (!\in_array($position, self::POSITIONS, true)) {
            throw new \InvalidArgumentException(\sprintf('Position "%s" inconnue. Valeurs possibles : %s.', $position, implode(', ', self::POSITIONS)));
        }

        return $this->twig->render('@Bip/toaster.html.twig', [
            'id' => ToastStream::TARGET_ID,
            'options' => [
                'position' => $position,
                'maxVisible' => $this->options['max_visible'],
                'durations' => $this->options['durations'],
                'turboConfirm' => $this->options['turbo_confirm'],
            ],
            'payload' => array_map(static fn (Toast $t): array => $t->toArray(), $this->toaster->consume()),
        ]);
    }

    public function renderToastStream(Toast ...$toasts): string
    {
        return ToastStream::render(...$toasts);
    }
}
