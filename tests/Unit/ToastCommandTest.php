<?php

declare(strict_types=1);

namespace Imamx95\Bip\Tests\Unit;

use Imamx95\Bip\Command\ToastCommand;
use Imamx95\Bip\Mercure\ToastPublisher;
use Imamx95\Bip\Toast\Toaster;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Mercure\Exception\RuntimeException;
use Symfony\Component\Mercure\HubRegistry;
use Symfony\Component\Mercure\Jwt\StaticTokenProvider;
use Symfony\Component\Mercure\MockHub;
use Symfony\Component\Mercure\Update;

final class ToastCommandTest extends TestCase
{
    /** @var list<Update> */
    private array $published = [];

    private bool $hubDown = false;

    private function tester(bool $mercure = true): CommandTester
    {
        $hub = new MockHub('https://hub.example.com/.well-known/mercure', new StaticTokenProvider('jwt'), function (Update $update): string {
            if ($this->hubDown) {
                throw new RuntimeException('Connexion refusée');
            }
            $this->published[] = $update;

            return 'id';
        });

        $publisher = $mercure ? new ToastPublisher(new HubRegistry($hub), new Toaster(new RequestStack())) : null;

        return new CommandTester(new ToastCommand($publisher));
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function lastPayload(): array
    {
        self::assertNotEmpty($this->published);
        $data = json_decode($this->published[array_key_last($this->published)]->getData(), true);
        self::assertIsArray($data);

        return $data;
    }

    public function testSendsAToastOnTheUserTopic(): void
    {
        $tester = $this->tester();
        $tester->execute(['user' => 'imam@exemple.fr', 'title' => 'Export prêt', '--type' => 'success']);

        $tester->assertCommandIsSuccessful();
        self::assertStringContainsString('Toast sent to imam@exemple.fr (topic bip/toasts/imam%40exemple.fr)', preg_replace('/\s+/', ' ', $tester->getDisplay()) ?? '');
        self::assertSame(['bip/toasts/imam%40exemple.fr'], $this->published[0]->getTopics());
        self::assertTrue($this->published[0]->isPrivate());
        self::assertSame([['type' => 'success', 'title' => 'Export prêt']], $this->lastPayload());
    }

    public function testAllOptions(): void
    {
        $tester = $this->tester();
        $tester->execute([
            'user' => '42',
            'title' => 'Import des articles…',
            '--type' => 'loading',
            '--description' => '120 sur 300',
            '--id' => 'import-7',
            '--progress' => '40',
            '--persistent' => true,
            '--action' => ['Voir=/imports/7?onglet=journal', 'Annuler=/imports/7/annuler'],
        ]);

        $tester->assertCommandIsSuccessful();
        self::assertSame([[
            'type' => 'loading',
            'title' => 'Import des articles…',
            'description' => '120 sur 300',
            'id' => 'import-7',
            'duration' => null,
            'progress' => 40,
            'actions' => [
                ['label' => 'Voir', 'url' => '/imports/7?onglet=journal'],
                ['label' => 'Annuler', 'url' => '/imports/7/annuler'],
            ],
        ]], $this->lastPayload());
    }

    public function testDuration(): void
    {
        $tester = $this->tester();
        $tester->execute(['user' => '42', 'title' => 'Bref', '--duration' => '1500']);

        $tester->assertCommandIsSuccessful();
        self::assertSame(1500, $this->lastPayload()[0]['duration']);
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function provideInvalidInput(): iterable
    {
        yield 'type inconnu' => [['--type' => 'danger'], 'Unknown type "danger"'];
        yield 'durée invalide' => [['--duration' => '2s'], 'The duration must be a number of milliseconds'];
        yield 'progression invalide' => [['--progress' => 'moitié'], 'The progress must be a number'];
        yield 'progression hors limites' => [['--progress' => '150'], 'between 0 and 100'];
        yield 'action sans url' => [['--action' => ['Ouvrir']], 'Invalid action "Ouvrir"'];
        yield 'titre vide' => [['title' => '  '], 'title cannot be empty'];
        yield 'utilisateur vide' => [['user' => ''], 'user identifier cannot be empty'];
    }

    /**
     * @param array<string, mixed> $input
     */
    #[DataProvider('provideInvalidInput')]
    public function testInvalidInputIsReported(array $input, string $error): void
    {
        $tester = $this->tester();
        $status = $tester->execute($input + ['user' => '42', 'title' => 'Titre']);

        self::assertSame(Command::INVALID, $status);
        self::assertStringContainsString($error, preg_replace('/\s+/', ' ', $tester->getDisplay()) ?? '');
        self::assertSame([], $this->published);
    }

    public function testHubErrorIsReported(): void
    {
        $this->hubDown = true;
        $tester = $this->tester();
        $status = $tester->execute(['user' => '42', 'title' => 'Titre']);

        self::assertSame(Command::FAILURE, $status);
        self::assertStringContainsString('Unable to send the toast to the Mercure hub: Connexion refusée', preg_replace('/\s+/', ' ', $tester->getDisplay()) ?? '');
    }

    public function testWithoutMercureExplainsHowToEnableIt(): void
    {
        $tester = $this->tester(mercure: false);
        $status = $tester->execute(['user' => '42', 'title' => 'Titre']);

        self::assertSame(Command::FAILURE, $status);
        self::assertStringContainsString('enable bip.mercure', preg_replace('/\s+/', ' ', $tester->getDisplay()) ?? '');
    }
}
