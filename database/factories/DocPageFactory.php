<?php

namespace Database\Factories;

use App\Enums\DocPageStatus;
use App\Models\DocCategory;
use App\Models\DocPage;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Inserts rows directly (no DocPageWriter), so body_html is only a basic copy
 * of body. Use DocPageWriter when processed HTML or TOC matter.
 *
 * @extends Factory<DocPage>
 */
class DocPageFactory extends Factory
{
    protected $model = DocPage::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        $title = rtrim(fake()->unique()->sentence(rand(3, 6)), '.');
        $body = '<p>'.implode('</p><p>', fake()->paragraphs(rand(2, 3))).'</p>';

        return [
            // Declared first: the product closure below reads the category this resolves to.
            'doc_category_id' => DocCategory::factory(),
            'doc_product_id' => fn (array $attributes) => DocCategory::query()
                ->findOrFail($attributes['doc_category_id'])
                ->doc_product_id,
            'title' => $title,
            'slug' => Str::slug($title).'-'.Str::lower(Str::random(5)),
            'lead' => null,
            'meta_description' => null,
            'body' => $body,
            'body_html' => $body,
            'toc' => [],
            'word_count' => str_word_count(strip_tags($body)),
            'status' => DocPageStatus::Draft,
            'show_on_home' => false,
            'position' => 0,
            'updated_by' => null,
            'published_at' => null,
        ];
    }

    public function published(): static
    {
        return $this->state(fn () => [
            'status' => DocPageStatus::Published,
            'published_at' => now()->subDay(),
        ]);
    }
}
