<?php

declare(strict_types=1);

namespace Imamx95\Bip\Turbo;

use Imamx95\Bip\Toast\Toast;
use Symfony\Component\HttpFoundation\Response;

/**
 * Shows toasts from a Turbo Stream response, without reloading the page.
 *
 *     return ToastStream::response(Toast::success('Saved'));
 *
 * Or, in an existing *.stream.html.twig template: {{ bip_toast_stream(toast) }}
 *
 * The static methods do not translate translatable messages (only their parameters
 * are replaced): for that, use $this->toastStream() (ToastTrait) or Toaster::streamResponse().
 */
final class ToastStream
{
    public const MIME_TYPE = 'text/vnd.turbo-stream.html';
    public const TARGET_ID = 'bip-toaster';

    public static function render(Toast ...$toasts): string
    {
        return self::renderPayloads(array_map(static fn (Toast $t): array => $t->toArray(), $toasts));
    }

    public static function response(Toast ...$toasts): Response
    {
        return self::createResponse(self::render(...$toasts));
    }

    /**
     * @param array<array<string, mixed>> $payloads already normalized toasts (Toast::toArray())
     */
    public static function renderPayloads(array $payloads): string
    {
        if ([] === $payloads) {
            return '';
        }

        $json = json_encode(
            array_values($payloads),
            \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES,
        );

        return \sprintf(
            '<turbo-stream action="append" target="%s"><template><template data-bip-payload="%s"></template></template></turbo-stream>',
            self::TARGET_ID,
            htmlspecialchars($json, \ENT_QUOTES | \ENT_SUBSTITUTE, 'UTF-8'),
        );
    }

    /**
     * @internal
     */
    public static function createResponse(string $stream): Response
    {
        return new Response($stream, Response::HTTP_OK, ['Content-Type' => self::MIME_TYPE]);
    }
}
