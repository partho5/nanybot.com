<?php

namespace App\Services\Docs;

use App\Enums\DocPageStatus;
use App\Models\DocCategory;
use App\Models\DocPage;
use App\Models\User;
use App\Services\Blog\ContentProcessor;
use App\Services\Blog\ImageCleaner;
use Illuminate\Support\Str;

/**
 * The single write path for docs pages (admin UI). Keeping every write here
 * guarantees content processing and cache invalidation always run.
 */
class DocPageWriter
{
    public function __construct(private ContentProcessor $processor, private ImageCleaner $images) {}

    /**
     * @param  array<string, mixed>  $data  validated attributes (+ optional uploaded_images)
     */
    public function save(DocPage $page, array $data, ?User $editor = null): DocPage
    {
        // Images the editor uploaded this session: removed again before saving, they are never referenced.
        $uploaded = $data['uploaded_images'] ?? [];
        unset($data['uploaded_images']);

        $bodyImages = $this->images->urlsIn($page->body);

        $data = $this->resolveCategory($page, $data);

        if (! $page->exists || (int) $data['doc_product_id'] !== (int) $page->doc_product_id || (isset($data['slug']) && $data['slug'] !== $page->slug)) {
            $data['slug'] = $this->uniqueSlug(
                $data['slug'] ?? $page->slug ?? $data['title'] ?? $page->title,
                $data['doc_product_id'],
                $page->id,
            );
        }

        $data = $this->processBody($page, $data);

        $status = $this->statusOf($data, $page);
        $data['status'] = $status->value;
        if ($status === DocPageStatus::Published) {
            // Stamp published_at only on the first transition to published.
            if ($page->status !== DocPageStatus::Published || ! $page->published_at) {
                $data['published_at'] = now();
            }
        } else {
            $data['published_at'] = null;
        }

        if ($editor) {
            $data['updated_by'] = $editor->id;
        }

        $page->fill($data)->save();

        // Anything dropped from the body (or uploaded and then removed) and used nowhere else.
        $this->images->purgeUnused([...$bodyImages, ...$uploaded]);

        return $page;
    }

    /**
     * Fills an in-memory page exactly as save() would (same body pipeline, product
     * derived from the category) but never writes. Used by the unsaved preview.
     *
     * @param  array<string, mixed>  $data
     */
    public function preview(DocPage $page, array $data): DocPage
    {
        unset($data['uploaded_images']);

        $data = $this->processBody($page, $this->resolveCategory($page, $data));
        $page->fill($data);

        $category = DocCategory::query()->with('product')->findOrFail($data['doc_category_id']);
        $page->setRelation('category', $category)->setRelation('product', $category->product);

        return $page;
    }

    /**
     * The product always follows the category. Input never sets it.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function resolveCategory(DocPage $page, array $data): array
    {
        $categoryId = $data['doc_category_id'] ?? $page->doc_category_id;
        $data['doc_category_id'] = $categoryId;
        $data['doc_product_id'] = DocCategory::query()->findOrFail($categoryId)->doc_product_id;

        return $data;
    }

    private function statusOf(array $data, DocPage $page): DocPageStatus
    {
        if (! isset($data['status'])) {
            return $page->status ?? DocPageStatus::Draft;
        }

        $value = $data['status'] instanceof DocPageStatus ? $data['status']->value : $data['status'];

        return DocPageStatus::from($value);
    }

    /**
     * Derives body_html, toc, word count and a fallback lead from `body`.
     * A new page without a body gets an empty one, so the row is always complete.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function processBody(DocPage $page, array $data): array
    {
        if (! array_key_exists('body', $data) && $page->exists) {
            return $data;
        }

        // Laravel turns an empty string into null before validation, so null means "empty".
        $data['body'] = (string) ($data['body'] ?? '');

        $processed = $this->processor->process($data['body']);
        $data['body_html'] = $processed->html;
        $data['toc'] = $processed->toc;
        $data['word_count'] = $processed->wordCount;

        if (empty($data['lead']) && empty($page->lead) && $processed->firstParagraph) {
            $data['lead'] = Str::limit($processed->firstParagraph, 200, '…');
        }

        return $data;
    }

    /** Unique within the product; `search` and existing slugs get a numeric suffix. */
    public function uniqueSlug(string $value, int $productId, ?int $ignoreId = null): string
    {
        $base = Str::slug($value) ?: 'page';
        $base = Str::limit($base, 180, '');
        $slug = $base;
        $i = 2;

        while (
            in_array($slug, DocPage::RESERVED_SLUGS, true)
            || DocPage::query()
                ->where('doc_product_id', $productId)
                ->where('slug', $slug)
                ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
                ->exists()
        ) {
            $slug = "{$base}-{$i}";
            $i++;
        }

        return $slug;
    }
}
