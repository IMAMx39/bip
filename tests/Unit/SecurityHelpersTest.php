<?php

declare(strict_types=1);

namespace Imamx95\Bip\Tests\Unit;

use Imamx95\Bip\Security\BipMessage;
use Imamx95\Bip\Security\UserName;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\User\InMemoryUser;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Translation\Loader\ArrayLoader;
use Symfony\Component\Translation\Translator;
use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\Contracts\Translation\TranslatorTrait;

final class SecurityHelpersTest extends TestCase
{
    public function testUserNameReadsAGetterAMethodOrAPublicProperty(): void
    {
        $user = new class implements UserInterface {
            public string $nickname = 'Imo';

            public function getFirstName(): string
            {
                return 'Imam';
            }

            public function fullName(): \Stringable
            {
                return new class implements \Stringable {
                    public function __toString(): string
                    {
                        return 'Imam MAASSOU';
                    }
                };
            }

            public function getMiddleName(): ?string
            {
                return null;
            }

            public function getRoles(): array
            {
                return ['ROLE_USER'];
            }

            public function eraseCredentials(): void
            {
            }

            public function getUserIdentifier(): string
            {
                return 'imam@exemple.fr';
            }
        };

        self::assertSame('Imam', UserName::of($user, 'firstName'));
        self::assertSame('Imam MAASSOU', UserName::of($user, 'fullName'));
        self::assertSame('Imo', UserName::of($user, 'nickname'));
        self::assertSame('imam@exemple.fr', UserName::of($user, 'middleName')); // vide : identifiant
        self::assertSame('imam@exemple.fr', UserName::of($user, null));
    }

    public function testUnknownUserNamePropertyIsExplicit(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('bip.security.user_name : "firstName" n\'existe pas');
        UserName::of(new InMemoryUser('imam', null), 'firstName');
    }

    public function testBipMessageFallsBackToEnglish(): void
    {
        $message = new BipMessage('bip.security.welcome', 'Welcome, %name%', ['%name%' => 'Imam']);

        $fallback = new class implements TranslatorInterface {
            use TranslatorTrait;
        };
        self::assertSame('Welcome, Imam', $message->trans($fallback));

        $translator = new Translator('fr');
        $translator->addLoader('array', new ArrayLoader());
        $translator->addResource('array', ['bip.security.welcome' => 'Bienvenue, %name%'], 'fr', 'bip');
        self::assertSame('Bienvenue, Imam', $message->trans($translator));
        self::assertSame('Welcome, Imam', $message->trans($translator, 'ja')); // langue sans catalogue
    }
}
