<?php

declare(strict_types=1);

namespace Imamx95\Bip\Tests\Unit;

use Imamx95\Bip\LiveComponent\LiveToastTrait;
use Imamx95\Bip\Toast\Toast;
use Imamx95\Bip\Toast\Toaster;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Translation\TranslatableMessage;
use Symfony\UX\LiveComponent\LiveResponder;

final class LiveToastTraitTest extends TestCase
{
    public function testToastIsSentAsABrowserEvent(): void
    {
        $responder = new LiveResponder();
        $component = new class {
            use LiveToastTrait;

            public function save(): void
            {
                $this->toast(Toast::success(new TranslatableMessage('Devis %n% enregistré', ['%n%' => 'D-12']))->id('quote'));
            }
        };
        $toaster = new Toaster(new RequestStack(), collect: true);
        $component->setBipLiveToast($responder, $toaster);

        $component->save();
        self::assertSame(['live_component'], array_column($toaster->getJournal()['sent'], 'channel'));

        self::assertSame(
            [['event' => 'bip:toast', 'payload' => ['type' => 'success', 'title' => 'Devis D-12 enregistré', 'id' => 'quote']]],
            $responder->getBrowserEventsToDispatch(),
        );
    }

    public function testMissingInitialisationIsExplicit(): void
    {
        $component = new class {
            use LiveToastTrait;

            public function save(): void
            {
                $this->toast(Toast::success('X'));
            }
        };

        $this->expectException(\LogicException::class);
        $component->save();
    }
}
