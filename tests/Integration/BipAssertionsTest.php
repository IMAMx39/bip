<?php

declare(strict_types=1);

namespace Imamx95\Bip\Tests\Integration;

use Imamx95\Bip\Test\BipAssertionsTrait;
use Imamx95\Bip\Tests\Integration\Fixtures\TestKernel;
use PHPUnit\Framework\AssertionFailedError;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpKernel\KernelInterface;

final class BipAssertionsTest extends WebTestCase
{
    use BipAssertionsTrait;

    /** @param array<string, mixed> $options */
    protected static function createKernel(array $options = []): KernelInterface
    {
        return new TestKernel();
    }

    public function testToastsAreReadAfterARedirect(): void
    {
        $client = static::createClient();
        $client->request('POST', '/save');
        self::assertResponseRedirects('/page');
        self::assertNoToast(); // la redirection n'affiche rien

        $client->followRedirect();

        self::assertToastDisplayed('success', 'Facture validée');
        self::assertToastDisplayed('success', 'Facture validée', 'Envoyée à compta@client.fr');
        self::assertToastDisplayed('warning', 'Stock bas'); // addFlash() converti
        self::assertToastDisplayed(title: 'Stock bas');
        self::assertToastCount(2);
        self::assertToastCount(1, 'success');
        self::assertNoToast('error');
    }

    public function testTurboStreamToastsAreRead(): void
    {
        $client = static::createClient();
        $client->request('POST', '/stream');

        self::assertToastDisplayed('info', 'Ajouté au panier');
        self::assertToastCount(1);
    }

    public function testFailureListsTheDisplayedToasts(): void
    {
        $client = static::createClient();
        $client->request('POST', '/save');
        $client->followRedirect();

        try {
            self::assertToastDisplayed('success', 'Facture refusée');
            self::fail('L\'assertion aurait dû échouer.');
        } catch (AssertionFailedError $e) {
            self::assertStringContainsString('Aucun toast "success" intitulé "Facture refusée" n\'a été affiché.', $e->getMessage());
            self::assertStringContainsString('[success] "Facture validée" (Envoyée à compta@client.fr)', $e->getMessage());
            self::assertStringContainsString('[warning] "Stock bas"', $e->getMessage());
        }
    }

    public function testToastsCanBeReadFromAGivenResponse(): void
    {
        $html = '<template data-bip-payload="[{&quot;type&quot;:&quot;error&quot;,&quot;title&quot;:&quot;&Eacute;chec&quot;}]"></template>';

        self::assertSame([['type' => 'error', 'title' => 'Échec']], self::getDisplayedToasts($html));
    }
}
