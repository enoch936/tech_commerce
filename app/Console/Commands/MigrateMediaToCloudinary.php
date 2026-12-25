<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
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
            return self::FAILURE;
        }

        $updated = 0;

        $updated += $this->migrateColumn('product_images', 'url', 'uploads/products', $dry);
        $updated += $this->migrateColumn('products', 'primary_image_url', 'uploads/products', $dry);
        $updated += $this->migrateColumn('categories', 'image_path', 'uploads/categories', $dry);
        $updated += $this->migrateColumn('categories', 'thumb_path', 'uploads/categories', $dry);
        $updated += $this->migrateColumn('brands', 'logo_path', 'uploads/brands', $dry);
        $updated += $this->migrateColumn('banners', 'image_url', 'uploads/banners', $dry);
        $updated += $this->migrateColumn('banners', 'mobile_image_url', 'uploads/banners', $dry);
        $updated += $this->migrateColumn('review_images', 'url', 'uploads/reviews', $dry);
        $updated += $this->migrateColumn('customer_product_photos', 'url', 'uploads/customer-photos', $dry);
        $updated += $this->migrateHomepageSections($dry);

        $this->info(($dry ? 'Would update ' : 'Updated ') . $updated . ' media references.');
        return $updated >= 0 ? self::SUCCESS : self::FAILURE;
    }

    private function migrateColumn(string $table, string $column, string $folder, bool $dry): int
    {
        if (!Schema::hasTable($table) || !Schema::hasColumn($table, $column)) return 0;
        $count = 0;
        DB::table($table)->whereNotNull($column)->where($column, '!=', '')->orderBy('id')->chunkById(100, function ($rows) use ($table, $column, $folder, $dry, &$count) {
            foreach ($rows as $row) {
                $old = (string) $row->{$column};
                $new = $this->uploadIfLocal($old, $folder);
                if ($new === null || $new === $old) continue;
                $this->line("{$table}#{$row->id}.{$column} -> cloudinary");
                if (!$dry) {
                    $payload = [$column => $new];
                    if (Schema::hasColumn($table, 'updated_at')) $payload['updated_at'] = now();
                    DB::table($table)->where('id', $row->id)->update($payload);
                }
                $count++;
            }
        });
        return $count;
    }

    private function migrateHomepageSections(bool $dry): int
    {
        if (!Schema::hasTable('homepage_sections')) return 0;
        $count = 0;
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
                    $lastIdx = count($item) - 1;
                    if ($lastIdx >= 0 && is_string($item[$lastIdx])) {
                        $new = $this->uploadIfLocal($item[$lastIdx], 'uploads/homepage');
                        if ($new !== null && $new !== $item[$lastIdx]) {
                            $decoded[$key][$i][$lastIdx] = $new;
                            $changed = true;
                            $count++;
                            $this->line("homepage_sections#{$row->id} {$key}[{$i}] -> cloudinary");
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
        return $count;
    }

    private function uploadIfLocal(string $url, string $folder): ?string
    {
        $url = trim($url);
        if ($url === '') return null;
        if (str_starts_with($url, 'http://') || str_starts_with($url, 'https://')) return null;

        $localPath = public_path(ltrim($url, '/'));
        if (!is_file($localPath)) {
            $alt = storage_path('app/public/' . ltrim(preg_replace('#^/storage/#', '', $url), '/'));
            if (is_file($alt)) $localPath = $alt;
            else { $this->warn("Missing local file: {$url}"); return null; }
        }

        $mime = strtolower((string) (new \finfo(FILEINFO_MIME_TYPE))->file($localPath));
        $resourceType = str_starts_with($mime, 'video/') ? 'video' : (str_starts_with($mime, 'image/') ? 'image' : 'raw');
        $publicId = pathinfo($localPath, PATHINFO_FILENAME) . '-' . substr(sha1($url), 0, 8);
        return $this->uploadToCloudinary($localPath, $folder, $publicId, $resourceType, basename($localPath));
    }

    private function cloudinaryEnabled(): bool
    {
        return (string) config('services.cloudinary.cloud_name') !== ''
            && (string) config('services.cloudinary.api_key') !== ''
            && (string) config('services.cloudinary.api_secret') !== '';
    }

    private function uploadToCloudinary(string $filePath, string $folder, string $publicId, string $resourceType, string $filename): ?string
    {
        $cloud = (string) config('services.cloudinary.cloud_name');
        $key = (string) config('services.cloudinary.api_key');
        $secret = (string) config('services.cloudinary.api_secret');
        $baseFolder = trim((string) config('services.cloudinary.folder', ''), '/');
        $folder = trim($baseFolder ? $baseFolder . '/' . $folder : $folder, '/');
        $timestamp = time();
        $paramsToSign = ['folder' => $folder, 'public_id' => $publicId, 'timestamp' => $timestamp];
        ksort($paramsToSign);
        $signature = sha1(collect($paramsToSign)->map(fn ($v, $k) => $k . '=' . $v)->implode('&') . $secret);

        $endpoint = "https://api.cloudinary.com/v1_1/{$cloud}/{$resourceType}/upload";
        $response = Http::timeout(120)->asMultipart()
            ->attach('file', fopen($filePath, 'r'), $filename)
            ->post($endpoint, [
                'api_key' => $key,
                'timestamp' => $timestamp,
                'signature' => $signature,
                'folder' => $folder,
                'public_id' => $publicId,
            ]);

        if (!$response->successful()) {
            $this->warn('Cloudinary upload failed for ' . $filename . ': ' . (string) data_get($response->json(), 'error.message', 'unknown error'));
            return null;
        }
        $url = (string) $response->json('secure_url');
        return $url !== '' ? $url : null;
    }
}
