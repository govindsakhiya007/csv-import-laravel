<?php

namespace App\DTOs\Import;

class ProductImportResultDTO
{
    public int $total = 0;

    public int $imported = 0;

    public int $updated = 0;

    public int $invalid = 0;

    public int $duplicates = 0;

    public int $failed = 0;

    public array $errors = [];

    /**
     * Create DTO.
     */
    public static function make(): self
    {
        return new self();
    }

    /**
     * Increment total rows.
     */
    public function incrementTotal(): void
    {
        $this->total++;
    }

    /**
     * Increment imported.
     */
    public function incrementImported(): void
    {
        $this->imported++;
    }

    /**
     * Increment updated.
     */
    public function incrementUpdated(): void
    {
        $this->updated++;
    }

    /**
     * Increment invalid.
     */
    public function incrementInvalid(): void
    {
        $this->invalid++;
    }

    /**
     * Increment duplicates.
     */
    public function incrementDuplicates(): void
    {
        $this->duplicates++;
    }

    /**
     * Increment failed.
     */
    public function incrementFailed(): void
    {
        $this->failed++;
    }

    /**
     * Add error.
     */
    public function addError(
        array $error
    ): void {

        $this->errors[] = $error;
    }

    /**
     * Summary array.
     */
    public function toArray(): array
    {
        return [

            'total' =>
                $this->total,

            'imported' =>
                $this->imported,

            'updated' =>
                $this->updated,

            'invalid' =>
                $this->invalid,

            'duplicates' =>
                $this->duplicates,

            'failed' =>
                $this->failed,
        ];
    }
}