<?php

declare(strict_types=1);

namespace Imamx95\Bip\Tests\Unit;

use Imamx95\Bip\Toast\Toast;
use Imamx95\Bip\Toast\Toaster;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;

final class ToasterTest extends TestCase
{
    private Session $session;
    private RequestStack $requestStack;

    protected function setUp(): void
    {
        $this->session = new Session(new MockArraySessionStorage());
        $request = new Request();
        $request->setSession($this->session);
        $this->requestStack = new RequestStack();
        $this->requestStack->push($request);
    }

    public function testToastsAreQueuedThenConsumedOnce(): void
    {
        $toaster = new Toaster($this->requestStack);
        $toaster->add(Toast::success('Commande enregistrée')->id('order'));
        $toaster->error('Échec', 'Détail');

        $toasts = $toaster->consume();

        self::assertCount(2, $toasts);
        self::assertSame(['type' => 'success', 'title' => 'Commande enregistrée', 'id' => 'order'], $toasts[0]->toArray());
        self::assertSame(['type' => 'error', 'title' => 'Échec', 'description' => 'Détail'], $toasts[1]->toArray());
        self::assertSame([], $toaster->consume());
    }

    public function testClassicFlashesAreConverted(): void
    {
        $this->session->getFlashBag()->add('danger', 'Accès refusé');
        $this->session->getFlashBag()->add('notice', 'Pour info');

        $toasts = (new Toaster($this->requestStack))->consume();

        self::assertSame('error', $toasts[0]->getType()->value);
        self::assertSame('Accès refusé', $toasts[0]->getTitle());
        self::assertSame('info', $toasts[1]->getType()->value);
    }

    public function testClassicFlashesAreLeftAloneWhenDisabled(): void
    {
        $this->session->getFlashBag()->add('success', 'Affiché par le thème');

        $toasts = (new Toaster($this->requestStack, convertFlashes: false))->consume();

        self::assertSame([], $toasts);
        self::assertSame(['Affiché par le thème'], $this->session->getFlashBag()->peek('success'));
    }

    public function testNoRequestMeansNothingToConsume(): void
    {
        $toaster = new Toaster(new RequestStack());
        $toaster->success('Ignoré');

        self::assertSame([], $toaster->consume());
    }

    public function testJournalIsKeptForTheProfilerOnlyWhenCollecting(): void
    {
        $toaster = new Toaster($this->requestStack);
        $toaster->add(Toast::success('A'));
        $toaster->stream(Toast::info('B'));
        $toaster->consume();
        self::assertSame(['sent' => [], 'displayed' => [], 'queued' => []], $toaster->getJournal());

        $toaster = new Toaster($this->requestStack, collect: true);
        $toaster->add(Toast::success('A'));
        $toaster->stream(Toast::info('B'));
        $toaster->record(['type' => 'info', 'title' => 'C'], 'mercure');

        self::assertSame(['A'], array_column($toaster->peek(), 'title'));
        self::assertSame(['A'], array_column($toaster->peek(), 'title')); // peek() ne consomme pas
        self::assertSame(['A'], array_column($toaster->getJournal()['queued'], 'title'));

        $toaster->consume();
        $journal = $toaster->getJournal();
        self::assertSame(['session', 'turbo_stream', 'mercure'], array_column($journal['sent'], 'channel'));
        self::assertSame(['A'], array_column($journal['displayed'], 'title'));
        self::assertSame([], $toaster->peek());
        self::assertSame([], $toaster->getJournal()['queued']);

        $toaster->reset();
        self::assertSame(['sent' => [], 'displayed' => [], 'queued' => []], $toaster->getJournal());
    }
}
