<?php

namespace App\Services;

use RuntimeException;

class CustomerRequestsApiException extends RuntimeException
{
    public function __construct(
        public readonly int $statusCode,
        public readonly bool $mayHaveCreatedRequest,
        string $message,
    ) {
        parent::__construct($message);
    }
}
