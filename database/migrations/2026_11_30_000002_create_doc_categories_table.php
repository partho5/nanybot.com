<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doc_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('doc_product_id')->constrained('doc_products')->restrictOnDelete();
            $table->string('name');
            $table->string('slug');
            $table->string('description', 300)->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();

            $table->unique(['doc_product_id', 'slug']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doc_categories');
    }
};
