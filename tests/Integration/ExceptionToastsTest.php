<?php

declare(strict_types=1);

namespace Imamx95\Bip\Tests\Integration;

use Imamx95\Bip\Test\BipAssertionsTrait;
use Imamx95\Bip\Tests\Integration\Fixtures\Exception\OutOfStock;
use Imamx95\Bip\Tests\Integration\Fixtures\TestKernel;
use Imamx95\Bip\Turbo\ToastStream;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpKernel\KernelInterface;

final class ExceptionToastsTest extends WebTestCase
{
    use BipAssertionsTrait;

    /** @param array<string, mixed> $options */
    protected static function createKernel(array $options = []): KernelInterface
    {
        return new TestKernel(['exceptions' => [OutOfStock::class => 'warning']]);
    }

    public function testListedExceptionGoesBackToThePreviousPageWithAToast(): void
    {
        $client = static::createClient();
        $client->request('POST', '/fail/stock', server: ['HTTP_REFERER' => 'http://localhost/page']);

        self::assertResponseStatusCodeSame(303);
        self::assertResponseRedirects('http://localhost/page');

        $client->followRedirect();
        self::assertToastDisplayed('warning', 'Plus que 2 articles en stock.');
    }

    public function testToastableExceptionWithATurboForm(): void
    {
        $client = static::createClient();
        $client->request('POST', '/fail/locked', server: [
            'HTTP_ACCEPT' => 'text/vnd.turbo-stream.html, text/html, application/xhtml+xml',
            'HTTP_REFERER' => 'http://localhost/page',
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertStringStartsWith(ToastStream::MIME_TYPE, (string) self::getClient()?->getResponse()->headers->get('Content-Type'));
        self::assertToastDisplayed('error', 'Commande verrouillée');
    }

    public function testOtherExceptionsKeepTheErrorPage(): void
    {
        $client = static::createClient();
        $client->request('POST', '/fail/other', server: ['HTTP_REFERER' => 'http://localhost/page']);

        self::assertResponseStatusCodeSame(500);
    }
}
