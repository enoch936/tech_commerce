<?php

namespace App\Exceptions;

class CheckoutException extends CommerceException
{
    public function __construct(string $message = 'Checkout failed.', private readonly int $httpStatus = 422)
    {
        parent::__construct($message);
    }

    public function status(): int
    {
        return $this->httpStatus;
    }

    public function errorCode(): string
    {
        return 'checkout_failed';
    }
}
