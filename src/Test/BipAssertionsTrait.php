<?php

declare(strict_types=1);

namespace Imamx95\Bip\Test;

use PHPUnit\Framework\Assert;
use Symfony\Component\HttpFoundation\Response;

/**
 * Assertions PHPUnit sur les toasts affichés par la dernière réponse d'un test fonctionnel.
 *
 *     final class InvoiceControllerTest extends WebTestCase
 *     {
 *         use BipAssertionsTrait;
 *
 *         public function testValidate(): void
 *         {
 *             $client = static::createClient();
 *             $client->request('POST', '/factures/118/valider');
 *             $client->followRedirect();
 *
 *             self::assertToastDisplayed('success', 'Facture validée');
 *         }
 *     }
 *
 * Les toasts sont lus dans la page rendue ({{ bip_toaster() }}) et dans les réponses Turbo Stream.
 * Ils sont affichés au rendu : après une redirection, l'assertion porte donc sur la page suivante.
 *
 * @phpstan-require-extends \Symfony\Bundle\FrameworkBundle\Test\WebTestCase
 */
trait BipAssertionsTrait
{
    /**
     * @param string|null $type        success, error, warning, info, loading ; null = tous les types
     * @param string|null $title       titre exact ; null = n'importe lequel
     * @param string|null $description description exacte ; null = n'importe laquelle
     */
    public static function assertToastDisplayed(?string $type = null, ?string $title = null, ?string $description = null, string $message = ''): void
    {
        $toasts = self::getDisplayedToasts();
        $matching = self::filterToasts($toasts, $type, $title, $description);

        Assert::assertNotEmpty($matching, self::bipFailure(
            $message,
            '' === self::describeToast($type, $title, $description)
                ? 'Aucun toast n\'a été affiché.'
                : \sprintf('Aucun toast %s n\'a été affiché.', self::describeToast($type, $title, $description)),
            $toasts,
        ));
    }

    /**
     * @param string|null $type null = tous les types
     */
    public static function assertNoToast(?string $type = null, string $message = ''): void
    {
        $toasts = self::getDisplayedToasts();

        Assert::assertEmpty(self::filterToasts($toasts, $type), self::bipFailure(
            $message,
            null === $type ? 'Aucun toast n\'était attendu.' : \sprintf('Aucun toast "%s" n\'était attendu.', $type),
            $toasts,
        ));
    }

    /**
     * @param string|null $type null = tous les types
     */
    public static function assertToastCount(int $expected, ?string $type = null, string $message = ''): void
    {
        $toasts = self::getDisplayedToasts();

        Assert::assertCount($expected, self::filterToasts($toasts, $type), self::bipFailure(
            $message,
            \sprintf('%d toast(s)%s attendu(s).', $expected, null === $type ? '' : \sprintf(' "%s"', $type)),
            $toasts,
        ));
    }

    /**
     * Toasts affichés par la réponse donnée, ou par la dernière réponse du client de test.
     *
     * @return list<array<string, mixed>> données des toasts : type, title, description, id, actions…
     */
    public static function getDisplayedToasts(Response|string|null $response = null): array
    {
        $content = match (true) {
            \is_string($response) => $response,
            $response instanceof Response => (string) $response->getContent(),
            default => (string) self::bipLastResponse()->getContent(),
        };

        preg_match_all('/data-bip-payload="([^"]*)"/', $content, $matches);

        $toasts = [];
        foreach ($matches[1] as $attribute) {
            $data = json_decode(html_entity_decode($attribute, \ENT_QUOTES | \ENT_HTML5, 'UTF-8'), true);
            if (!\is_array($data)) {
                continue;
            }
            foreach (array_is_list($data) ? $data : [$data] as $toast) {
                if (\is_array($toast)) {
                    /** @var array<string, mixed> $toast */
                    $toasts[] = $toast + ['type' => 'info'];
                }
            }
        }

        return $toasts;
    }

    private static function bipLastResponse(): Response
    {
        $client = static::getClient();
        if (null === $client) {
            throw new \LogicException('Aucun client de test : appelez static::createClient() et faites une requête avant d\'utiliser les assertions de Bip.');
        }

        $response = $client->getResponse();
        if (!$response instanceof Response) {
            throw new \LogicException('Le client de test n\'a pas encore de réponse : faites une requête avant d\'utiliser les assertions de Bip.');
        }

        return $response;
    }

    /**
     * @param list<array<string, mixed>> $toasts
     *
     * @return list<array<string, mixed>>
     */
    private static function filterToasts(array $toasts, ?string $type = null, ?string $title = null, ?string $description = null): array
    {
        return array_values(array_filter($toasts, static fn (array $toast): bool => (null === $type || $type === ($toast['type'] ?? null))
            && (null === $title || $title === ($toast['title'] ?? null))
            && (null === $description || $description === ($toast['description'] ?? null))));
    }

    private static function describeToast(?string $type, ?string $title, ?string $description): string
    {
        $parts = [];
        if (null !== $type) {
            $parts[] = \sprintf('"%s"', $type);
        }
        if (null !== $title) {
            $parts[] = \sprintf('intitulé "%s"', $title);
        }
        if (null !== $description) {
            $parts[] = \sprintf('avec la description "%s"', $description);
        }

        return [] === $parts ? '' : implode(' ', $parts);
    }

    /**
     * @param list<array<string, mixed>> $toasts
     */
    private static function bipFailure(string $message, string $reason, array $toasts): string
    {
        $shown = [] === $toasts
            ? 'Aucun toast affiché.'
            : "Toasts affichés :\n".implode("\n", array_map(
                static fn (array $t): string => \sprintf(
                    '  - [%s] "%s"%s',
                    \is_string($t['type'] ?? null) ? $t['type'] : '?',
                    \is_string($t['title'] ?? null) ? $t['title'] : '',
                    \is_string($t['description'] ?? null) ? \sprintf(' (%s)', $t['description']) : '',
                ),
                $toasts,
            ));

        return trim(('' !== $message ? $message."\n" : '').$reason."\n".$shown);
    }
}
