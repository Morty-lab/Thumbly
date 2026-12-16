<?php

namespace App\Services\Ai;

use RuntimeException;

/** One provider failed one request. The client moves on to the next provider. */
class ProviderException extends RuntimeException
{
    public function __construct(string $message, public readonly int $cooldownSeconds = 0)
    {
        parent::__construct($message);
    }
}
