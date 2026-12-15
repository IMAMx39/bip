<?php

declare(strict_types=1);

namespace Imamx95\Bip\Tests\Unit;

use Imamx95\Bip\Exception\ExceptionToastSubscriber;
use Imamx95\Bip\Exception\ToastableException;
use Imamx95\Bip\Toast\Toast;
use Imamx95\Bip\Toast\Toaster;
use Imamx95\Bip\Turbo\ToastStream;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Log\AbstractLogger;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Contracts\Translation\TranslatorInterface;

final class ExceptionToastSubscriberTest extends TestCase
{
    private const CONFIG = [
        StockException::class => ['type' => 'warning', 'title' => null, 'translation_domain' => null],
        \LengthException::class => ['type' => 'info', 'title' => 'order.too_long', 'translation_domain' => 'messages'],
        \LogicException::class => ['type' => 'error', 'title' => null, 'translation_domain' => null],
    ];

    private RequestStack $requestStack;

    /** @var list<array{string, string}> */
    private array $logs = [];

    public function testListedExceptionRedirectsBackWithAToast(): void
    {
        $request = $this->request('POST', '/commandes/7/valider', ['Referer' => 'http://localhost/commandes/7']);
        $event = $this->dispatch($request, new StockException('Plus que 2 articles en stock.'));

        $response = $event->getResponse();
        self::assertInstanceOf(RedirectResponse::class, $response);
        self::assertSame(303, $response->getStatusCode());
        self::assertSame('http://localhost/commandes/7', $response->getTargetUrl());
        self::assertTrue($event->isPropagationStopped());

        self::assertSame([['type' => 'warning', 'title' => 'Plus que 2 articles en stock.']], $this->queued($request));
        self::assertSame([['info', 'Business exception shown as a toast: {class} "{message}".']], $this->logs);
    }

    public function testTurboStreamRequestKeepsThePage(): void
    {
        $request = $this->request('POST', '/commandes/7/valider', [
            'Accept' => 'text/vnd.turbo-stream.html, text/html, application/xhtml+xml',
            'Referer' => 'http://localhost/commandes/7',
        ]);
        $event = $this->dispatch($request, new StockException('Plus que 2 articles en stock.'));

        $response = $event->getResponse();
        self::assertNotNull($response);
        self::assertSame(422, $response->getStatusCode());
        self::assertSame(ToastStream::MIME_TYPE, $response->headers->get('Content-Type'));
        self::assertStringContainsString('Plus que 2 articles en stock.', (string) $response->getContent());
        self::assertTrue($event->isAllowingCustomResponseCode());
        self::assertSame([], $this->queued($request));
    }

    public function testToastableExceptionBuildsItsOwnToast(): void
    {
        $request = $this->request('POST', '/commandes/7/annuler', ['Referer' => 'http://localhost/commandes/7']);
        $this->dispatch($request, new LockedOrderException());

        self::assertSame([['type' => 'error', 'title' => 'Commande verrouillée', 'description' => 'Elle est déjà expédiée.']], $this->queued($request));
    }

    public function testWrappedExceptionIsFound(): void
    {
        // Comme le HandlerFailedException d'un bus Messenger synchrone
        $request = $this->request('POST', '/panier', ['Referer' => 'http://localhost/panier']);
        $this->dispatch($request, new \RuntimeException('Enveloppe', 0, new StockException('Rupture de stock.')));

        self::assertSame([['type' => 'warning', 'title' => 'Rupture de stock.']], $this->queued($request));
    }

    public function testFirstMatchingEntryWins(): void
    {
        // LengthException est aussi une LogicException : l'entrée la plus haute l'emporte
        $request = $this->request('POST', '/panier', ['Referer' => 'http://localhost/panier']);
        $this->dispatch($request, new \LengthException('Trop long'), $this->translator());

        self::assertSame([['type' => 'info', 'title' => '[messages] order.too_long']], $this->queued($request));
    }

    public function testEmptyMessageFallsBackToAGenericTitle(): void
    {
        $request = $this->request('POST', '/panier', ['Referer' => 'http://localhost/panier']);
        $this->dispatch($request, new StockException(''), $this->translator());
        self::assertSame([['type' => 'warning', 'title' => '[bip] bip.error.action_failed']], $this->queued($request));

        $request = $this->request('POST', '/panier', ['Referer' => 'http://localhost/panier']);
        $this->dispatch($request, new StockException(''));
        self::assertSame([['type' => 'warning', 'title' => 'This action could not be completed.']], $this->queued($request));
    }

    public function testUnlistedExceptionIsLeftToSymfony(): void
    {
        $request = $this->request('POST', '/panier', ['Referer' => 'http://localhost/panier']);
        $event = $this->dispatch($request, new \RuntimeException('Base de données indisponible'));

        self::assertNull($event->getResponse());
        self::assertSame([], $this->logs);
    }

    /**
     * @return iterable<string, array{string, string, array<string, string>}>
     */
    public static function provideRequestsLeftToSymfony(): iterable
    {
        yield 'pas de page précédente' => ['POST', '/panier', []];
        yield 'page précédente d\'un autre site' => ['POST', '/panier', ['Referer' => 'https://ailleurs.example/panier']];
        yield 'site qui commence pareil' => ['POST', '/panier', ['Referer' => 'http://localhost.evil.example/']];
        yield 'page qui échoue à chaque affichage' => ['GET', '/panier?page=2', ['Referer' => 'http://localhost/panier?page=2']];
        yield 'requête JSON' => ['POST', '/api/panier', ['Accept' => 'application/json', 'Referer' => 'http://localhost/panier']];
        yield 'Live Component' => ['POST', '/_components/Panier/ajouter', ['Accept' => 'application/vnd.live-component+html', 'Referer' => 'http://localhost/panier']];
    }

    /**
     * @param array<string, string> $headers
     */
    #[DataProvider('provideRequestsLeftToSymfony')]
    public function testRequestIsLeftToSymfony(string $method, string $uri, array $headers): void
    {
        $request = $this->request($method, $uri, $headers);
        $event = $this->dispatch($request, new StockException('Rupture de stock.'));

        self::assertNull($event->getResponse());
        self::assertSame([], $this->queued($request));
    }

    public function testFormPostedToItsOwnPageRedirectsBack(): void
    {
        $request = $this->request('POST', '/panier', ['Referer' => 'http://localhost/panier']);
        $event = $this->dispatch($request, new StockException('Rupture de stock.'));

        self::assertInstanceOf(RedirectResponse::class, $event->getResponse());
    }

    public function testSubRequestIsIgnored(): void
    {
        $request = $this->request('POST', '/panier', ['Referer' => 'http://localhost/panier']);
        $event = $this->dispatch($request, new StockException('Rupture de stock.'), type: HttpKernelInterface::SUB_REQUEST);

        self::assertNull($event->getResponse());
    }

    public function testRunsBeforeTheErrorLogger(): void
    {
        $listener = ExceptionToastSubscriber::getSubscribedEvents()[KernelEvents::EXCEPTION];

        self::assertIsArray($listener);
        self::assertGreaterThan(0, $listener[1]);
    }

    /**
     * @param array<string, string> $headers
     */
    private function request(string $method, string $uri, array $headers): Request
    {
        $server = [];
        foreach ($headers as $name => $value) {
            $server['HTTP_'.strtoupper(str_replace('-', '_', $name))] = $value;
        }

        $request = Request::create('http://localhost'.$uri, $method, server: $server);
        $request->setSession(new Session(new MockArraySessionStorage()));
        $this->requestStack = new RequestStack();
        $this->requestStack->push($request);
        $this->logs = [];

        return $request;
    }

    private function dispatch(Request $request, \Throwable $exception, ?TranslatorInterface $translator = null, int $type = HttpKernelInterface::MAIN_REQUEST): ExceptionEvent
    {
        $logs = &$this->logs;
        $logger = new class($logs) extends AbstractLogger {
            /** @param list<array{string, string}> $logs */
            public function __construct(private array &$logs)
            {
            }

            public function log($level, $message, array $context = []): void
            {
                $this->logs[] = [(string) $level, (string) $message];
            }
        };

        $subscriber = new ExceptionToastSubscriber(new Toaster($this->requestStack, translator: $translator), self::CONFIG, $translator, $logger);
        $event = new ExceptionEvent($this->createStub(HttpKernelInterface::class), $request, $type, $exception);
        $subscriber->onKernelException($event);

        return $event;
    }

    /**
     * @return list<mixed>
     */
    private function queued(Request $request): array
    {
        $session = $request->getSession();
        \assert($session instanceof Session);

        return $session->getFlashBag()->get(Toaster::FLASH_KEY);
    }

    private function translator(): TranslatorInterface
    {
        return new class implements TranslatorInterface {
            public function trans(string $id, array $parameters = [], ?string $domain = null, ?string $locale = null): string
            {
                return \sprintf('[%s] %s', $domain, $id);
            }

            public function getLocale(): string
            {
                return 'fr';
            }
        };
    }
}

final class StockException extends \DomainException
{
}

final class LockedOrderException extends \RuntimeException implements ToastableException
{
    public function toToast(): Toast
    {
        return Toast::error('Commande verrouillée')->description('Elle est déjà expédiée.');
    }
}
