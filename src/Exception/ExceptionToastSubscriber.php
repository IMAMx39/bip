<?php

declare(strict_types=1);

namespace Imamx95\Bip\Exception;

use Imamx95\Bip\Toast\Toast;
use Imamx95\Bip\Toast\Toaster;
use Imamx95\Bip\Toast\ToastType;
use Imamx95\Bip\Turbo\ToastStream;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Affiche en toast les exceptions métier (ToastableException ou bip.exceptions) au lieu de la page d'erreur :
 *
 * - formulaire Turbo (la requête accepte Turbo Stream) : réponse Turbo Stream en 422, la page reste en place ;
 * - sinon : toast en session et redirection 303 vers la page précédente (en-tête Referer du même site).
 *
 * Les requêtes JSON et Live Components, les sous-requêtes, et les requêtes sans page précédente
 * gardent le comportement habituel de Symfony.
 *
 * @internal
 */
final class ExceptionToastSubscriber implements EventSubscriberInterface
{
    public const FALLBACK_TITLE = 'bip.error.action_failed';

    private const LIVE_COMPONENT_MIME_TYPE = 'application/vnd.live-component+html';

    /** Profondeur maximale de la chaîne getPrevious() parcourue */
    private const MAX_DEPTH = 16;

    /**
     * @param array<string, array{type: string, title: string|null, translation_domain: string|null}> $exceptions classe => toast, dans l'ordre de la configuration
     */
    public function __construct(
        private readonly Toaster $toaster,
        private readonly array $exceptions = [],
        private readonly ?TranslatorInterface $translator = null,
        private readonly ?LoggerInterface $logger = null,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            // Avant ErrorListener::logKernelException (priorité 0) : une exception attendue n'est pas
            // journalisée en erreur. setResponse() arrête la propagation de l'événement.
            KernelEvents::EXCEPTION => ['onKernelException', 16],
        ];
    }

    public function onKernelException(ExceptionEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        $acceptable = $request->getAcceptableContentTypes();
        if (\in_array(self::LIVE_COMPONENT_MIME_TYPE, $acceptable, true)) {
            return;
        }

        $stream = \in_array(ToastStream::MIME_TYPE, $acceptable, true);
        if (!$stream && 'html' !== $request->getPreferredFormat()) {
            return;
        }

        $resolved = $this->resolve($event->getThrowable());
        if (null === $resolved) {
            return;
        }
        [$exception, $toast] = $resolved;

        if ($stream) {
            $response = $this->toaster->streamResponse($toast);
            $response->setStatusCode(Response::HTTP_UNPROCESSABLE_ENTITY);
        } else {
            $back = $this->backUrl($request);
            if (null === $back || !$request->hasSession()) {
                return;
            }

            $this->toaster->add($toast);
            $response = new RedirectResponse($back, Response::HTTP_SEE_OTHER);
        }

        $this->logger?->info('Business exception shown as a toast: {class} "{message}".', [
            'class' => get_debug_type($exception),
            'message' => $exception->getMessage(),
            'exception' => $exception,
        ]);

        $event->allowCustomResponseCode();
        $event->setResponse($response);
    }

    /**
     * Première exception de la chaîne (elle-même puis getPrevious()) qui doit devenir un toast :
     * une exception enveloppée, par exemple par le HandlerFailedException d'un bus Messenger synchrone, est trouvée.
     *
     * @return array{\Throwable, Toast}|null
     */
    public function resolve(\Throwable $throwable): ?array
    {
        for ($e = $throwable, $depth = 0; null !== $e && $depth < self::MAX_DEPTH; $e = $e->getPrevious(), ++$depth) {
            if ($e instanceof ToastableException) {
                return [$e, $e->toToast()];
            }

            foreach ($this->exceptions as $class => $config) {
                if ($e instanceof $class) {
                    return [$e, $this->createToast($e, $config)];
                }
            }
        }

        return null;
    }

    /**
     * @param array{type: string, title: string|null, translation_domain: string|null} $config
     */
    private function createToast(\Throwable $exception, array $config): Toast
    {
        $type = ToastType::from($config['type']);
        $title = $config['title'] ?? $exception->getMessage();

        if ('' === trim($title)) {
            return Toast::create($type, null !== $this->translator
                ? new TranslatableTitle(self::FALLBACK_TITLE, 'bip')
                : 'This action could not be completed.');
        }

        if (null !== $config['translation_domain']) {
            return Toast::create($type, new TranslatableTitle($title, $config['translation_domain']));
        }

        return Toast::create($type, $title);
    }

    /**
     * Page précédente, si elle est sur le même site et n'est pas la page qui vient d'échouer.
     */
    private function backUrl(Request $request): ?string
    {
        $referer = $request->headers->get('Referer');
        if (null === $referer || '' === $referer) {
            return null;
        }

        $origin = $request->getSchemeAndHttpHost();
        if ($referer !== $origin && !str_starts_with($referer, $origin.'/') && !str_starts_with($referer, $origin.'?')) {
            return null;
        }

        // Une page (GET) qui échoue à chaque affichage redirigerait vers elle-même sans fin
        if ($request->isMethodSafe() && $referer === $origin.$request->getRequestUri()) {
            return null;
        }

        return $referer;
    }
}
