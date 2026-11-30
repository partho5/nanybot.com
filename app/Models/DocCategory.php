<?php

namespace App\Models;

use Database\Factories\DocCategoryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DocCategory extends Model
{
    /** @use HasFactory<DocCategoryFactory> */
    use HasFactory;

    protected $fillable = ['doc_product_id', 'name', 'slug', 'description', 'position'];

    /** @return BelongsTo<DocProduct, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(DocProduct::class, 'doc_product_id');
    }

    /** @return HasMany<DocPage, $this> */
    public function pages(): HasMany
    {
        return $this->hasMany(DocPage::class)->orderBy('position');
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
