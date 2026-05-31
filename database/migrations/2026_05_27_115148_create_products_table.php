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
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            // Unique key for CSV upsert
            $table->string('sku', 100)->unique();
            $table->string('name');
            $table->text('description')
                ->nullable();
            $table->decimal('price', 12, 2)
                ->default(0);

            // CSV image linking
            $table->string('image_name')
                ->nullable()
                ->index();

            // Primary image reference
            $table->foreignId('primary_image_id')
                ->nullable()
                ->constrained('images')
                ->nullOnDelete();

            $table->timestamps();

            // Query optimization
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
