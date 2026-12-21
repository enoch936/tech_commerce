<?php

namespace App\Exceptions;

class PaymentGatewayNotConfiguredException extends PaymentGatewayException
{
    public function status(): int
    {
        return 503;
    }

    public function errorCode(): string
    {
        return 'payment_gateway_not_configured';
    }
}
