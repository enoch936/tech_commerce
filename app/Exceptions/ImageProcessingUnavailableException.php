<?php

namespace App\Exceptions;

class ImageProcessingUnavailableException extends CommerceException
{
    public const MESSAGE = 'Image uploads are unavailable because the PHP GD extension is not enabled. Enable GD for the web PHP runtime and restart the server.';

    public function __construct()
    {
        parent::__construct(self::MESSAGE);
    }

    public function status(): int
    {
        return 503;
    }

    public function errorCode(): string
    {
        return 'image_processing_unavailable';
    }
}
