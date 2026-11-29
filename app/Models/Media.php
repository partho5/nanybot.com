<?php

namespace App\Models;

use App\Services\CloudinaryService;
use Database\Factories\MediaFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One file in the Files library (stored on Cloudinary).
 *
 * @property int $id
 * @property string $public_id
 * @property string $resource_type
 * @property string $url
 * @property string|null $format
 * @property string|null $original_filename
 * @property int|null $bytes
 * @property int|null $width
 * @property int|null $height
 * @property string|null $alt
 * @property int|null $uploaded_by
 */
class Media extends Model
{
    /** @use HasFactory<MediaFactory> */
    use HasFactory;

    protected $table = 'media';

    protected $fillable = [
        'public_id', 'resource_type', 'url', 'format', 'original_filename',
        'bytes', 'width', 'height', 'alt', 'uploaded_by',
    ];

    protected function casts(): array
    {
        return [
            'bytes' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /** Images can go into an article as images; everything else (PDF included) is a downloadable document. */
    public function isImage(): bool
    {
        return $this->resource_type === 'image' && strtolower((string) $this->format) !== 'pdf';
    }

    /** @param  Builder<Media>  $query */
    public function scopeImages(Builder $query): void
    {
        $query->where('resource_type', 'image')->where(fn ($q) => $q->whereNull('format')->orWhere('format', '!=', 'pdf'));
    }

    /** @param  Builder<Media>  $query */
    public function scopeDocuments(Builder $query): void
    {
        $query->where(fn ($q) => $q->where('resource_type', '!=', 'image')->orWhere('format', 'pdf'));
    }

    /** Small square preview for grids; null for documents (the UI shows an icon). */
    public function thumbUrl(): ?string
    {
        return $this->isImage()
            ? app(CloudinaryService::class)->transform($this->url, 'c_fill,w_320,h_320')
            : null;
    }

    /** Name shown in the library: the original file name, else the last part of the public id. */
    public function displayName(): string
    {
        $name = $this->original_filename ?: basename($this->public_id);

        return $this->format && ! str_ends_with(strtolower($name), '.'.strtolower($this->format))
            ? "{$name}.{$this->format}"
            : $name;
    }
}
