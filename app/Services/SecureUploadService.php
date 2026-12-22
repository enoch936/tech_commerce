<?php

namespace App\Services;

use App\Exceptions\ImageProcessingUnavailableException;
use App\Exceptions\InvalidUploadException;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SecureUploadService
{
    public const MAX_BYTES = 5 * 1024 * 1024; // 5 MB

    private const MAX_REDIRECTS = 3;

    private const ALLOWED_MIME_MAP = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    /**
     * Validates an uploaded image by content, strips metadata via GD re-encode,
     * saves random UUID main file + thumbnail/card/detail resized variants (+ WebP copies),
     * and enforces non-executable storage.
     *
     * @return array{path: string, url: string, mime: string, size: int, width: int, height: int, variants: array<string, string>}
     */
    public function storeImage(UploadedFile $file, string $directory = 'uploads/products', int $maxBytes = self::MAX_BYTES): array
    {
        if (! $file->isValid()) {
            throw new InvalidUploadException('The uploaded file is invalid.');
        }

        $realPath = $file->getRealPath();
        if (! is_string($realPath) || ! is_file($realPath)) {
            throw new InvalidUploadException('Unable to inspect uploaded file.');
        }

        return $this->processLocalImagePath($realPath, $directory, $maxBytes);
    }

    /**
     * SSRF-safe fetch of a remote image URL.
     * - Allows only http/https schemes without credentials.
     * - Resolves DNS and blocks private, loopback, link-local, multicast, and reserved IPs.
     * - Follows at most 3 redirects, re-validating every hop.
     * - Enforces timeout and maximum byte size, then runs content validation + GD re-encode.
     *
     * @return array{path: string, url: string, mime: string, size: int, width: int, height: int, variants: array<string, string>}
     */
    public function storeImageFromUrl(string $url, string $directory = 'uploads/products', int $maxBytes = self::MAX_BYTES): array
    {
        $currentUrl = trim($url);
        $body = null;

        for ($hop = 0; $hop <= self::MAX_REDIRECTS; $hop++) {
            $this->assertSafeExternalUrl($currentUrl);

            $response = Http::timeout(8)
                ->connectTimeout(4)
                ->withoutRedirecting()
                ->withHeaders(['Accept' => 'image/jpeg,image/png,image/webp,*/*;q=0.1'])
                ->get($currentUrl);

            if ($response->redirect()) {
                if ($hop === self::MAX_REDIRECTS) {
                    throw new InvalidUploadException('Too many redirects while fetching image.');
                }

                $location = (string) $response->header('Location');
                if ($location === '') {
                    throw new InvalidUploadException('Redirect response missing Location header.');
                }

                $currentUrl = $this->resolveRedirectUrl($currentUrl, $location);

                continue;
            }

            if (! $response->successful()) {
                throw new InvalidUploadException('Could not fetch image from the provided URL.');
            }

            $contentLength = (int) $response->header('Content-Length');
            if ($contentLength > $maxBytes) {
                throw new InvalidUploadException('Remote image exceeds the maximum allowed size.');
            }

            $body = '';
            $stream = $response->toPsrResponse()->getBody();
            while (! $stream->eof()) {
                $chunk = $stream->read(65536);
                if ($chunk === '') {
                    break;
                }
                $body .= $chunk;
                if (strlen($body) > $maxBytes) {
                    throw new InvalidUploadException('Remote image exceeds the maximum allowed size.');
                }
            }

            if ($body === '') {
                throw new InvalidUploadException('Remote image is empty or exceeds the maximum allowed size.');
            }

            break;
        }

        if ($body === null) {
            throw new InvalidUploadException('Could not retrieve remote image.');
        }

        $tmp = tempnam(sys_get_temp_dir(), 'et_img_');
        if ($tmp === false) {
            throw new InvalidUploadException('Unable to allocate temporary file.');
        }

        try {
            file_put_contents($tmp, $body);

            return $this->processLocalImagePath($tmp, $directory, $maxBytes);
        } finally {
            @unlink($tmp);
        }
    }

    /**
     * Validates a target URL against SSRF (scheme, userinfo, DNS resolution to public IP only).
     */
    public function assertSafeExternalUrl(string $url): void
    {
        if ($url === '' || strlen($url) > 2048 || ! filter_var($url, FILTER_VALIDATE_URL)) {
            throw new InvalidUploadException('Please provide a valid http or https image URL.');
        }

        $parts = parse_url($url);
        if (! is_array($parts)) {
            throw new InvalidUploadException('Invalid URL format.');
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        if (! in_array($scheme, ['http', 'https'], true)) {
            throw new InvalidUploadException('Only http and https image URLs are allowed.');
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            throw new InvalidUploadException('Image URLs with embedded credentials are not allowed.');
        }

        $host = trim((string) ($parts['host'] ?? ''), '[]');
        if ($host === '' || strtolower($host) === 'localhost' || str_ends_with(strtolower($host), '.local')) {
            throw new InvalidUploadException('Private or local hosts are blocked for security.');
        }

        if (filter_var($host, FILTER_VALIDATE_IP)) {
            $this->assertPublicIp($host);

            return;
        }

        $ips = [];
        $records = @dns_get_record($host, DNS_A | DNS_AAAA);
        if (is_array($records)) {
            foreach ($records as $record) {
                if (isset($record['ip'])) {
                    $ips[] = $record['ip'];
                } elseif (isset($record['ipv6'])) {
                    $ips[] = $record['ipv6'];
                }
            }
        }

        if ($ips === []) {
            $resolved = gethostbynamel($host);
            if (is_array($resolved)) {
                $ips = $resolved;
            }
        }

        if ($ips === []) {
            throw new InvalidUploadException('Unable to resolve image host.');
        }

        foreach ($ips as $ip) {
            $this->assertPublicIp($ip);
        }
    }

    /**
     * @return array{path: string, url: string, mime: string, size: int, width: int, height: int, variants: array<string, string>}
     */
    private function processLocalImagePath(string $realPath, string $directory, int $maxBytes): array
    {
        $size = (int) filesize($realPath);
        if ($size <= 0 || $size > $maxBytes) {
            throw new InvalidUploadException('Image exceeds the maximum allowed size.');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $detectedMime = strtolower((string) $finfo->file($realPath));

        if (! isset(self::ALLOWED_MIME_MAP[$detectedMime])) {
            throw new InvalidUploadException('Only real JPEG, PNG, and WebP images are allowed.');
        }

        $imageInfo = @getimagesize($realPath);
        if (! is_array($imageInfo) || empty($imageInfo[0]) || empty($imageInfo[1])) {
            throw new InvalidUploadException('Uploaded file is not a valid image.');
        }

        $width = (int) $imageInfo[0];
        $height = (int) $imageInfo[1];
        if ($width > 6000 || $height > 6000) {
            throw new InvalidUploadException('Image dimensions exceed the maximum allowed limit.');
        }

        $source = $this->decodeImage($realPath, $detectedMime);
        $safeDir = trim(preg_replace('/[^a-zA-Z0-9\/_-]/', '', $directory) ?: 'uploads/products', '/');
        $uuid = Str::uuid()->toString();
        $ext = self::ALLOWED_MIME_MAP[$detectedMime];
        $disk = Storage::disk('public');
        $this->ensureHtaccessGuard($disk);

        $variants = [];

        try {
            $mainBytes = $this->encodeImage($source, $detectedMime);
            $relativePath = "{$safeDir}/{$uuid}.{$ext}";
            $disk->put($relativePath, $mainBytes);

            foreach (['thumb' => 320, 'card' => 720, 'detail' => 1280] as $label => $maxWidth) {
                if ($width > $maxWidth) {
                    $newWidth = $maxWidth;
                    $newHeight = max(1, (int) round($height * ($maxWidth / $width)));
                    $canvas = imagecreatetruecolor($newWidth, $newHeight);
                    if ($canvas !== false) {
                        imagealphablending($canvas, false);
                        imagesavealpha($canvas, true);
                        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
                        $variantBytes = $this->encodeImage($canvas, $detectedMime);
                        imagedestroy($canvas);
                        $variantPath = "{$safeDir}/{$uuid}-{$label}.{$ext}";
                        $disk->put($variantPath, $variantBytes);
                        $variants[$label] = '/storage/'.$variantPath;
                    }
                }
            }

            if (function_exists('imagewebp') && $detectedMime !== 'image/webp') {
                $webpBytes = $this->encodeImage($source, 'image/webp');
                $webpPath = "{$safeDir}/{$uuid}.webp";
                $disk->put($webpPath, $webpBytes);
                $variants['webp'] = '/storage/'.$webpPath;
            }
        } finally {
            imagedestroy($source);
        }

        return [
            'path' => $relativePath,
            'url' => '/storage/'.$relativePath,
            'mime' => $detectedMime,
            'size' => strlen($mainBytes),
            'width' => $width,
            'height' => $height,
            'variants' => $variants,
        ];
    }

    private function assertPublicIp(string $ip): void
    {
        if (str_starts_with(strtolower($ip), '::ffff:')) {
            $mapped = substr($ip, 7);
            if (filter_var($mapped, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false) {
                $ip = $mapped;
            }
        }

        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            throw new InvalidUploadException('Image URL resolves to a blocked internal or reserved IP address.');
        }
    }

    private function resolveRedirectUrl(string $baseUrl, string $location): string
    {
        if (preg_match('#^https?://#i', $location)) {
            return $location;
        }

        $base = parse_url($baseUrl);
        $scheme = $base['scheme'] ?? 'https';
        $host = $base['host'] ?? '';
        $port = isset($base['port']) ? ':'.$base['port'] : '';

        if (str_starts_with($location, '/')) {
            return "{$scheme}://{$host}{$port}{$location}";
        }

        $path = dirname((string) ($base['path'] ?? '/'));

        return "{$scheme}://{$host}{$port}".rtrim($path, '/').'/'.$location;
    }

    private function decodeImage(string $path, string $mime): \GdImage
    {
        if (! extension_loaded('gd')) {
            throw new ImageProcessingUnavailableException;
        }

        $source = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($path),
            'image/png' => @imagecreatefrompng($path),
            default => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : false,
        };

        if (! $source instanceof \GdImage) {
            throw new InvalidUploadException('Unable to decode image content.');
        }

        return $source;
    }

    private function encodeImage(\GdImage $image, string $mime): string
    {
        ob_start();
        $ok = match ($mime) {
            'image/jpeg' => imagejpeg($image, null, 88),
            'image/png' => imagepng($image, null, 6),
            default => function_exists('imagewebp') ? imagewebp($image, null, 84) : false,
        };
        $bytes = ob_get_clean();

        if (! $ok || ! is_string($bytes) || $bytes === '') {
            throw new InvalidUploadException('Failed to encode image.');
        }

        return $bytes;
    }

    private function ensureHtaccessGuard(Filesystem $disk): void
    {
        if (! $disk->exists('.htaccess')) {
            $disk->put('.htaccess', "Options -Indexes -ExecCGI\n<FilesMatch \"\\.(php|phtml|php\\d|phar|cgi|pl|py|sh|js|html|htm|svg)$\">\n    Require all denied\n</FilesMatch>\n");
        }
    }
}
