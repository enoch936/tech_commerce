<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class MigrateMediaToCloudinary extends Command
{
    protected $signature = 'media:migrate-cloudinary {--dry-run : Show what would change} {--force : Force run}';
    protected $description = 'Upload local media files to Cloudinary and update database URLs';

    public function handle(): int
    {
        $dry = false;
        try { $dry = (bool) $this->option('dry-run'); } catch (\Throwable $e) { $dry = false; }
        return $this->migrate($dry);
    }

    public function migrate(bool $dry = false): int
    {
        if (!$this->cloudinaryEnabled()) {
            Log::warning('Cloudinary media migration skipped: missing config.');
            return self::FAILURE;
        }

        $updated = 0;
        $failed = 0;
        $remaining = 0;
        $budget = 15; // keep boot fast on shared/single-threaded runtimes

        foreach ([
            ['product_images', 'url', 'uploads/products'],
            ['products', 'primary_image_url', 'uploads/products'],
            ['categories', 'image_path', 'uploads/categories'],
            ['categories', 'thumb_path', 'uploads/categories'],
            ['brands', 'logo_path', 'uploads/brands'],
            ['banners', 'image_url', 'uploads/banners'],
            ['banners', 'mobile_image_url', 'uploads/banners'],
            ['review_images', 'url', 'uploads/reviews'],
            ['customer_product_photos', 'url', 'uploads/customer-photos'],
            ['services', 'image_url', 'uploads/services'],
        ] as [$table, $column, $folder]) {
            $res = $this->migrateColumn($table, $column, $folder, $dry, $budget);
            $updated += $res['updated'];
            $failed += $res['failed'];
            $remaining += $res['remaining'];
            $budget -= ($res['updated'] + $res['failed']);
            if ($budget <= 0) { $remaining++; break; }
        }
        if ($budget > 0) {
            $res = $this->migrateHomepageSections($dry, $budget);
            $updated += $res['updated'];
            $failed += $res['failed'];
            $remaining += $res['remaining'];
        } else {
            $remaining++;
        }

        $msg = ($dry ? 'Would update ' : 'Updated ') . $updated . ' media references. Failed: '.$failed.'. Remaining: '.$remaining.'.';
        Log::info($msg);
        try { $this->info($msg); } catch (\Throwable $e) {}

        // Success only when there is nothing left to migrate.
        return ($failed === 0 && $remaining === 0) ? self::SUCCESS : self::FAILURE;
    }

    private function migrateColumn(string $table, string $column, string $folder, bool $dry, int $budget = 10): array
    {
        if (!Schema::hasTable($table) || !Schema::hasColumn($table, $column)) return ['updated'=>0,'failed'=>0,'remaining'=>0];
        $count = 0; $failed = 0; $remaining = 0;
        DB::table($table)->whereNotNull($column)->where($column, '!=', '')
            ->where($column, 'not like', '%res.cloudinary.com/%')
            ->orderBy('id')->chunkById(100, function ($rows) use ($table, $column, $folder, $dry, &$count, &$failed, &$remaining, &$budget) {
            foreach ($rows as $row) {
                $old = (string) $row->{$column};
                if (trim($old) === '' || str_contains($old, 'res.cloudinary.com/')) continue;
                if ($budget <= 0) { $remaining++; continue; }
                $new = $this->uploadIfLocal($old, $folder);
                if ($new === null || $new === $old) { $failed++; $budget--; continue; }
                try { $this->line("{$table}#{$row->id}.{$column} -> cloudinary"); } catch (\Throwable $e) {}
                if (!$dry) {
                    $payload = [$column => $new];
                    if (Schema::hasColumn($table, 'updated_at')) $payload['updated_at'] = now();
                    DB::table($table)->where('id', $row->id)->update($payload);
                    $this->deleteLocalIfSafe($old);
                }
                $count++; $budget--;
            }
        });
        return ['updated'=>$count,'failed'=>$failed,'remaining'=>$remaining];
    }

    private function migrateHomepageSections(bool $dry, int $budget = 10): array
    {
        if (!Schema::hasTable('homepage_sections')) return ['updated'=>0,'failed'=>0,'remaining'=>0];
        $count = 0; $failed = 0; $remaining = 0;
        $rows = DB::table('homepage_sections')->get();
        foreach ($rows as $row) {
            $content = $row->content;
            $decoded = is_string($content) ? json_decode($content, true) : $content;
            if (!is_array($decoded)) continue;
            $changed = false;
            foreach (['slides', 'banners', 'strip'] as $key) {
                if (!isset($decoded[$key]) || !is_array($decoded[$key])) continue;
                foreach ($decoded[$key] as $i => $item) {
                    if (!is_array($item)) continue;
                    foreach ($item as $idx => $val) {
                        if (!is_string($val)) continue;
                        $old = trim($val);
                        if ($old === '' || str_contains($old, 'res.cloudinary.com/')) continue;
                        if (!str_starts_with($old, 'http://') && !str_starts_with($old, 'https://') && !str_starts_with($old, '/')) continue;
                        if ($budget <= 0) { $remaining++; continue; }
                        $new = $this->uploadIfLocal($old, 'uploads/homepage');
                        if ($new !== null && $new !== $old) {
                            $decoded[$key][$i][$idx] = $new;
                            $changed = true;
                            $count++; $budget--;
                            try { $this->line("homepage_sections#{$row->id} {$key}[{$i}] -> cloudinary"); } catch (\Throwable $e) {}
                        } else {
                            $failed++; $budget--;
                        }
                    }
                }
            }
            if ($changed && !$dry) {
                $payload = ['content' => json_encode($decoded)];
                if (Schema::hasColumn('homepage_sections', 'updated_at')) $payload['updated_at'] = now();
                DB::table('homepage_sections')->where('id', $row->id)->update($payload);
            }
        }
        return ['updated'=>$count,'failed'=>$failed,'remaining'=>$remaining];
    }

    private function uploadIfLocal(string $url, string $folder): ?string
    {
        $url = trim($url);
        if ($url === '') return null;

        // Already on Cloudinary
        if (str_contains($url, 'res.cloudinary.com/')) return null;

        // Remote non-Cloudinary URL: download then upload to Cloudinary
        if (str_starts_with($url, 'http://') || str_starts_with($url, 'https://')) {
            return $this->uploadRemoteToCloudinary($url, $folder);
        }

        $localPath = public_path(ltrim($url, '/'));
        if (!is_file($localPath)) {
            $alt = storage_path('app/public/' . ltrim(preg_replace('#^/storage/#', '', $url), '/'));
            if (is_file($alt)) $localPath = $alt;
            else {
                // Do NOT self-fetch app URLs during boot (can deadlock php -S single-threaded server).
                // Last resort for orphaned missing runtime uploads: use Cloudinary-hosted placeholder so DB contains only Cloudinary URLs.
                $placeholder = public_path('assets/img/product-placeholder.svg');
                if (is_file($placeholder)) {
                    $uploaded = $this->uploadToCloudinary($placeholder, 'uploads/placeholders', 'product-placeholder', 'image', 'product-placeholder.svg');
                    if ($uploaded) {
                        Log::warning("Missing local media file replaced with placeholder: {$url}");
                        return $uploaded;
                    }
                }
                Log::warning("Missing local media file: {$url}");
                try { $this->warn("Missing local file: {$url}"); } catch (\Throwable $e) {}
                return null;
            }
        }

        $mime = strtolower((string) (new \finfo(FILEINFO_MIME_TYPE))->file($localPath));
        $resourceType = str_starts_with($mime, 'video/') ? 'video' : (str_starts_with($mime, 'image/') ? 'image' : 'raw');
        $publicId = pathinfo($localPath, PATHINFO_FILENAME) . '-' . substr(sha1($url), 0, 8);
        return $this->uploadToCloudinary($localPath, $folder, $publicId, $resourceType, basename($localPath));
    }

    private function uploadRemoteToCloudinary(string $url, string $folder): ?string
    {
        try {
            $tmp = tempnam(sys_get_temp_dir(), 'etmig_');
            if ($tmp === false) return null;
            $resp = Http::timeout(30)->withOptions(['sink' => $tmp])->get($url);
            if (!$resp->successful() || !is_file($tmp) || filesize($tmp) <= 0) { @unlink($tmp); return null; }
            $mime = strtolower((string) (new \finfo(FILEINFO_MIME_TYPE))->file($tmp));
            $ext = match(true) {
                str_contains($mime, 'jpeg') => 'jpg',
                str_contains($mime, 'png') => 'png',
                str_contains($mime, 'webp') => 'webp',
                str_contains($mime, 'gif') => 'gif',
                str_contains($mime, 'svg') => 'svg',
                str_contains($mime, 'mp4') => 'mp4',
                str_contains($mime, 'webm') => 'webm',
                default => pathinfo(parse_url($url, PHP_URL_PATH) ?: 'file', PATHINFO_EXTENSION) ?: 'bin',
            };
            $resourceType = str_starts_with($mime, 'video/') ? 'video' : (str_starts_with($mime, 'image/') ? 'image' : 'raw');
            $publicId = pathinfo(parse_url($url, PHP_URL_PATH) ?: 'remote', PATHINFO_FILENAME) . '-' . substr(sha1($url), 0, 8);
            $uploaded = $this->uploadToCloudinary($tmp, $folder, $publicId, $resourceType, $publicId . '.' . $ext);
            @unlink($tmp);
            return $uploaded;
        } catch (\Throwable $e) {
            Log::warning('Remote media migration failed: ' . $url . ' :: ' . $e->getMessage());
            return null;
        }
    }

    private function cloudinaryEnabled(): bool
    {
        return (string) (config('services.cloudinary.cloud_name') ?: env('CLOUDINARY_CLOUD_NAME')) !== ''
            && (string) (config('services.cloudinary.api_key') ?: env('CLOUDINARY_API_KEY')) !== ''
            && (string) (config('services.cloudinary.api_secret') ?: env('CLOUDINARY_API_SECRET')) !== '';
    }

    private function uploadToCloudinary(string $filePath, string $folder, string $publicId, string $resourceType, string $filename): ?string
    {
        $cloud = (string) (config('services.cloudinary.cloud_name') ?: env('CLOUDINARY_CLOUD_NAME'));
        $key = (string) (config('services.cloudinary.api_key') ?: env('CLOUDINARY_API_KEY'));
        $secret = (string) (config('services.cloudinary.api_secret') ?: env('CLOUDINARY_API_SECRET'));
        $baseFolder = trim((string) (config('services.cloudinary.folder') ?: env('CLOUDINARY_FOLDER', 'tech_commerce')), '/');
        $folder = trim($baseFolder ? $baseFolder . '/' . $folder : $folder, '/');
        $timestamp = time();
        $paramsToSign = ['folder' => $folder, 'public_id' => $publicId, 'timestamp' => $timestamp];
        ksort($paramsToSign);
        $signature = sha1(collect($paramsToSign)->map(fn ($v, $k) => $k . '=' . $v)->implode('&') . $secret);

        $endpoint = "https://api.cloudinary.com/v1_1/{$cloud}/{$resourceType}/upload";
        $response = Http::timeout(30)->connectTimeout(8)->asMultipart()
            ->attach('file', fopen($filePath, 'r'), $filename)
            ->post($endpoint, [
                'api_key' => $key,
                'timestamp' => $timestamp,
                'signature' => $signature,
                'folder' => $folder,
                'public_id' => $publicId,
            ]);

        if (!$response->successful()) {
            $msg = 'Cloudinary upload failed for ' . $filename . ': ' . (string) data_get($response->json(), 'error.message', 'unknown error');
            Log::warning($msg);
            try { $this->warn($msg); } catch (\Throwable $e) {}
            return null;
        }
        $url = (string) $response->json('secure_url');
        if ($url === '' || !str_contains($url, 'res.cloudinary.com/')) return null;

        // Verify the Cloudinary delivery URL before persisting it or deleting any local original.
        try {
            if (!Http::timeout(12)->connectTimeout(6)->head($url)->successful()) {
                Log::warning('Cloudinary URL verification failed: ' . $url);
                return null;
            }
        } catch (\Throwable $e) {
            Log::warning('Cloudinary URL verification failed: ' . $url . ' :: ' . $e->getMessage());
            return null;
        }

        return $url;
    }

    private function deleteLocalIfSafe(string $url): void
    {
        $url = trim($url);
        if ($url === '' || str_starts_with($url, 'http://') || str_starts_with($url, 'https://')) return;
        // Only delete runtime uploads, never repo assets.
        $isRuntimeUpload = str_starts_with($url, '/storage/uploads/') || str_starts_with($url, 'storage/uploads/');
        if (!$isRuntimeUpload) return;
        $localPath = public_path(ltrim($url, '/'));
        if (is_file($localPath)) {
            @unlink($localPath);
        }
    }
}













