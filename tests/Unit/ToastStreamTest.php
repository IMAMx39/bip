<?php

declare(strict_types=1);

namespace Imamx95\Bip\Tests\Unit;

use Imamx95\Bip\Toast\Toast;
use Imamx95\Bip\Turbo\ToastStream;
use PHPUnit\Framework\TestCase;

final class ToastStreamTest extends TestCase
{
    public function testRendersAnAppendStreamWithEscapedPayload(): void
    {
        $html = ToastStream::render(Toast::success('Prix "spécial" <b>'));

        self::assertStringContainsString('<turbo-stream action="append" target="bip-toaster">', $html);
        self::assertStringContainsString('data-bip-payload="[{&quot;type&quot;:&quot;success&quot;', $html);
        self::assertStringNotContainsString('<b>', $html);

        preg_match('/data-bip-payload="([^"]*)"/', $html, $m);
        $decoded = json_decode(html_entity_decode($m[1], \ENT_QUOTES), true);
        self::assertSame('Prix "spécial" <b>', $decoded[0]['title']);
    }

    public function testEmptyStreamRendersNothing(): void
    {
        self::assertSame('', ToastStream::render());
    }

    public function testResponseHasTurboStreamContentType(): void
    {
        $response = ToastStream::response(Toast::info('X'));

        self::assertSame(ToastStream::MIME_TYPE, $response->headers->get('Content-Type'));
    }
}
