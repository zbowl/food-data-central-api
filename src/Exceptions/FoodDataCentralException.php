<?php

namespace zbowl\FoodDataCentralApi\Exceptions;

use RuntimeException;
use Throwable;

class FoodDataCentralException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly int $statusCode = 0,
        public readonly ?string $responseBody = null,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, $statusCode, $previous);
    }
}
