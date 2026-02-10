<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

class LlmResponseParsingException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly string $rawResponse = '',
    ) {
        parent::__construct($message);
    }
}
