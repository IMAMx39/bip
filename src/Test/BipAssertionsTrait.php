<?php

declare(strict_types=1);

namespace Imamx95\Bip\Test;

use PHPUnit\Framework\Assert;
use Symfony\Component\HttpFoundation\Response;

/**
 * PHPUnit assertions on the toasts displayed by the last response of a functional test.
 *
 *     final class InvoiceControllerTest extends WebTestCase
 *     {
 *         use BipAssertionsTrait;
 *
 *         public function testValidate(): void
 *         {
 *             $client = static::createClient();
 *             $client->request('POST', '/invoices/118/validate');
 *             $client->followRedirect();
 *
 *             self::assertToastDisplayed('success', 'Invoice validated');
 *         }
 *     }
 *
 * Toasts are read from the rendered page ({{ bip_toaster() }}) and from Turbo Stream responses.
 * They are displayed at render time: after a redirect, the assertion is therefore about the next page.
 *
 * @phpstan-require-extends \Symfony\Bundle\FrameworkBundle\Test\WebTestCase
 */
trait BipAssertionsTrait
{
    /**
     * @param string|null $type        success, error, warning, info, loading; null = any type
     * @param string|null $title       exact title; null = any title
     * @param string|null $description exact description; null = any description
     */
    public static function assertToastDisplayed(?string $type = null, ?string $title = null, ?string $description = null, string $message = ''): void
    {
        $toasts = self::getDisplayedToasts();
        $matching = self::filterToasts($toasts, $type, $title, $description);

        Assert::assertNotEmpty($matching, self::bipFailure(
            $message,
            \sprintf('No %s was displayed.', self::describeToast($type, $title, $description)),
            $toasts,
        ));
    }

    /**
     * @param string|null $type null = any type
     */
    public static function assertNoToast(?string $type = null, string $message = ''): void
    {
        $toasts = self::getDisplayedToasts();

        Assert::assertEmpty(self::filterToasts($toasts, $type), self::bipFailure(
            $message,
            null === $type ? 'No toast was expected.' : \sprintf('No "%s" toast was expected.', $type),
            $toasts,
        ));
    }

    /**
     * @param string|null $type null = any type
     */
    public static function assertToastCount(int $expected, ?string $type = null, string $message = ''): void
    {
        $toasts = self::getDisplayedToasts();

        Assert::assertCount($expected, self::filterToasts($toasts, $type), self::bipFailure(
            $message,
            \sprintf('%d%s toast(s) expected.', $expected, null === $type ? '' : \sprintf(' "%s"', $type)),
            $toasts,
        ));
    }

    /**
     * Toasts displayed by the given response, or by the last response of the test client.
     *
     * @return list<array<string, mixed>> toast data: type, title, description, id, actions…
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
            throw new \LogicException('No test client: call static::createClient() and make a request before using the Bip assertions.');
        }

        $response = $client->getResponse();
        if (!$response instanceof Response) {
            throw new \LogicException('The test client has no response yet: make a request before using the Bip assertions.');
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
        $parts = [null === $type ? 'toast' : \sprintf('"%s" toast', $type)];
        if (null !== $title) {
            $parts[] = \sprintf('titled "%s"', $title);
        }
        if (null !== $description) {
            $parts[] = \sprintf('with description "%s"', $description);
        }

        return implode(' ', $parts);
    }

    /**
     * @param list<array<string, mixed>> $toasts
     */
    private static function bipFailure(string $message, string $reason, array $toasts): string
    {
        $shown = [] === $toasts
            ? 'No toast displayed.'
            : "Displayed toasts:\n".implode("\n", array_map(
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
