<?php

use App\Models\DocProduct;
use Illuminate\Database\Migrations\Migration;

/**
 * The docs product's "website" link (website_url) points to the product's own page: Face Branding to /face-branding/,
 * Nany Social to /nany-social/. A link an editor set to another address is left as it is.
 */
return new class extends Migration
{
    private const PAGES = ['face-branding' => '/face-branding/', 'nany-social' => '/nany-social/'];

    public function up(): void
    {
        foreach (self::PAGES as $slug => $path) {
            $product = DocProduct::query()->where('slug', $slug)->first();

            if ($product instanceof DocProduct && trim((string) $product->website_url) === '') {
                $product->update(['website_url' => $path]);
            }
        }
    }

    public function down(): void
    {
        foreach (self::PAGES as $slug => $path) {
            DocProduct::query()->where('slug', $slug)->where('website_url', $path)->update(['website_url' => null]);
        }
    }
};
