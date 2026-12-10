<?php

declare(strict_types=1);

namespace Imamx95\Bip\Tests\Integration;

use Imamx95\Bip\DataCollector\BipDataCollector;
use Imamx95\Bip\Tests\Integration\Fixtures\TestKernel;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpKernel\KernelInterface;

final class ProfilerTest extends WebTestCase
{
    /** @param array<string, mixed> $options */
    protected static function createKernel(array $options = []): KernelInterface
    {
        return new TestKernel(['stack' => 'collapsed'], profiler: true);
    }

    public function testRedirectLeavesToastsPendingThenPageDisplaysThem(): void
    {
        $client = static::createClient();
        $client->enableProfiler();
        $client->request('POST', '/save');

        $collector = $this->bipCollector($client);
        self::assertSame(['session'], array_column($collector->getSent(), 'channel'));
        self::assertSame('Facture validée', $collector->getSent()[0]['toast']['title']);
        self::assertCount(1, $collector->getPending()); // addFlash() n'est converti qu'à l'affichage
        self::assertSame([], $collector->getDisplayed());
        self::assertSame(1, $collector->getCount());

        $client->enableProfiler();
        $client->followRedirect();

        $collector = $this->bipCollector($client);
        self::assertSame([], $collector->getSent());
        self::assertSame([], $collector->getPending());
        self::assertSame(['Facture validée', 'Stock bas'], array_column($collector->getDisplayed(), 'title'));
        self::assertSame(2, $collector->getCount());
        self::assertSame('collapsed', $collector->getConfig()['stack']);
    }

    public function testTurboStreamToastsAreCollected(): void
    {
        $client = static::createClient();
        $client->enableProfiler();
        $client->request('POST', '/stream');

        $collector = $this->bipCollector($client);
        self::assertSame(['turbo_stream'], array_column($collector->getSent(), 'channel'));
        self::assertSame(1, $collector->getCount());
        self::assertFalse($collector->hasErrors());
    }

    public function testPanelIsRendered(): void
    {
        $client = static::createClient();
        $client->request('POST', '/save');
        $token = $client->getResponse()->headers->get('X-Debug-Token');
        self::assertNotNull($token);

        $client->request('GET', '/_profiler/'.$token.'?panel=bip');

        self::assertResponseIsSuccessful();
        $html = (string) $client->getResponse()->getContent();
        self::assertStringContainsString('<strong>Bip</strong>', $html);
        self::assertStringContainsString('En attente pour la page suivante', $html);
        self::assertStringContainsString('Facture validée', $html);
        self::assertStringContainsString('Envoyée à compta@client.fr', $html);
        self::assertMatchesRegularExpression('#<td class="font-normal">stack</td>\s*<td class="font-normal">collapsed</td>#', $html);
    }

    public function testToolbarShowsTheCount(): void
    {
        $client = static::createClient();
        $client->request('POST', '/save');
        $token = (string) $client->getResponse()->headers->get('X-Debug-Token');

        $client->request('GET', '/_wdt/'.$token);

        self::assertResponseIsSuccessful();
        $html = (string) $client->getResponse()->getContent();
        self::assertStringContainsString('sf-toolbar-block-bip', $html);
        self::assertStringContainsString('En attente (page suivante)', $html);
    }

    private function bipCollector(KernelBrowser $client): BipDataCollector
    {
        $profile = $client->getProfile();
        self::assertNotFalse($profile);
        $collector = $profile->getCollector('bip');
        self::assertInstanceOf(BipDataCollector::class, $collector);

        return $collector;
    }
}
