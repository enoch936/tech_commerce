<?php

$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

if (str_starts_with($uri, '/storage/')) {
    $relative = substr($uri, strlen('/storage/'));
    if ($relative !== '' && ! str_contains($relative, '..') && ! str_contains($relative, '\\')) {
        $file = __DIR__.'/../storage/app/public/'.$relative;
        if (is_file($file)) {
            $mime = match (strtolower(pathinfo($file, PATHINFO_EXTENSION))) {
                'png' => 'image/png',
                'jpg', 'jpeg' => 'image/jpeg',
                'webp' => 'image/webp',
                'gif' => 'image/gif',
                'svg' => 'image/svg+xml',
                default => 'application/octet-stream',
            };
            header('Content-Type: '.$mime);
            header('Content-Length: '.(string) filesize($file));
            header('Cache-Control: public, max-age=31536000, immutable');
            readfile($file);

            return true;
        }
    }

    http_response_code(404);

    return true;
}

$publicFile = __DIR__.$uri;
if ($uri !== '/' && is_file($publicFile)) {
    return false;
}

require __DIR__.'/index.php';
