<?php

namespace App\Services\Blog;

use App\Models\Media;
use App\Models\User;
use App\Services\CloudinaryService;

/** Adds files to the Files library: browser uploads, imported images and existing article images. */
class MediaLibrary
{
    public function __construct(private CloudinaryService $cloudinary) {}

    /**
     * Record a browser upload. The caller has already checked Cloudinary's
     * signature, so these values are Cloudinary's own.
     *
     * @param  array{public_id: string, resource_type: string, secure_url: string, format?: string|null, original_filename?: string|null, bytes?: int|null, width?: int|null, height?: int|null}  $upload
     */
    public function recordUpload(array $upload, ?User $user): Media
    {
        $format = $upload['format'] ?? null
            ?: (pathinfo($upload['public_id'], PATHINFO_EXTENSION) ?: null);

        return Media::firstOrCreate(
            ['public_id' => $upload['public_id']],
            [
                'resource_type' => $upload['resource_type'],
                'url' => $upload['secure_url'],
                'format' => $format ? strtolower($format) : null,
                'original_filename' => $upload['original_filename'] ?? null,
                'bytes' => $upload['bytes'] ?? null,
                'width' => $upload['width'] ?? null,
                'height' => $upload['height'] ?? null,
                'uploaded_by' => $user?->id,
            ],
        );
    }

    /**
     * Record an image already on our Cloudinary account by URL (existing
     * article images, webhook imports). Other hosts are ignored.
     */
    public function recordUrl(string $url, ?int $userId = null, ?int $width = null, ?int $height = null): ?Media
    {
        $cloud = config('services.cloudinary.cloud_name');

        if (! $cloud || ! preg_match('#^https://res\\.cloudinary\\.com/'.preg_quote($cloud, '#').'/(image|raw|video)/upload/#', $url, $m)) {
            return null;
        }

        $publicId = $this->cloudinary->extractPublicId($url);

        if (! $publicId) {
            return null;
        }

        // Store the plain delivery URL, without any transformation segment.
        $path = parse_url($url, PHP_URL_PATH) ?: '';
        $format = strtolower(pathinfo($path, PATHINFO_EXTENSION)) ?: null;
        $version = preg_match('#/(v\d+)/#', $path, $v) ? $v[1].'/' : '';
        $clean = "https://res.cloudinary.com/{$cloud}/{$m[1]}/upload/{$version}{$publicId}".($format ? ".{$format}" : '');

        return Media::firstOrCreate(
            ['public_id' => $publicId],
            [
                'resource_type' => $m[1],
                'url' => $clean,
                'format' => $format,
                'original_filename' => basename($publicId),
                'width' => $width,
                'height' => $height,
                'uploaded_by' => $userId,
            ],
        );
    }
}
