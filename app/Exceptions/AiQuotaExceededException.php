<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

class AiQuotaExceededException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly string $resetsAt,
    ) {
        parent::__construct($message, 429);
    }
}
