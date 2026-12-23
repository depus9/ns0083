<?php

namespace AquaVault\Afterpay\Exceptions;

use RuntimeException;

class AfterpayRejectedException extends RuntimeException
{
    /**
     * Create a new exception instance.
     */
    public function __construct(string $message, public readonly string $errorCode = '')
    {
        parent::__construct($message);
    }
}
