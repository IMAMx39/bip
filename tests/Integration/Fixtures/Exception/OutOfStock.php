<?php

declare(strict_types=1);

namespace Imamx95\Bip\Tests\Integration\Fixtures\Exception;

/**
 * Exception du domaine, sans dépendance à Bip : listée dans bip.exceptions.
 */
final class OutOfStock extends \DomainException
{
}
