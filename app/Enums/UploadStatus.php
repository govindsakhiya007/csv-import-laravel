<?php

namespace App\Enums;

enum UploadStatus: string
{
    case PENDING = 'pending';

    case UPLOADING = 'uploading';

    case PROCESSING = 'processing';

    case COMPLETED = 'completed';

    case FAILED = 'failed';

    /**
     * Get label.
     */
    public function label(): string
    {
        return match ($this) {

            self::PENDING =>
                'Pending',

            self::UPLOADING =>
                'Uploading',

            self::PROCESSING =>
                'Processing',

            self::COMPLETED =>
                'Completed',

            self::FAILED =>
                'Failed',
        };
    }

    /**
     * Check completed.
     */
    public function isCompleted(): bool
    {
        return $this ===
            self::COMPLETED;
    }

    /**
     * Check failed.
     */
    public function isFailed(): bool
    {
        return $this ===
            self::FAILED;
    }

    /**
     * Upload active?
     */
    public function isActive(): bool
    {
        return in_array(
            $this,
            [
                self::PENDING,
                self::UPLOADING,
            ]
        );
    }

    /**
     * Get all values.
     */
    public static function values(): array
    {
        return array_column(
            self::cases(),
            'value'
        );
    }
}