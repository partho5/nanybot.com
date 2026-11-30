<?php

use App\Enums\DocPageStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doc_pages', function (Blueprint $table) {
            $table->id();
            // Denormalised from the category (kept in step by DocPageWriter) so the unique key stays simple.
            $table->foreignId('doc_product_id')->constrained('doc_products')->restrictOnDelete();
            $table->foreignId('doc_category_id')->constrained('doc_categories')->restrictOnDelete();
            $table->string('title');
            $table->string('slug');
            $table->string('lead', 300)->nullable();
            $table->string('meta_description', 200)->nullable();
            // Raw editor HTML (source of truth) and the processed, render-ready HTML.
            $table->longText('body');
            $table->longText('body_html');
            $table->json('toc');
            $table->unsignedInteger('word_count')->default(0);
            $table->string('status')->default(DocPageStatus::Draft->value);
            $table->boolean('show_on_home')->default(false);
            $table->unsignedInteger('position')->default(0);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->unique(['doc_product_id', 'slug']);
            $table->index(['doc_product_id', 'status']);
        });

        DB::statement("
            ALTER TABLE doc_pages
            ADD COLUMN search_vector tsvector
            GENERATED ALWAYS AS (
                setweight(to_tsvector('english', coalesce(title, '')), 'A') ||
                setweight(to_tsvector('english', coalesce(lead, '')), 'B') ||
                setweight(to_tsvector('english', coalesce(regexp_replace(body_html, '<[^>]+>', ' ', 'g'), '')), 'C')
            ) STORED
        ");
        DB::statement('CREATE INDEX doc_pages_search_vector_gin ON doc_pages USING gin(search_vector)');
    }

    public function down(): void
    {
        Schema::dropIfExists('doc_pages');
    }
};
