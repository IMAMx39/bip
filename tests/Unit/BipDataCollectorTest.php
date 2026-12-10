<?php

declare(strict_types=1);

namespace Imamx95\Bip\Tests\Unit;

use Imamx95\Bip\DataCollector\BipDataCollector;
use Imamx95\Bip\Toast\Toast;
use Imamx95\Bip\Toast\Toaster;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;

final class BipDataCollectorTest extends TestCase
{
    public function testPendingToastsAreKnownEvenOnceTheSessionIsSaved(): void
    {
        $session = new Session(new MockArraySessionStorage());
        $request = new Request();
        $request->setSession($session);
        $requestStack = new RequestStack();
        $requestStack->push($request);

        $toaster = new Toaster($requestStack, collect: true);
        $toaster->add(Toast::error('Synchronisation échouée'));
        $toaster->stream(Toast::info('Ajouté au panier'));
        $session->save(); // comme Symfony avant la collecte, selon la version

        $collector = new BipDataCollector($toaster, ['stack' => 'expanded']);
        $collector->collect($request, new Response());

        self::assertSame(['Synchronisation échouée'], array_column($collector->getPending(), 'title'));
        self::assertSame(['session', 'turbo_stream'], array_column($collector->getSent(), 'channel'));
        self::assertSame(2, $collector->getCount()); // en attente + Turbo Stream
        self::assertTrue($collector->hasErrors());
        self::assertSame(['stack' => 'expanded'], $collector->getConfig());
        self::assertFalse($session->isStarted()); // le Profiler ne redémarre pas la session
    }
}
