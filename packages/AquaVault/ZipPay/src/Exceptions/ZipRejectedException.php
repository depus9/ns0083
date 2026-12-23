<?php

namespace AquaVault\ZipPay\Exceptions;

use RuntimeException;

class ZipRejectedException extends RuntimeException
{
    /**
     * Create a new exception instance.
     */
    public function __construct(string $message, public readonly string $errorCode = '')
    {
        parent::__construct($message);
    }
}
