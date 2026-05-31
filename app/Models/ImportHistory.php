<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;

use App\Enums\ImportStatus;

class ImportHistory extends Model
{
     use HasFactory;

    /**
     * Fillable fields.
     */
    protected $fillable = [
        'import_uuid',
        'file_name',
        'file_path',
        'status',
        'total_rows',
        'imported_rows',
        'updated_rows',
        'invalid_rows',
        'duplicate_rows',
        'failed_rows',
        'errors',
        'started_at',
        'completed_at',
    ];

    /**
     * Attribute casts.
     */
    protected function casts(): array
    {
        return [
            'errors' => 'array',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'status' => ImportStatus::class,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Query Scopes
    |--------------------------------------------------------------------------
    */

    /**
     * Find by UUID.
     */
    public function scopeByUuid(
        Builder $query,
        string $uuid
    ): Builder {
        return $query->where(
            'import_uuid',
            $uuid
        );
    }

    /**
     * Completed imports.
     */
    public function scopeCompleted(
        Builder $query
    ): Builder {
        return $query->where(
            'status',
            ImportStatus::COMPLETED
        );
    }

    /**
     * Failed imports.
     */
    public function scopeFailed(
        Builder $query
    ): Builder {
        return $query->where(
            'status',
            ImportStatus::FAILED
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Status Helpers
    |--------------------------------------------------------------------------
    */

    /**
     * Mark processing.
     */
    public function markProcessing(): void
    {
        $this->update([
            'status' => ImportStatus::PROCESSING,
            'started_at' => now(),
        ]);
    }

    /**
     * Mark completed.
     */
    public function markCompleted(): void
    {
        $this->update([
            'status' => ImportStatus::COMPLETED,
            'completed_at' => now(),
        ]);
    }

    /**
     * Mark failed.
     */
    public function markFailed(
        ?array $errors = null
    ): void {

        $payload = [
            'status' => ImportStatus::FAILED,
            'completed_at' => now(),
        ];

        if ($errors) {
            $payload['errors'] = $errors;
        }

        $this->update($payload);
    }

    /*
    |--------------------------------------------------------------------------
    | Result Summary Helpers
    |--------------------------------------------------------------------------
    */

    /**
     * Increment imported count.
     */
    public function incrementImported(
        int $count = 1
    ): void {
        $this->increment(
            'imported_rows',
            $count
        );
    }

    /**
     * Increment updated count.
     */
    public function incrementUpdated(
        int $count = 1
    ): void {
        $this->increment(
            'updated_rows',
            $count
        );
    }

    /**
     * Increment invalid count.
     */
    public function incrementInvalid(
        int $count = 1
    ): void {
        $this->increment(
            'invalid_rows',
            $count
        );
    }

    /**
     * Increment duplicate count.
     */
    public function incrementDuplicate(
        int $count = 1
    ): void {
        $this->increment(
            'duplicate_rows',
            $count
        );
    }

    /**
     * Increment failed count.
     */
    public function incrementFailed(
        int $count = 1
    ): void {
        $this->increment(
            'failed_rows',
            $count
        );
    }

    /**
     * Store row error.
     */
    public function addError(
        int $row,
        string $message
    ): void {

        $errors = $this->errors ?? [];

        $errors[] = [
            'row' => $row,
            'message' => $message,
        ];

        $this->update([
            'errors' => $errors
        ]);
    }

    /**
     * Get result summary.
     */
    public function getSummary(): array
    {
        return [
            'total' => $this->total_rows,
            'imported' => $this->imported_rows,
            'updated' => $this->updated_rows,
            'invalid' => $this->invalid_rows,
            'duplicates' => $this->duplicate_rows,
            'failed' => $this->failed_rows,
        ];
    }

    /**
     * Import duration.
     */
    public function getDuration(): ?int
    {
        if (
            ! $this->started_at
            || ! $this->completed_at
        ) {
            return null;
        }

        return $this->started_at
            ->diffInSeconds(
                $this->completed_at
            );
    }

    /**
     * Is completed?
     */
    public function isCompleted(): bool
    {
        return $this->status ===
            ImportStatus::COMPLETED;
    }

    /**
     * Is failed?
     */
    public function isFailed(): bool
    {
        return $this->status ===
            ImportStatus::FAILED;
    }
}
