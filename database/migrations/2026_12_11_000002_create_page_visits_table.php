<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One row per public page visit. Everything we learn about the visit
     * (ip, country, user agent, source, path, ...) lives in one JSON object,
     * so a new field never needs a migration. Rows are never deleted.
     */
    public function up(): void
    {
        Schema::create('page_visits', function (Blueprint $table) {
            $table->id();
            $table->timestamp('visited_at')->index();
            $table->json('visit_details');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('page_visits');
    }
};
