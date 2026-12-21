<?php

namespace App\Exceptions;

use Exception;

abstract class CommerceException extends Exception
{
    public function status(): int
    {
        return 400;
    }

    public function errorCode(): string
    {
        return 'commerce_error';
    }

    public function context(): array
    {
        return [];
    }
}
