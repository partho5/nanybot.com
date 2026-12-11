<?php

use App\Models\DocPage;
use App\Models\DocProduct;
use App\Services\Docs\DocPageWriter;
use Illuminate\Database\Migrations\Migration;

/** The seeded "Sign up" page says "mobile app": the seeder leaves existing pages alone, so the wording moves here. */
return new class extends Migration
{
    public function up(): void
    {
        $page = DocProduct::query()->where('slug', 'nany-social')->first()?->pages()->where('slug', 'sign-up')->first();
        $old = 'phone app for Android';

        if (! $page instanceof DocPage || ! str_contains((string) $page->body, $old)) {
            return;
        }

        app(DocPageWriter::class)->save($page, [
            'doc_product_id' => $page->doc_product_id,
            'doc_category_id' => $page->doc_category_id,
            'body' => str_replace($old, 'mobile app', $page->body),
        ]);
    }

    public function down(): void {}
};
