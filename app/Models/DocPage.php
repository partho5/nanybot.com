<?php

namespace App\Models;

use App\Enums\DocPageStatus;
use App\Support\BodyHtml;
use Database\Factories\DocPageFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocPage extends Model
{
    /** @use HasFactory<DocPageFactory> */
    use HasFactory;

    /** Slugs that would collide with /docs/{product}/search. */
    public const RESERVED_SLUGS = ['search'];

    protected $fillable = [
        'doc_product_id',
        'doc_category_id',
        'title',
        'slug',
        'lead',
        'meta_description',
        'body',
        'body_html',
        'toc',
        'word_count',
        'status',
        'show_on_home',
        'position',
        'updated_by',
        'published_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => DocPageStatus::class,
            'toc' => 'array',
            'show_on_home' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<DocProduct, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(DocProduct::class, 'doc_product_id');
    }

    /** @return BelongsTo<DocCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(DocCategory::class, 'doc_category_id');
    }

    /** @return BelongsTo<User, $this> */
    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /** @param Builder<DocPage> $query */
    public function scopePublished(Builder $query): void
    {
        $query->where('status', DocPageStatus::Published->value);
    }

    public function isPublished(): bool
    {
        return $this->status === DocPageStatus::Published;
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function url(): string
    {
        return route('docs.page', [$this->product, $this]);
    }

    /** The public URL, only while readers can see it: product visible and page published. */
    public function publicUrl(): ?string
    {
        return $this->product?->is_visible && $this->isPublished() ? $this->url() : null;
    }

    /** body_html with code-block wrappers and heading permalinks (see BodyHtml). */
    public function displayBodyHtml(): string
    {
        return BodyHtml::decorate($this->body_html ?? '');
    }

    /**
     * Whether the lead says something the body does not. DocPageWriter fills an empty lead from the body's first
     * paragraph (cut with an ellipsis); showing it again right above that paragraph would print the text twice.
     * Compared against every paragraph, since that first paragraph can come after a heading.
     */
    public function leadIsSeparate(): bool
    {
        $lead = self::plain((string) $this->lead);
        $lead = trim(rtrim($lead, '… 	'));

        if ($lead === '') {
            return false;
        }

        if (! preg_match_all('#<p\b[^>]*>(.*?)</p>#is', (string) $this->body_html, $paragraphs)) {
            return true;
        }

        foreach ($paragraphs[1] as $paragraph) {
            if (str_starts_with(self::plain($paragraph), $lead)) {
                return false;
            }
        }

        return true;
    }

    /** Tags removed, entities decoded, whitespace collapsed. */
    private static function plain(string $html): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    }
}
