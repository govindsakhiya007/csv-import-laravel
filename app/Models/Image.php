<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Image extends Model
{
    use HasFactory;

    /**
     * Fillable fields.
     */
    protected $fillable = [
        'upload_id',
        'original_name',
        'original_path',
        'path_256',
        'path_512',
        'path_1024',
        'checksum',
        'width',
        'height',
        'mime_type',
        'size',
    ];

    /**
     * Casts.
     */
    protected function casts(): array
    {
        return [
            'width' => 'integer',
            'height' => 'integer',
            'size' => 'integer',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    /**
     * Upload image
     */
    public function upload(): BelongsTo
    {
        return $this->belongsTo(
            Upload::class
        );
    }

    /**
     * Products
     */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(
            Product::class,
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
     * By checksum.
     */
    public function scopeByChecksum(
        Builder $query,
        string $checksum
    ): Builder {
        return $query->where(
            'checksum',
            $checksum
        );
    }

    /**
     * By file name.
     */
    public function scopeByOriginalName(
        Builder $query,
        string $fileName
    ): Builder {
        return $query->where(
            'original_name',
            $fileName
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers
    |--------------------------------------------------------------------------
    */

    /**
     * Get variant URL.
     */
    public function getVariantUrl(
        int $size
    ): ?string {

        return match ($size) {

            256 => asset(
                'storage/' .
                $this->path_256
            ),

            512 => asset(
                'storage/' .
                $this->path_512
            ),

            1024 => asset(
                'storage/' .
                $this->path_1024
            ),

            default => null,
        };
    }

    /**
     * Has variants generated?
     */
    public function hasVariants(): bool
    {
        return
            filled($this->path_256)
            && filled($this->path_512)
            && filled($this->path_1024);
    }
}
