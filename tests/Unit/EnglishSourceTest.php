<?php

declare(strict_types=1);

namespace Imamx95\Bip\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The shipped code (messages and comments) is in English. French easily comes back by accident:
 * its accented letters and quotation marks are enough to notice it.
 * The translated labels (translations/) are not concerned.
 */
final class EnglishSourceTest extends TestCase
{
    private const ROOT = __DIR__.'/../../';

    #[DataProvider('shippedFiles')]
    public function testShippedFileHasNoFrenchText(string $file): void
    {
        $content = (string) file_get_contents(self::ROOT.$file);

        self::assertSame([], preg_grep('/[àâçéèêëîïôœùûü«»]/iu', explode("\n", $content)));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function shippedFiles(): iterable
    {
        yield 'composer.json' => ['composer.json'];
        yield 'assets/package.json' => ['assets/package.json'];

        foreach (['src', 'assets/src', 'templates'] as $directory) {
            $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(self::ROOT.$directory, \FilesystemIterator::SKIP_DOTS));
            foreach ($files as $file) {
                $path = $directory.'/'.strtr($files->getSubPathname(), '\\', '/');
                yield $path => [$path];
            }
        }
    }
}
