<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The Files library: every image or document uploaded to Cloudinary, so
     * authors can reuse it. Files stay until someone deletes them here.
     */
    public function up(): void
    {
        Schema::create('media', function (Blueprint $table) {
            $table->id();
            // Cloudinary identity; raw files (documents) keep their extension in the public id.
            $table->string('public_id')->unique();
            $table->string('resource_type', 16)->default('image');
            $table->string('url', 2048);
            $table->string('format', 16)->nullable();
            $table->string('original_filename')->nullable();
            $table->unsignedBigInteger('bytes')->nullable();
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            // Default alt text, filled in when the image is picked for an article.
            $table->string('alt')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media');
    }
};
