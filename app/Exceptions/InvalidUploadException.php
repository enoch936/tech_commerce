<?php

namespace App\Exceptions;

class InvalidUploadException extends CommerceException
{
    public function status(): int
    {
        return 422;
    }

    public function errorCode(): string
    {
        return 'invalid_upload';
    }
}
