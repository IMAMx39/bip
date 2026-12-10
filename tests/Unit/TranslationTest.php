<?php

declare(strict_types=1);

namespace Imamx95\Bip\Tests\Unit;

use Imamx95\Bip\Toast\Toast;
use Imamx95\Bip\Toast\Toaster;
use Imamx95\Bip\Turbo\ToastStream;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\Translation\Loader\ArrayLoader;
use Symfony\Component\Translation\TranslatableMessage;
use Symfony\Component\Translation\Translator;

final class TranslationTest extends TestCase
{
    private Session $session;
    private RequestStack $requestStack;
    private Translator $translator;

    protected function setUp(): void
    {
        $this->session = new Session(new MockArraySessionStorage());
        $request = new Request();
        $request->setSession($this->session);
        $this->requestStack = new RequestStack();
        $this->requestStack->push($request);

        $this->translator = new Translator('fr');
        $this->translator->addLoader('array', new ArrayLoader());
        $this->translator->addResource('array', [
            'invoice.validated' => 'Facture %number% validée',
            'invoice.sent_to' => 'Envoyée à %email%',
        ], 'fr');
        $this->translator->addResource('array', ['order.saved' => 'Commande enregistrée'], 'fr', 'flashes');
    }

    public function testTranslatableTitleAndDescriptionAreTranslated(): void
    {
        $toast = Toast::success(new TranslatableMessage('invoice.validated', ['%number%' => 'FA-118']))
            ->description(new TranslatableMessage('invoice.sent_to', ['%email%' => 'compta@client.fr']));

        self::assertSame(
            ['type' => 'success', 'title' => 'Facture FA-118 validée', 'description' => 'Envoyée à compta@client.fr'],
            $toast->toArray($this->translator),
        );
    }

    public function testWithoutTranslatorOnlyParametersAreReplaced(): void
    {
        $toast = Toast::info(new TranslatableMessage('Bonjour %name%', ['%name%' => 'Imam']));

        self::assertSame(['type' => 'info', 'title' => 'Bonjour Imam'], $toast->toArray());
        self::assertInstanceOf(TranslatableMessage::class, $toast->getTitle());
    }

    public function testToasterTranslatesWhenAdding(): void
    {
        $toaster = new Toaster($this->requestStack, translator: $this->translator);
        $toaster->add(Toast::success(new TranslatableMessage('invoice.validated', ['%number%' => 'FA-118'])));
        $toaster->info(new TranslatableMessage('invoice.sent_to', ['%email%' => 'a@b.fr']));

        $toasts = $toaster->consume();

        self::assertSame('Facture FA-118 validée', $toasts[0]->getTitle());
        self::assertSame('Envoyée à a@b.fr', $toasts[1]->getTitle());
    }

    public function testFlashesAreTranslatedOnlyWithADomain(): void
    {
        $this->session->getFlashBag()->add('success', 'order.saved');
        $toasts = (new Toaster($this->requestStack, translator: $this->translator, flashTranslationDomain: 'flashes'))->consume();
        self::assertSame('Commande enregistrée', $toasts[0]->getTitle());

        $this->session->getFlashBag()->add('success', 'order.saved');
        $toasts = (new Toaster($this->requestStack, translator: $this->translator))->consume();
        self::assertSame('order.saved', $toasts[0]->getTitle());
    }

    public function testStreamResponseIsTranslated(): void
    {
        $toaster = new Toaster($this->requestStack, translator: $this->translator);
        $response = $toaster->streamResponse(Toast::success(new TranslatableMessage('invoice.validated', ['%number%' => '7'])));

        self::assertSame(ToastStream::MIME_TYPE, $response->headers->get('Content-Type'));
        self::assertStringContainsString('Facture 7 validée', html_entity_decode((string) $response->getContent(), \ENT_QUOTES));
    }
}
