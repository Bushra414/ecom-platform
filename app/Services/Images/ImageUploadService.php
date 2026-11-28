<?php

namespace App\Services\Images;

use App\Jobs\OptimizeImageVariantsJob;
use App\Modules\Listings\Models\ListingMedia;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ImageUploadService
{
    public function __construct(
        private readonly ImageOptimizationService $optimizer,
    ) {}

    /**
     * Validate, optimize, and store an uploaded image with responsive variants.
     *
     * @param  array{disk?: string, variants?: array<int, string>, primary?: string, retain_original?: bool, queue?: bool}  $options
     * @return array{
     *     object_key: string,
     *     variants: array<string, string>,
     *     format: string,
     *     width: int,
     *     height: int,
     *     file_size_bytes: int,
     *     original_key: ?string,
     *     disk: string
     * }
     */
    public function upload(UploadedFile $file, string $resourceType, string|int $resourceId, array $options = []): array
    {
        $meta = $this->optimizer->validateUploadedImage($file);

        $preset = config("images.resources.{$resourceType}", []);
        $disk = (string) ($options['disk'] ?? $preset['disk'] ?? 'public');
        $variantNames = (array) ($options['variants'] ?? $preset['variants'] ?? ['card', 'detail']);
        $primaryVariant = (string) ($options['primary'] ?? $preset['primary'] ?? ($variantNames[0] ?? 'detail'));
        $retainOriginal = (bool) ($options['retain_original'] ?? config('images.retain_original', false));
        $useQueue = (bool) ($options['queue'] ?? (config('images.queue_enabled', false) && config('queue.default') !== 'sync'));

        $safeType = preg_replace('/[^a-zA-Z0-9_-]/', '', $resourceType) ?: 'misc';
        $safeId = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $resourceId) ?: '0';
        $batchId = strtolower((string) Str::ulid());
        $baseDir = "{$safeType}/{$safeId}/{$batchId}";

        $originalKey = null;
        if ($retainOriginal || $useQueue) {
            $origExt = $file->extension() ?: match ($meta['mime']) {
                'image/png' => 'png',
                'image/webp' => 'webp',
                default => 'jpg',
            };
            $originalKey = "{$baseDir}/original.{$origExt}";
            Storage::disk('local')->put($originalKey, file_get_contents($file->getRealPath()));
        }

        if (! $this->optimizer->hasDriver()) {
            Log::warning('ImageUploadService: No GD/Imagick driver available; storing validated file without resizing.', [
                'resource_type' => $safeType,
                'resource_id' => $safeId,
            ]);

            $ext = $file->extension() ?: 'jpg';
            $fallbackKey = "{$baseDir}/{$primaryVariant}.{$ext}";
            Storage::disk($disk)->put($fallbackKey, file_get_contents($file->getRealPath()));

            return [
                'object_key' => $fallbackKey,
                'variants' => [$primaryVariant => $fallbackKey],
                'format' => $ext,
                'width' => $meta['width'],
                'height' => $meta['height'],
                'file_size_bytes' => (int) $file->getSize(),
                'original_key' => $retainOriginal ? $originalKey : null,
                'disk' => $disk,
            ];
        }

        if ($useQueue && $originalKey !== null) {
            $ext = $file->extension() ?: 'jpg';
            $stagedKey = "{$baseDir}/{$primaryVariant}.{$ext}";
            Storage::disk($disk)->put($stagedKey, file_get_contents($file->getRealPath()));

            OptimizeImageVariantsJob::dispatch(
                originalKey: $originalKey,
                sourceMime: $meta['mime'],
                baseDir: $baseDir,
                disk: $disk,
                variantNames: $variantNames,
                retainOriginal: $retainOriginal,
            )->onQueue((string) config('images.queue_name', 'default'));

            return [
                'object_key' => $stagedKey,
                'variants' => [$primaryVariant => $stagedKey],
                'format' => $ext,
                'width' => $meta['width'],
                'height' => $meta['height'],
                'file_size_bytes' => (int) $file->getSize(),
                'original_key' => $retainOriginal ? $originalKey : null,
                'disk' => $disk,
            ];
        }

        $generated = $this->optimizer->optimizeVariantsFromPath(
            $file->getRealPath(),
            $meta['mime'],
            $variantNames
        );

        $variantPaths = [];
        foreach ($generated as $name => $payload) {
            $path = "{$baseDir}/{$name}.{$payload['extension']}";
            Storage::disk($disk)->put($path, $payload['binary']);
            $variantPaths[$name] = $path;
        }

        $primaryKey = $variantPaths[$primaryVariant] ?? reset($variantPaths);
        $primaryMeta = $generated[$primaryVariant] ?? reset($generated);

        return [
            'object_key' => (string) $primaryKey,
            'variants' => $variantPaths,
            'format' => (string) ($primaryMeta['extension'] ?? 'webp'),
            'width' => (int) ($primaryMeta['width'] ?? $meta['width']),
            'height' => (int) ($primaryMeta['height'] ?? $meta['height']),
            'file_size_bytes' => (int) ($primaryMeta['bytes'] ?? $file->getSize()),
            'original_key' => $retainOriginal ? $originalKey : null,
            'disk' => $disk,
        ];
    }

    /**
     * Handle mixed document/image fields (e.g. KYC uploads allowing PDF or image).
     *
     * @param  array{disk?: string, variants?: array<int, string>, primary?: string}  $options
     * @return array{object_key: string, variants: array<string, string>, format: string, mime_type: string, file_size_bytes: int}
     */
    public function uploadImageOrPdf(UploadedFile $file, string $resourceType, string|int $resourceId, array $options = []): array
    {
        $realPath = $file->getRealPath();
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $realPath ? (string) $finfo->file($realPath) : '';

        if ($mime === 'application/pdf') {
            $preset = config("images.resources.{$resourceType}", []);
            $disk = (string) ($options['disk'] ?? $preset['disk'] ?? 'local');
            $safeType = preg_replace('/[^a-zA-Z0-9_-]/', '', $resourceType) ?: 'documents';
            $safeId = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $resourceId) ?: '0';
            $filename = strtolower((string) Str::ulid()).'.pdf';
            $path = $file->storeAs("{$safeType}/{$safeId}", $filename, $disk);

            return [
                'object_key' => (string) $path,
                'variants' => [],
                'format' => 'pdf',
                'mime_type' => 'application/pdf',
                'file_size_bytes' => (int) $file->getSize(),
            ];
        }

        $result = $this->upload($file, $resourceType, $resourceId, $options);

        return [
            'object_key' => $result['object_key'],
            'variants' => $result['variants'],
            'format' => $result['format'],
            'mime_type' => 'image/'.($result['format'] === 'jpg' ? 'jpeg' : $result['format']),
            'file_size_bytes' => $result['file_size_bytes'],
        ];
    }

    /**
     * Replace an existing image safely: upload & verify new variants first, then delete the old files.
     *
     * @param  array{disk?: string, variants?: array<int, string>, primary?: string}  $options
     * @return array{
     *     object_key: string,
     *     variants: array<string, string>,
     *     format: string,
     *     width: int,
     *     height: int,
     *     file_size_bytes: int,
     *     original_key: ?string,
     *     disk: string
     * }
     */
    public function replace(UploadedFile $file, ?string $oldKey, string $resourceType, string|int $resourceId, array $options = []): array
    {
        $uploaded = $this->upload($file, $resourceType, $resourceId, $options);

        if (! empty($oldKey)) {
            $this->delete($oldKey, $uploaded['disk']);
        }

        return $uploaded;
    }

    /**
     * Safely delete an image and its generated variants unless shared by another resource.
     *
     * @param  array<string, string>|null  $variants
     */
    public function delete(?string $key, string $disk = 'public', ?array $variants = null, ?string $originalKey = null): void
    {
        if (empty($key) || str_contains($key, '..') || preg_match('/^(?:https?:)?\/\//i', $key)) {
            return;
        }

        if ($disk === 'public' && Schema::hasTable('listing_media')) {
            $sharedCount = ListingMedia::query()->where('object_key', $key)->count();
            if ($sharedCount > 1) {
                return;
            }
        }

        try {
            $pathsToDelete = array_unique(array_filter(array_merge([$key], array_values($variants ?? []))));
            foreach ($pathsToDelete as $path) {
                if (Storage::disk($disk)->exists($path)) {
                    Storage::disk($disk)->delete($path);
                }
            }

            // Clean up sibling variants stored in the same ULID directory (e.g. products/{id}/{ulid}/card.webp)
            $dir = dirname($key);
            if ($dir !== '.' && str_contains($dir, '/')) {
                $segments = explode('/', $dir);
                if (count($segments) >= 3 && strlen(end($segments)) === 26) {
                    Storage::disk($disk)->deleteDirectory($dir);
                }
            }

            if (! empty($originalKey) && Storage::disk('local')->exists($originalKey)) {
                Storage::disk('local')->delete($originalKey);
            }
        } catch (\Throwable $e) {
            Log::warning('ImageUploadService: Failed to delete old image asset.', [
                'key' => $key,
                'disk' => $disk,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
