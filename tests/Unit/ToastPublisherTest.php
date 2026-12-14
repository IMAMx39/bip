<?php

declare(strict_types=1);

namespace Imamx95\Bip\Tests\Unit;

use Imamx95\Bip\Mercure\ToastPublisher;
use Imamx95\Bip\Toast\Toast;
use Imamx95\Bip\Toast\Toaster;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Mercure\HubRegistry;
use Symfony\Component\Mercure\Jwt\StaticTokenProvider;
use Symfony\Component\Mercure\MockHub;
use Symfony\Component\Mercure\ProtocolVersion;
use Symfony\Component\Mercure\Update;
use Symfony\Component\Security\Core\User\InMemoryUser;
use Symfony\Component\Translation\Loader\ArrayLoader;
use Symfony\Component\Translation\TranslatableMessage;
use Symfony\Component\Translation\Translator;

final class ToastPublisherTest extends TestCase
{
    /** @var list<Update> */
    private array $published = [];

    private function publisher(?Toaster $toaster = null, string $topic = 'bip/toasts/{user}'): ToastPublisher
    {
        $hub = new MockHub('https://hub.example.com/.well-known/mercure', new StaticTokenProvider('jwt'), function (Update $update): string {
            $this->published[] = $update;

            return 'id';
        });

        return new ToastPublisher(new HubRegistry($hub), $toaster ?? new Toaster(new RequestStack()), $topic);
    }

    public function testPushPublishesAPrivateUpdateOnTheUserTopic(): void
    {
        $this->publisher()->push(
            new InMemoryUser('imam@exemple.fr', null),
            Toast::success('Export prêt')->id('export-42')->action('Télécharger', '/exports/42.csv'),
        );

        self::assertCount(1, $this->published);
        $update = $this->published[0];
        self::assertSame(['bip/toasts/imam%40exemple.fr'], $update->getTopics());
        self::assertTrue($update->isPrivate());
        self::assertSame(
            [['type' => 'success', 'title' => 'Export prêt', 'id' => 'export-42', 'actions' => [['label' => 'Télécharger', 'url' => '/exports/42.csv']]]],
            json_decode($update->getData(), true),
        );
    }

    public function testSeveralToastsAndAStringIdentifier(): void
    {
        $toaster = new Toaster(new RequestStack(), collect: true);
        $this->publisher($toaster, 'app/{user}/notifications')->push('42', [Toast::info('Un'), Toast::info('Deux')]);
        self::assertSame(['mercure', 'mercure'], array_column($toaster->getJournal()['sent'], 'channel'));

        self::assertSame(['app/42/notifications'], $this->published[0]->getTopics());
        self::assertCount(2, json_decode($this->published[0]->getData(), true));
    }

    public function testMessagesAreTranslatedInTheGivenLocale(): void
    {
        $translator = new Translator('en');
        $translator->addLoader('array', new ArrayLoader());
        $translator->addResource('array', ['export.ready' => 'Export prêt'], 'fr');
        $translator->addResource('array', ['export.ready' => 'Export ready'], 'en');

        $this->publisher(new Toaster(new RequestStack(), translator: $translator))
            ->push('42', Toast::success(new TranslatableMessage('export.ready')), locale: 'fr');

        self::assertSame('Export prêt', json_decode($this->published[0]->getData(), true)[0]['title']);
    }

    public function testCsrfActionIsRefused(): void
    {
        $this->expectException(\LogicException::class);
        $this->publisher()->push('42', Toast::success('X')->action('Annuler', '/r', 'POST', 'restore'));
    }

    public function testTopicMustContainTheUserPlaceholder(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->publisher(topic: 'bip/toasts');
    }

    public function testNothingIsPublishedWithoutToasts(): void
    {
        $this->publisher()->push('42', []);
        self::assertSame([], $this->published);
    }

    public function testProtocolVersionOfTheHub(): void
    {
        if (!enum_exists(ProtocolVersion::class)) {
            // symfony/mercure sans protocole 1.0 : seul le protocole 0.x (topic=) existe
            self::assertSame('0.x', $this->publisher()->getProtocolVersion());

            return;
        }

        self::assertSame('1.0', $this->publisher()->getProtocolVersion());

        $legacy = new MockHub('https://hub.example.com/.well-known/mercure', new StaticTokenProvider('jwt'), static fn (): string => 'id', protocolVersion: ProtocolVersion::Legacy);
        self::assertSame('0.x', (new ToastPublisher(new HubRegistry($legacy), new Toaster(new RequestStack())))->getProtocolVersion());
    }
}
