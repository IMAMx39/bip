<?php

declare(strict_types=1);

namespace Imamx95\Bip\Security;

use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Nom affiché d'un utilisateur dans les toasts (« Bienvenue, Imam »).
 *
 * @internal
 */
final class UserName
{
    /**
     * @param string|null $property propriété ou méthode de l'utilisateur (firstName lit getFirstName(), firstName() ou $firstName) ;
     *                              null, ou valeur vide : getUserIdentifier()
     */
    public static function of(UserInterface $user, ?string $property): string
    {
        if (null !== $property && '' !== $property) {
            foreach (['get'.ucfirst($property), 'is'.ucfirst($property), $property] as $method) {
                if (method_exists($user, $method) && \is_callable([$user, $method])) {
                    $name = $user->{$method}();

                    return self::stringOr($name, $user);
                }
            }

            if (property_exists($user, $property) && isset($user->{$property})) {
                return self::stringOr($user->{$property}, $user);
            }

            throw new \LogicException(\sprintf('bip.security.user_name : "%s" n\'existe pas dans %s (ni méthode get%s(), ni propriété publique).', $property, $user::class, ucfirst($property)));
        }

        return $user->getUserIdentifier();
    }

    private static function stringOr(mixed $name, UserInterface $user): string
    {
        if (\is_string($name) && '' !== trim($name)) {
            return $name;
        }
        if ($name instanceof \Stringable && '' !== trim((string) $name)) {
            return (string) $name;
        }

        return $user->getUserIdentifier();
    }
}
