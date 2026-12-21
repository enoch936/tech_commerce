<?php

namespace App\Exceptions;

class PaymentGatewayException extends PaymentException
{
    public function status(): int
    {
        return 502;
    }

    public function errorCode(): string
    {
        return 'payment_gateway_error';
    }
}
