<?php

namespace App\Models;

use Database\Factories\DocProductFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DocProduct extends Model
{
    /** @use HasFactory<DocProductFactory> */
    use HasFactory;

    protected $fillable = ['name', 'slug', 'description', 'intro', 'version', 'website_url', 'application_category', 'operating_system', 'is_visible', 'position'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'is_visible' => 'boolean',
        ];
    }

    /** @return HasMany<DocCategory, $this> */
    public function categories(): HasMany
    {
        return $this->hasMany(DocCategory::class)->orderBy('position');
    }

    /** @return HasMany<DocPage, $this> */
    public function pages(): HasMany
    {
        return $this->hasMany(DocPage::class);
    }

    /** @param Builder<DocProduct> $query */
    public function scopeVisible(Builder $query): void
    {
        $query->where('is_visible', true);
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function url(): string
    {
        return route('docs.product', $this);
    }
}
