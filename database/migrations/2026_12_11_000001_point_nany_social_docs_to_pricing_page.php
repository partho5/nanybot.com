<?php

use App\Models\DocPage;
use App\Models\DocProduct;
use App\Services\Docs\DocPageWriter;
use Illuminate\Database\Migrations\Migration;

/** The seeded "How videos are counted" page links to the pricing page: the seeder leaves existing pages alone. */
return new class extends Migration
{
    public function up(): void
    {
        $page = DocProduct::query()->where('slug', 'nany-social')->first()?->pages()->where('slug', 'how-videos-are-counted')->first();
        $old = '/nany-social/#prices';

        if (! $page instanceof DocPage || ! str_contains((string) $page->body, $old)) {
            return;
        }

        app(DocPageWriter::class)->save($page, [
            'doc_product_id' => $page->doc_product_id,
            'doc_category_id' => $page->doc_category_id,
            'body' => str_replace($old, '/nany-social/pricing', $page->body),
        ]);
    }

    public function down(): void {}
};
