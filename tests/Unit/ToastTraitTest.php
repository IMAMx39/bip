<?php

declare(strict_types=1);

namespace Imamx95\Bip\Tests\Unit;

use Imamx95\Bip\Controller\ToastTrait;
use Imamx95\Bip\Toast\Toast;
use Imamx95\Bip\Toast\Toaster;
use PHPUnit\Framework\TestCase;
use Imamx95\Bip\Turbo\ToastStream;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;

final class ToastTraitTest extends TestCase
{
    public function testToastIsForwardedToTheToaster(): void
    {
        $request = new Request();
        $request->setSession(new Session(new MockArraySessionStorage()));
        $stack = new RequestStack();
        $stack->push($request);
        $toaster = new Toaster($stack);

        $controller = new class {
            use ToastTrait;

            public function save(): void
            {
                $this->toast(Toast::success('Enregistré'));
            }
        };
        $controller->setBipToaster($toaster);
        $controller->save();

        self::assertSame('Enregistré', $toaster->consume()[0]->getTitle());
    }

    public function testMissingToasterIsExplicit(): void
    {
        $controller = new class {
            use ToastTrait;

            public function save(): void
            {
                $this->toast(Toast::success('Enregistré'));
            }
        };

        $this->expectException(\LogicException::class);
        $controller->save();
    }

    public function testToastStreamReturnsATurboStreamResponse(): void
    {
        $controller = new class {
            use ToastTrait;

            public function add(): Response
            {
                return $this->toastStream(Toast::success('Ajouté au panier'));
            }
        };
        $controller->setBipToaster(new Toaster(new RequestStack()));

        $response = $controller->add();

        self::assertSame(ToastStream::MIME_TYPE, $response->headers->get('Content-Type'));
        self::assertStringContainsString('Ajouté au panier', (string) $response->getContent());
    }
}
