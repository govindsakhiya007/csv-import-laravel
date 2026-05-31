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
        Schema::create('uploads', function (Blueprint $table) {
            $table->id();
            // Public tracking UUID
            $table->uuid('upload_uuid')->unique();

            // File metadata
            $table->string('original_name');
            $table->string('file_name');
            $table->string('mime_type')->nullable();
            $table->unsignedBigInteger('size');

            // Upload tracking
            $table->unsignedInteger('total_chunks');
            $table->unsignedInteger('uploaded_chunks')->default(0);

            // SHA256 checksum
            $table->string('checksum', 128);

            // Final merged file path
            $table->string('path')->nullable();

            // Upload state
            $table->string('status')->default('pending');

            // Resume support
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            // Performance indexes
            $table->index('status');
            $table->index('checksum');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('uploads');
    }
};
