<?php

declare(strict_types=1);

namespace Imamx95\Bip\Tests\Unit;

use Imamx95\Bip\Toast\Toast;
use Imamx95\Bip\Toast\ToastType;
use PHPUnit\Framework\TestCase;

final class ToastTest extends TestCase
{
    public function testMinimalToArray(): void
    {
        self::assertSame(['type' => 'success', 'title' => 'Enregistré'], Toast::success('Enregistré')->toArray());
    }

    public function testFullToArray(): void
    {
        $toast = Toast::error('Synchronisation échouée')
            ->description('Le terminal n\'a pas répondu')
            ->id('sync')
            ->duration(10000)
            ->action('Réessayer', '/sync');

        self::assertSame([
            'type' => 'error',
            'title' => 'Synchronisation échouée',
            'description' => 'Le terminal n\'a pas répondu',
            'id' => 'sync',
            'duration' => 10000,
            'actions' => [['label' => 'Réessayer', 'url' => '/sync']],
        ], $toast->toArray());
    }

    public function testIsImmutable(): void
    {
        $original = Toast::info('A');
        $changed = $original->description('B');

        self::assertNotSame($original, $changed);
        self::assertArrayNotHasKey('description', $original->toArray());
    }

    public function testPersistentExportsNullDuration(): void
    {
        $data = Toast::loading('En cours')->persistent()->toArray();

        self::assertArrayHasKey('duration', $data);
        self::assertNull($data['duration']);
    }

    public function testRoundTripThroughArray(): void
    {
        $toast = Toast::warning('Stock bas')->description('4 unités')->id('stock')->action('Voir', '/stock');

        self::assertSame($toast->toArray(), Toast::fromArray($toast->toArray())->toArray());
    }

    public function testEmptyTitleIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        Toast::success('   ');
    }

    public function testNegativeDurationIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        Toast::success('X')->duration(0);
    }

    public function testFlashTypesAreMapped(): void
    {
        self::assertSame(ToastType::Error, ToastType::fromFlashType('danger'));
        self::assertSame(ToastType::Info, ToastType::fromFlashType('notice'));
        self::assertSame(ToastType::Success, ToastType::fromFlashType('SUCCESS'));
    }

    public function testProgress(): void
    {
        $toast = Toast::loading('Import des articles…')->id('import')->progress(40);

        self::assertSame(40, $toast->getProgress());
        self::assertSame(['type' => 'loading', 'title' => 'Import des articles…', 'id' => 'import', 'progress' => 40], $toast->toArray());
        self::assertSame(12.5, Toast::fromArray(['type' => 'loading', 'title' => 'Import', 'progress' => 12.5])->getProgress());
        self::assertSame(100, Toast::fromArray(['type' => 'loading', 'title' => 'Import', 'progress' => '140'])->getProgress());
        self::assertNull(Toast::fromArray(['type' => 'loading', 'title' => 'Import', 'progress' => 'beaucoup'])->getProgress());
        self::assertArrayNotHasKey('progress', $toast->progress(null)->toArray());
    }

    public function testProgressOutOfRangeIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        Toast::loading('Import')->progress(101);
    }

    public function testSoundAndVibration(): void
    {
        self::assertSame(['type' => 'error', 'title' => 'Code inconnu', 'sound' => true, 'vibrate' => true], Toast::error('Code inconnu')->sound()->vibrate()->toArray());
        self::assertSame(['type' => 'info', 'title' => 'Rappel', 'sound' => false, 'vibrate' => false], Toast::info('Rappel')->silent()->toArray());
        self::assertSame(['type' => 'info', 'title' => 'Rappel'], Toast::info('Rappel')->silent()->sound(null)->vibrate(null)->toArray());

        $restored = Toast::fromArray(['type' => 'error', 'title' => 'Code inconnu', 'sound' => false, 'vibrate' => 'oui']);
        self::assertSame(['type' => 'error', 'title' => 'Code inconnu', 'sound' => false], $restored->toArray());
    }
}
