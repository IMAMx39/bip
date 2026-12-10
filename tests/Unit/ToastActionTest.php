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
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManager;
use Symfony\Component\Security\Csrf\TokenStorage\SessionTokenStorage;
use Symfony\Component\Translation\TranslatableMessage;

final class ToastActionTest extends TestCase
{
    private RequestStack $requestStack;
    private CsrfTokenManager $csrf;

    protected function setUp(): void
    {
        $request = new Request();
        $request->setSession(new Session(new MockArraySessionStorage()));
        $this->requestStack = new RequestStack();
        $this->requestStack->push($request);
        $this->csrf = new CsrfTokenManager(null, new SessionTokenStorage($this->requestStack));
    }

    public function testGetActionIsAPlainLink(): void
    {
        $toast = Toast::success('Facture validée')->action('Ouvrir', '/factures/118');

        self::assertSame([['label' => 'Ouvrir', 'url' => '/factures/118']], $toast->toArray()['actions']);
    }

    public function testPostActionWithoutTokenIsExported(): void
    {
        $toast = Toast::info('X')->action('Relancer', '/relancer', method: 'post');

        self::assertSame([['label' => 'Relancer', 'url' => '/relancer', 'method' => 'POST']], $toast->toArray()['actions']);
    }

    public function testActionLabelCanBeTranslatable(): void
    {
        $toast = Toast::info('X')->action(new TranslatableMessage('Voir %n%', ['%n%' => '3']), '/x');

        self::assertSame('Voir 3', $toast->toArray()['actions'][0]['label']);
    }

    public function testUnsupportedMethodIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        Toast::info('X')->action('Supprimer', '/x', method: 'DELETE');
    }

    public function testCsrfTokenOnGetIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        Toast::info('X')->action('Voir', '/x', csrfTokenId: 'view');
    }

    public function testStaticStreamRefusesAnActionThatNeedsAToken(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessageMatches('/jeton CSRF/');
        ToastStream::render(Toast::success('Client supprimé')->action('Annuler', '/r', 'POST', 'restore-42'));
    }

    public function testToasterGeneratesAValidCsrfToken(): void
    {
        $toaster = new Toaster($this->requestStack, csrfTokenManager: $this->csrf);
        $toaster->add(Toast::success('Client supprimé')->action('Annuler', '/clients/42/restaurer', 'POST', 'restore-42'));

        $action = $toaster->consume()[0]->toArray()['actions'][0];

        self::assertSame('POST', $action['method']);
        self::assertSame('/clients/42/restaurer', $action['url']);
        self::assertArrayHasKey('token', $action);
        self::assertTrue($this->csrf->isTokenValid(new CsrfToken('restore-42', $action['token'])));
    }

    public function testStreamResponseGeneratesTheToken(): void
    {
        $toaster = new Toaster($this->requestStack, csrfTokenManager: $this->csrf);
        $html = html_entity_decode((string) $toaster->streamResponse(
            Toast::success('Ligne supprimée')->action('Annuler', '/r', 'POST', 'restore-line'),
        )->getContent(), \ENT_QUOTES);

        self::assertMatchesRegularExpression('/"method":"POST","token":"[^"]+"/', $html);
    }

    public function testMissingCsrfProtectionIsExplicit(): void
    {
        $toaster = new Toaster($this->requestStack);

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessageMatches('/security-csrf/');
        $toaster->add(Toast::success('Client supprimé')->action('Annuler', '/r', 'POST', 'restore-42'));
    }

    public function testRoundTripKeepsMethodAndToken(): void
    {
        $data = [
            'type' => 'success',
            'title' => 'Client supprimé',
            'actions' => [
                ['label' => 'Annuler', 'url' => '/r', 'method' => 'POST', 'token' => 'abc'],
                ['label' => 'Voir', 'url' => '/v', 'token' => 'ignoré en GET'],
            ],
        ];

        self::assertSame([
            ['label' => 'Annuler', 'url' => '/r', 'method' => 'POST', 'token' => 'abc'],
            ['label' => 'Voir', 'url' => '/v'],
        ], Toast::fromArray($data)->toArray()['actions']);
    }
}
