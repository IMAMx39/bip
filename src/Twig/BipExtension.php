<?php

declare(strict_types=1);

namespace Imamx95\Bip\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

final class BipExtension extends AbstractExtension
{
    public function getFunctions(): array
    {
        return [
            new TwigFunction('bip_toaster', [BipRuntime::class, 'renderToaster'], ['is_safe' => ['html']]),
            new TwigFunction('bip_toast_stream', [BipRuntime::class, 'renderToastStream'], ['is_safe' => ['html']]),
            new TwigFunction('bip_label', [BipRuntime::class, 'label']),
        ];
    }
}
