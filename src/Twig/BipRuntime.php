<?php

declare(strict_types=1);

namespace Imamx95\Bip\Twig;

use Imamx95\Bip\Toast\Toast;
use Imamx95\Bip\Toast\Toaster;
use Imamx95\Bip\Turbo\ToastStream;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Environment;
use Twig\Extension\RuntimeExtensionInterface;

final class BipRuntime implements RuntimeExtensionInterface
{
    public const POSITIONS = ['top-left', 'top-center', 'top-right', 'bottom-left', 'bottom-center', 'bottom-right'];

    public const TRANSLATION_DOMAIN = 'bip';

    /**
     * Libellés de l'interface : nom => [clé de traduction, texte par défaut sans traduction].
     */
    public const LABELS = [
        'close' => ['bip.close', 'Close'],
        'dismiss' => ['bip.dismiss', 'Dismiss'],
        'confirm' => ['bip.confirm', 'Confirm'],
        'cancel' => ['bip.cancel', 'Cancel'],
        'confirmTitle' => ['bip.confirm_title', 'Confirm?'],
        'notifications' => ['bip.notifications', 'Notifications'],
    ];

    /**
     * @param array{position: string, max_visible: int, durations: array<string, int|null>, turbo_confirm: bool} $options
     */
    public function __construct(
        private readonly Environment $twig,
        private readonly Toaster $toaster,
        private readonly array $options,
        private readonly ?TranslatorInterface $translator = null,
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
                'labels' => $this->labels(),
            ],
            'payload' => array_map(static fn (Toast $t): array => $t->toArray(), $this->toaster->consume()),
        ]);
    }

    public function renderToastStream(Toast ...$toasts): string
    {
        return $this->toaster->stream(...$toasts);
    }

    /**
     * Libellé traduit de l'interface (bouton Fermer, Annuler…), dans la langue de la requête.
     */
    public function label(string $name): string
    {
        if (!isset(self::LABELS[$name])) {
            throw new \InvalidArgumentException(\sprintf('Libellé "%s" inconnu. Valeurs possibles : %s.', $name, implode(', ', array_keys(self::LABELS))));
        }

        [$key, $default] = self::LABELS[$name];
        if (null === $this->translator) {
            return $default;
        }

        $label = $this->translator->trans($key, [], self::TRANSLATION_DOMAIN);

        // Langue sans catalogue Bip et sans langue de repli : le traducteur renvoie la clé
        return $label === $key ? $default : $label;
    }

    /**
     * @return array<string, string>
     */
    public function labels(): array
    {
        $labels = [];
        foreach (array_keys(self::LABELS) as $name) {
            $labels[$name] = $this->label($name);
        }

        return $labels;
    }
}
