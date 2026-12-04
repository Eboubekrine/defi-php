<?php
declare(strict_types=1);

namespace Chronos\Core;

use RuntimeException;

/** La base PostgreSQL ne répond pas (réveil de Neon trop long, réseau, configuration absente). */
final class DatabaseUnavailable extends RuntimeException
{
}
