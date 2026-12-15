<?php

declare(strict_types=1);

namespace Imamx95\Bip\Security;

use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Name of a user as displayed in toasts ("Welcome, Alice").
 *
 * @internal
 */
final class UserName
{
    /**
     * @param string|null $property property or method of the user (firstName reads getFirstName(), firstName() or $firstName);
     *                              null, or an empty value: getUserIdentifier()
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

            throw new \LogicException(\sprintf('bip.security.user_name: "%s" does not exist in %s (no get%s() method and no public property).', $property, $user::class, ucfirst($property)));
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
