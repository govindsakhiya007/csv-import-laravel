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
        Schema::create('upload_chunks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('upload_id')
                ->constrained('uploads')
                ->cascadeOnDelete();

            // Chunk number
            $table->unsignedInteger('chunk_index');

            // Optional chunk checksum
            $table->string('checksum', 128)->nullable();

            // Stored file path
            $table->string('path');

            // Chunk size
            $table->unsignedBigInteger('size')->nullable();

            $table->timestamps();

            // Prevent duplicate chunk corruption
            $table->unique([
                'upload_id',
                'chunk_index'
            ]);

            // Fast resume queries
            $table->index('upload_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('upload_chunks');
    }
};
