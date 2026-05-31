<?php

namespace App\Enums;

enum ImportStatus: string
{
    case PENDING = 'pending';

    case PROCESSING = 'processing';

    case COMPLETED = 'completed';

    case FAILED = 'failed';

    /**
     * Human label.
     */
    public function label(): string
    {
        return match ($this) {

            self::PENDING =>
                'Pending',

            self::PROCESSING =>
                'Processing',

            self::COMPLETED =>
                'Completed',

            self::FAILED =>
                'Failed',
        };
    }

    /**
     * Is processing?
     */
    public function isProcessing(): bool
    {
        return $this ===
            self::PROCESSING;
    }

    /**
     * Is completed?
     */
    public function isCompleted(): bool
    {
        return $this ===
            self::COMPLETED;
    }

    /**
     * Is failed?
     */
    public function isFailed(): bool
    {
        return $this ===
            self::FAILED;
    }

    /**
     * Get enum values.
     */
    public static function values(): array
    {
        return array_column(
            self::cases(),
            'value'
        );
    }
}