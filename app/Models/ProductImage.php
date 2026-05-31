<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ProductImage extends Model
{
    use HasFactory;

    /**
     * Table.
     */
    protected $table = 'product_images';

    /**
     * Fillable.
     */
    protected $fillable = [
        'product_id',
        'image_id',
        'is_primary',
    ];

    /**
     * Casts.
     */
    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    /**
     * Product relation.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(
            Product::class
        );
    }

    /**
     * Image relation.
     */
    public function image(): BelongsTo
    {
        return $this->belongsTo(
            Image::class
        );
    }
}
