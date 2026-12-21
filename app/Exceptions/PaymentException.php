<?php

namespace App\Exceptions;

class PaymentException extends CommerceException
{
    public function status(): int
    {
        return 402;
    }

    public function errorCode(): string
    {
        return 'payment_failed';
    }
}
