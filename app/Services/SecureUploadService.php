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
    public const MAX_FILE_BYTES = 100 * 1024 * 1024; // 100 MB for videos/files

    private const MAX_REDIRECTS = 3;

    private const ALLOWED_MIME_MAP = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    /**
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
     * Store a generic file (video/document/other) to Cloudinary when configured, otherwise local public disk.
     *
     * @return array{path:string,url:string,mime:string,size:int}
     */
    public function storeFile(UploadedFile $file, string $directory = 'uploads/files', int $maxBytes = self::MAX_FILE_BYTES): array
    {
        if (! $file->isValid()) {
            throw new InvalidUploadException('The uploaded file is invalid.');
        }
        $realPath = $file->getRealPath();
        if (! is_string($realPath) || ! is_file($realPath)) {
            throw new InvalidUploadException('Unable to inspect uploaded file.');
        }
        $size = (int) filesize($realPath);
        if ($size <= 0 || $size > $maxBytes) {
            throw new InvalidUploadException('File exceeds the maximum allowed size.');
        }
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = strtolower((string) $finfo->file($realPath));
        $safeDir = $this->safeDirectory($directory);
        $name = Str::uuid()->toString();
        $ext = pathinfo((string) $file->getClientOriginalName(), PATHINFO_EXTENSION);
        $ext = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $ext ?: 'bin') ?: 'bin');
        $filename = $name.'.'.$ext;

        if ($this->cloudinaryEnabled()) {
            $resourceType = str_starts_with($mime, 'video/') ? 'video' : (str_starts_with($mime, 'image/') ? 'image' : 'raw');
            $uploaded = $this->uploadToCloudinary($realPath, $safeDir, $name, $resourceType, $filename);
            return ['path' => $uploaded['public_id'], 'url' => $uploaded['secure_url'], 'mime' => $mime, 'size' => $size];
        }

        $disk = Storage::disk('public');
        $path = $safeDir.'/'.$filename;
        $disk->put($path, file_get_contents($realPath) ?: '');
        return ['path' => $path, 'url' => '/storage/'.$path, 'mime' => $mime, 'size' => $size];
    }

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
        $safeDir = $this->safeDirectory($directory);
        $uuid = Str::uuid()->toString();
        $ext = self::ALLOWED_MIME_MAP[$detectedMime];

        $variants = [];

        try {
            $mainBytes = $this->encodeImage($source, $detectedMime);

            if ($this->cloudinaryEnabled()) {
                $tmpMain = $this->tempFile($mainBytes, $ext);
                try {
                    $uploaded = $this->uploadToCloudinary($tmpMain, $safeDir, $uuid, 'image', $uuid.'.'.$ext);
                } finally {
                    @unlink($tmpMain);
                }
                $mainUrl = $uploaded['secure_url'];
                $relativePath = $uploaded['public_id'];

                // Cloudinary can transform on-the-fly; provide variant URLs for compatibility.
                $variants = [
                    'thumb' => $this->cloudinaryTransformUrl($mainUrl, 'c_limit,w_320,q_auto,f_auto'),
                    'card' => $this->cloudinaryTransformUrl($mainUrl, 'c_limit,w_720,q_auto,f_auto'),
                    'detail' => $this->cloudinaryTransformUrl($mainUrl, 'c_limit,w_1280,q_auto,f_auto'),
                    'webp' => $this->cloudinaryTransformUrl($mainUrl, 'c_limit,w_1280,q_auto,f_webp'),
                ];
            } else {
                $disk = Storage::disk('public');
                $this->ensureHtaccessGuard($disk);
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
                $mainUrl = '/storage/'.$relativePath;
            }
        } finally {
            imagedestroy($source);
        }

        return [
            'path' => $relativePath,
            'url' => $mainUrl,
            'mime' => $detectedMime,
            'size' => strlen($mainBytes),
            'width' => $width,
            'height' => $height,
            'variants' => $variants,
        ];
    }

    private function cloudinaryEnabled(): bool
    {
        return (string) (config('services.cloudinary.cloud_name') ?: env('CLOUDINARY_CLOUD_NAME')) !== ''
            && (string) (config('services.cloudinary.api_key') ?: env('CLOUDINARY_API_KEY')) !== ''
            && (string) (config('services.cloudinary.api_secret') ?: env('CLOUDINARY_API_SECRET')) !== '';
    }

    /**
     * @return array{secure_url:string,public_id:string}
     */
    private function uploadToCloudinary(string $filePath, string $folder, string $publicId, string $resourceType = 'image', ?string $filename = null): array
    {
        $cloud = (string) (config('services.cloudinary.cloud_name') ?: env('CLOUDINARY_CLOUD_NAME'));
        $key = (string) (config('services.cloudinary.api_key') ?: env('CLOUDINARY_API_KEY'));
        $secret = (string) (config('services.cloudinary.api_secret') ?: env('CLOUDINARY_API_SECRET'));
        $baseFolder = trim((string) (config('services.cloudinary.folder') ?: env('CLOUDINARY_FOLDER','tech_commerce')), '/');
        $folder = trim($baseFolder ? $baseFolder.'/'.$folder : $folder, '/');
        $timestamp = time();

        $paramsToSign = [
            'folder' => $folder,
            'public_id' => $publicId,
            'timestamp' => $timestamp,
        ];
        ksort($paramsToSign);
        $signatureBase = collect($paramsToSign)->map(fn ($v, $k) => $k.'='.$v)->implode('&');
        $signature = sha1($signatureBase.$secret);

        $endpoint = "https://api.cloudinary.com/v1_1/{$cloud}/{$resourceType}/upload";
        $response = Http::timeout(60)
            ->asMultipart()
            ->attach('file', fopen($filePath, 'r'), $filename ?: basename($filePath))
            ->post($endpoint, [
                'api_key' => $key,
                'timestamp' => $timestamp,
                'signature' => $signature,
                'folder' => $folder,
                'public_id' => $publicId,
            ]);

        if (! $response->successful()) {
            $msg = data_get($response->json(), 'error.message', 'Cloudinary upload failed.');
            throw new InvalidUploadException('Cloud upload failed: '.$msg);
        }

        $secureUrl = (string) $response->json('secure_url');
        $public = (string) $response->json('public_id');
        if ($secureUrl === '' || $public === '') {
            throw new InvalidUploadException('Cloud upload failed: invalid response.');
        }

        return ['secure_url' => $secureUrl, 'public_id' => $public];
    }

    private function cloudinaryTransformUrl(string $url, string $transform): string
    {
        // Insert transformation after /upload/
        return preg_replace('#/upload/#', '/upload/'.$transform.'/', $url, 1) ?: $url;
    }

    private function tempFile(string $bytes, string $ext): string
    {
        $tmp = tempnam(sys_get_temp_dir(), 'et_up_');
        if ($tmp === false) {
            throw new InvalidUploadException('Unable to allocate temporary file.');
        }
        $path = $tmp.'.'.$ext;
        @rename($tmp, $path);
        file_put_contents($path, $bytes);
        return $path;
    }

    private function safeDirectory(string $directory): string
    {
        return trim(preg_replace('/[^a-zA-Z0-9\/_-]/', '', $directory) ?: 'uploads/products', '/');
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

