<?php

declare(strict_types=1);

namespace Imamx95\Bip\Turbo;

use Imamx95\Bip\Toast\Toast;
use Symfony\Component\HttpFoundation\Response;

/**
 * Affiche des toasts depuis une réponse Turbo Stream, sans rechargement de page.
 *
 *     return ToastStream::response(Toast::success('Enregistré'));
 *
 * Ou, dans un template *.stream.html.twig existant : {{ bip_toast_stream(toast) }}
 */
final class ToastStream
{
    public const MIME_TYPE = 'text/vnd.turbo-stream.html';
    public const TARGET_ID = 'bip-toaster';

    public static function render(Toast ...$toasts): string
    {
        if ([] === $toasts) {
            return '';
        }

        $json = json_encode(
            array_map(static fn (Toast $t): array => $t->toArray(), $toasts),
            \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES,
        );

        return \sprintf(
            '<turbo-stream action="append" target="%s"><template><template data-bip-payload="%s"></template></template></turbo-stream>',
            self::TARGET_ID,
            htmlspecialchars($json, \ENT_QUOTES | \ENT_SUBSTITUTE, 'UTF-8'),
        );
    }

    public static function response(Toast ...$toasts): Response
    {
        return new Response(self::render(...$toasts), Response::HTTP_OK, ['Content-Type' => self::MIME_TYPE]);
    }
}
