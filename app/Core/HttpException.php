<?php
declare(strict_types=1);

namespace Chronos\Core;

use RuntimeException;

/** Erreur HTTP attendue (400, 403, 404, 405, 413, 429…) avec un message sûr à afficher. */
class HttpException extends RuntimeException
{
    public function __construct(
        public readonly int $status,
        string $message,
        public readonly array $headers = [],
    ) {
        parent::__construct($message, $status);
    }
}
