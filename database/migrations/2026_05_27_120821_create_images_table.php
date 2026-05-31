<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('images', function (Blueprint $table) {
            $table->id();
            // Upload relation
            $table->foreignId('upload_id')
                ->nullable()
                ->constrained('uploads')
                ->nullOnDelete();

            // Original uploaded file
            $table->string('original_name')->index();
            $table->string('original_path');

            // Generated variants
            $table->string('path_256')->nullable();
            $table->string('path_512')->nullable();
            $table->string('path_1024')->nullable();

            // Checksum for duplicate detection
            $table->string('checksum', 128)->index();

            // Metadata
            $table->integer('width')->nullable();
            $table->integer('height')->nullable();
            $table->string('mime_type')->nullable();
            $table->unsignedBigInteger('size')->nullable();
            $table->timestamps();

            // Fast image lookup
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('images');
    }
};
