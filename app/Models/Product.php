<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Product extends Model
{
    use HasFactory;

    /**
     * Mass assignable fields.
     */
    protected $fillable = [
        'sku',
        'name',
        'description',
        'price',
        'image_name',
        'primary_image_id',
    ];

    /**
     * Attribute casting.
     */
    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    /**
     * Primary image.
     */
    public function primaryImage(): BelongsTo
    {
        return $this->belongsTo(
            Image::class,
            'primary_image_id'
        );
    }

    /**
     * All product images.
     */
    public function images(): BelongsToMany
    {
        return $this->belongsToMany(
            Image::class,
            'product_images'
        )
        ->withPivot('is_primary')
        ->withTimestamps();
    }

    /*
    |--------------------------------------------------------------------------
    | Query Scopes
    |--------------------------------------------------------------------------
    */

    /**
     * Find by SKU.
     */
    public function scopeBySku(
        Builder $query,
        string $sku
    ): Builder {
        return $query->where('sku', $sku);
    }

    /**
     * Products with image.
     */
    public function scopeWithImage(
        Builder $query
    ): Builder {
        return $query->whereNotNull(
            'primary_image_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Helper Methods
    |--------------------------------------------------------------------------
    */

    /**
     * Attach images.
     */
    public function attachImage(
        int $imageId,
        bool $isPrimary = false
    ): void {

        $this->images()->syncWithoutDetaching([
            $imageId => [
                'is_primary' => $isPrimary
            ]
        ]);

        if (
            $isPrimary &&
            $this->primary_image_id !== $imageId
        ) {
            $this->update([
                'primary_image_id' => $imageId
            ]);
        }
    }

    /**
     * Check that product has image.
     */
    public function hasImage(): bool
    {
        return ! is_null(
            $this->primary_image_id
        );
    }
}
