<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class UploadChunk extends Model
{
    use HasFactory;

    /**
     * Fillable.
     */
    protected $fillable = [
        'upload_id',
        'chunk_index',
        'checksum',
        'path',
        'size',
    ];

    /**
     * Casts.
     */
    protected function casts(): array
    {
        return [
            'chunk_index' => 'integer',
            'size' => 'integer',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    /**
     * Parent upload.
     */
    public function upload(): BelongsTo
    {
        return $this->belongsTo(
            Upload::class
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Query Scopes
    |--------------------------------------------------------------------------
    */

    /**
     * Find specific chunk.
     */
    public function scopeByChunk(
        Builder $query,
        int $uploadId,
        int $chunkIndex
    ): Builder {

        return $query->where(
            'upload_id',
            $uploadId
        )
        ->where(
            'chunk_index',
            $chunkIndex
        );
    }

    /**
     * Order chunks correctly.
     */
    public function scopeOrdered(
        Builder $query
    ): Builder {
        return $query->orderBy(
            'chunk_index'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers
    |--------------------------------------------------------------------------
    */

    /**
     * Check if chunk exists.
     */
    public static function existsFor(
        int $uploadId,
        int $chunkIndex
    ): bool {

        return self::query()
            ->byChunk(
                $uploadId,
                $chunkIndex
            )
            ->exists();
    }
}
