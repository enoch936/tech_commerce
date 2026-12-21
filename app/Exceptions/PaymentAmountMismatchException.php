<?php

namespace App\Exceptions;

class PaymentAmountMismatchException extends PaymentException
{
    public function status(): int
    {
        return 422;
    }

    public function errorCode(): string
    {
        return 'payment_amount_mismatch';
    }
}
