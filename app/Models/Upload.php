<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Factories\HasFactory;

use App\Enums\UploadStatus;

class Upload extends Model
{
    use HasFactory;

    /**
     * Fillable
     */
    protected $fillable = [
        'upload_uuid',
        'original_name',
        'file_name',
        'mime_type',
        'size',
        'total_chunks',
        'uploaded_chunks',
        'checksum',
        'path',
        'status',
        'completed_at',
    ];

    /**
     * Attribute casting
     */
    protected function casts(): array
    {
        return [
            'size' => 'integer',
            'total_chunks' => 'integer',
            'uploaded_chunks' => 'integer',
            'completed_at' => 'datetime',
            'status' => UploadStatus::class,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    /**
     * Upload chunks
     */
    public function chunks(): HasMany
    {
        return $this->hasMany(
            UploadChunk::class
        );
    }

    /**
     * Generated image
     */
    public function image(): HasOne
    {
        return $this->hasOne(
            Image::class
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Query Scopes
    |--------------------------------------------------------------------------
    */

    /**
     * Find upload by UUID.
     */
    public function scopeByUuid(
        Builder $query,
        string $uuid
    ): Builder {
        return $query->where(
            'upload_uuid',
            $uuid
        );
    }

    /**
     * Completed uploads.
     */
    public function scopeCompleted(
        Builder $query
    ): Builder {
        return $query->where(
            'status',
            UploadStatus::COMPLETED
        );
    }

    /**
     * Pending uploads.
     */
    public function scopePending(
        Builder $query
    ): Builder {
        return $query->whereIn(
            'status',
            [
                UploadStatus::PENDING,
                UploadStatus::UPLOADING,
            ]
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Upload Helpers
    |--------------------------------------------------------------------------
    */

    /**
     * Check for upload completed
     */
    public function isCompleted(): bool
    {
        return $this->status ===
            UploadStatus::COMPLETED;
    }

    /**
     * Check for upload failed
     */
    public function isFailed(): bool
    {
        return $this->status ===
            UploadStatus::FAILED;
    }

    /**
     * Check if upload can be finalized (all chunks uploaded and not completed yet).
     */
    public function canFinalize(): bool
    {
        return
            $this->uploaded_chunks >=
            $this->total_chunks
            &&
            ! $this->isCompleted();
    }

    /**
     * Upload progress percentage
     */
    public function getProgressPercentage(): float
    {
        if ($this->total_chunks === 0) {
            return 0;
        }

        return round(
            (
                $this->uploaded_chunks
                / $this->total_chunks
            ) * 100,
            2
        );
    }

    /**
     * Missing chunk indexes.
     */
    public function getMissingChunks(): array
    {
        $uploaded = $this->chunks()
            ->pluck('chunk_index')
            ->toArray();

        return array_values(
            array_diff(
                range(
                    0,
                    $this->total_chunks - 1
                ),
                $uploaded
            )
        );
    }

    /**
     * Uploaded chunk indexes.
     */
    public function getUploadedChunks(): array
    {
        return $this->chunks()
            ->pluck('chunk_index')
            ->toArray();
    }

    /**
     *  Mark upload completed.
     */
    public function markCompleted(
        string $path
    ): void {

        $this->update([
            'status' => UploadStatus::COMPLETED,
            'path' => $path,
            'completed_at' => now(),
        ]);
    }

    /**
     *  Mark upload failed.
     */
    public function markFailed(): void
    {
        $this->update([
            'status' => UploadStatus::FAILED,
        ]);
    }

    /**
     *  Mark upload as uploading (if it was pending).
     */
    public function markUploading(): void
    {
        if (
            $this->status ===
            UploadStatus::PENDING
        ) {
            $this->update([
                'status' => UploadStatus::UPLOADING,
            ]);
        }
    }
}
