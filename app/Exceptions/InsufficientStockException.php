<?php

namespace App\Exceptions;

class InsufficientStockException extends CommerceException
{
    public function status(): int
    {
        return 409;
    }

    public function errorCode(): string
    {
        return 'insufficient_stock';
    }

    public function __construct(string $message = 'Insufficient stock for one or more items.', public readonly array $details = [])
    {
        parent::__construct($message);
    }

    public function context(): array
    {
        return ['items' => $this->details];
    }
}
