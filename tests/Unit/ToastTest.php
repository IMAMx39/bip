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
}
