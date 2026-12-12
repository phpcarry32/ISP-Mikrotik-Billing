<?php

namespace App\Exceptions;

use RuntimeException;

class DuplicatePaymentException extends RuntimeException
{
    public function __construct(public readonly string $transactionId)
    {
        parent::__construct("Transaction {$transactionId} has already been processed.");
    }
}
