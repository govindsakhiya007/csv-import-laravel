<?php

namespace App\Services\Import;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

use App\Models\Product;
use App\Enums\ImportStatus;
use App\Models\ImportHistory;
use App\Models\Image;
use App\DTOs\Import\ProductImportResultDTO;

use Throwable;

class ProductImportService
{
    /**
     * Chunk size for import.
     */
    private const CHUNK_SIZE = 1000;

    /**
     * Max stored errors.
     */
    private const MAX_ERRORS = 500;

    /**
     * Track processed SKUs across
     * entire import.
     */
    private array $seenSkus = [];

    public function __construct(
        private readonly CsvReaderService $csvReader
    ) {
    }

    /**
     * Main import entry point.
     */
    public function import(
        ImportHistory $history
    ): void {

        try {

            $result =
                ProductImportResultDTO::make();

            $path = storage_path(
                'app/private/' .
                $history->file_path
            );

            $this->processChunks(
                path: $path,
                history: $history,
                result: $result
            );

            $this->markCompleted(
                history: $history,
                result: $result
            );

        } catch (Throwable $exception) {

            report($exception);

            $this->markFailed(
                history: $history,
                exception: $exception
            );
        }
    }

    /**
     * Process CSV chunks.
     */
    private function processChunks(
        string $path,
        ImportHistory $history,
        ProductImportResultDTO $result
    ): void {

        $chunks =
            $this->csvReader->chunk(
                $path,
                self::CHUNK_SIZE
            );

        foreach ($chunks as $chunk) {

            $this->processChunk(
                rows: $chunk->values(),
                history: $history,
                result: $result
            );
        }
    }

    /**
     * Process one chunk.
     */
    private function processChunk(
        iterable $rows,
        ImportHistory $history,
        ProductImportResultDTO $result
    ): void {

        $validRows = [];

        foreach ($rows as $index => $row) {

            /*
            |--------------------------------------------------------------------------
            | Total Row Counter
            |--------------------------------------------------------------------------
            */

            $result->incrementTotal();

            /*
            |--------------------------------------------------------------------------
            | Row Validation
            |--------------------------------------------------------------------------
            */

            $validation =
                $this->validateRow($row);

            if (! $validation['valid']) {

                $result
                    ->incrementInvalid();

                $this->storeValidationError(
                    result: $result,
                    rowNumber: $index + 1,
                    errors:
                        $validation['errors']
                );

                continue;
            }

            /*
            |--------------------------------------------------------------------------
            | Normalize SKU
            |--------------------------------------------------------------------------
            */

            $sku =
                $this->normalizeSku(
                    $row['sku']
                );

            /*
            |--------------------------------------------------------------------------
            | Duplicate SKU Check
            |--------------------------------------------------------------------------
            */

            if (
                $this->isDuplicateSku(
                    $sku
                )
            ) {

                $result
                    ->incrementDuplicates();

                $this->storeError(
                    result: $result,
                    rowNumber:
                        $index + 1,
                    message:
                        sprintf(
                            'Duplicate SKU [%s] found in CSV.',
                            $sku
                        )
                );

                continue;
            }

            /*
            |--------------------------------------------------------------------------
            | Mark SKU Processed
            |--------------------------------------------------------------------------
            */

            $this->markSkuAsSeen(
                $sku
            );

            /*
            |--------------------------------------------------------------------------
            | Normalize Row
            |--------------------------------------------------------------------------
            */

            $validRows[] =
                $this->transformRow(
                    $row
                );
        }

        /*
        |--------------------------------------------------------------------------
        | Bulk Upsert
        |--------------------------------------------------------------------------
        */

        if (! empty($validRows)) {

            $this->upsertChunk(
                rows: $validRows,
                history: $history,
                result: $result
            );
        }
    }

    /**
     * Validate CSV row.
     */
    private function validateRow(
        array $row
    ): array {

        $validator =
            Validator::make(
                $row,
                [

                    'sku' => [
                        'required',
                        'string',
                        'max:100',
                    ],

                    'name' => [
                        'required',
                        'string',
                        'max:255',
                    ],

                    'description' => [
                        'nullable',
                        'string',
                    ],

                    'price' => [
                        'required',
                        'numeric',
                        'min:0',
                    ],

                    'image_name' => [
                        'nullable',
                        'string',
                        'max:255',
                    ],
                ]
            );

        return [

            'valid' =>
                ! $validator->fails(),

            'errors' =>
                $validator
                    ->errors()
                    ->all(),
        ];
    }

    /**
     * Normalize CSV row.
     */
    private function transformRow(
        array $row
    ): array {

        return [

            'sku' => $this
                ->normalizeSku(
                    $row['sku']
                ),

            'name' => trim(
                $row['name']
            ),

            'description' =>
                ! empty(
                    $row['description']
                )
                ? trim(
                    $row['description']
                )
                : null,

            'price' =>
                (float)
                $row['price'],

            'image_name' =>
                ! empty(
                    $row['image_name']
                )
                ? trim(
                    $row['image_name']
                )
                : null,

            'created_at' =>
                now(),

            'updated_at' =>
                now(),
        ];
    }

    /**
     * Normalize SKU.
     */
    private function normalizeSku(
        string $sku
    ): string {

        return strtoupper(
            trim($sku)
        );
    }

    /**
     * Check duplicate SKU.
     */
    private function isDuplicateSku(
        string $sku
    ): bool {

        return isset(
            $this->seenSkus[$sku]
        );
    }

    /**
     * Mark SKU processed.
     */
    private function markSkuAsSeen(
        string $sku
    ): void {

        $this->seenSkus[
            $sku
        ] = true;
    }

    /**
     * Store validation errors.
     */
    private function storeValidationError(
        ProductImportResultDTO $result,
        int $rowNumber,
        array $errors
    ): void {

        if (
            count(
                $result->errors
            ) >= self::MAX_ERRORS
        ) {
            return;
        }

        $result->errors[] = [

            'row' =>
                $rowNumber,

            'message' =>
                implode(
                    ', ',
                    $errors
                ),
        ];
    }

    /**
     * Store generic error.
     */
    private function storeError(
        ProductImportResultDTO $result,
        int $rowNumber,
        string $message
    ): void {

        if (
            count(
                $result->errors
            ) >= self::MAX_ERRORS
        ) {
            return;
        }

        $result->errors[] = [

            'row' =>
                $rowNumber,

            'message' =>
                $message,
        ];
    }

        /**
     * Bulk upsert chunk.
     */
    private function upsertChunk(
        array $rows,
        ImportHistory $history,
        ProductImportResultDTO $result
    ): void {

        DB::transaction(
            function () use (
                $rows,
                $history,
                $result
            ) {

                /*
                |--------------------------------------------------------------------------
                | Extract SKUs
                |--------------------------------------------------------------------------
                */

                $skus = array_map(
                    fn ($row) =>
                        $this->normalizeSku(
                            $row['sku']
                        ),
                    $rows
                );

                /*
                |--------------------------------------------------------------------------
                | Load Existing Products
                |--------------------------------------------------------------------------
                */

                $existingProducts =
                    Product::query()
                        ->whereIn(
                            'sku',
                            $skus
                        )
                        ->pluck(
                            'id',
                            'sku'
                        )
                        ->toArray();

                /*
                |--------------------------------------------------------------------------
                | Count Imported / Updated
                |--------------------------------------------------------------------------
                */

                foreach (
                    $rows as $row
                ) {

                    $sku =
                        $this->normalizeSku(
                            $row['sku']
                        );

                    if (
                        isset(
                            $existingProducts[
                                $sku
                            ]
                        )
                    ) {

                        $result
                            ->incrementUpdated();

                        continue;
                    }

                    $result
                        ->incrementImported();
                }

                /*
                |--------------------------------------------------------------------------
                | Bulk Upsert
                |--------------------------------------------------------------------------
                */

                Product::query()
                    ->upsert(

                        values:
                            $rows,

                        uniqueBy: [
                            'sku',
                        ],

                        update: [

                            'name',

                            'description',

                            'price',

                            'image_name',

                            'updated_at',
                        ]
                    );

                /*
                |--------------------------------------------------------------------------
                | Attach Images
                |--------------------------------------------------------------------------
                */

                $this->attachImages(
                    rows: $rows,
                    result:
                        $result
                );
            }
        );
    }

    /**
     * Attach CSV images.
     */
    private function attachImages(
        array $rows,
        ProductImportResultDTO $result
    ): void {

        /*
        |--------------------------------------------------------------------------
        | Collect Image Names
        |--------------------------------------------------------------------------
        */

        $imageNames = collect(
            $rows
        )
        ->pluck(
            'image_name'
        )
        ->filter()
        ->map(
            fn ($name) =>
                strtolower(
                    trim($name)
                )
        )
        ->unique()
        ->values();

        if (
            $imageNames->isEmpty()
        ) {
            return;
        }

        /*
        |--------------------------------------------------------------------------
        | Preload Images
        |--------------------------------------------------------------------------
        */

        $images =
            Image::query()
                ->whereIn(
                    DB::raw(
                        'LOWER(original_name)'
                    ),
                    $imageNames
                )
                ->get()
                ->keyBy(
                    fn ($image) =>
                        strtolower(
                            trim(
                                $image
                                    ->original_name
                            )
                        )
                );

        /*
        |--------------------------------------------------------------------------
        | Preload Products
        |--------------------------------------------------------------------------
        */

        $products =
            Product::query()
                ->with('images')
                ->whereIn(
                    'sku',
                    array_map(
                        fn ($row) =>
                            $this
                            ->normalizeSku(
                                $row['sku']
                            ),
                        $rows
                    )
                )
                ->get()
                ->keyBy('sku');

        /*
        |--------------------------------------------------------------------------
        | Attach Image
        |--------------------------------------------------------------------------
        */

        foreach (
            $rows as $row
        ) {

            if (
                empty(
                    $row[
                        'image_name'
                    ]
                )
            ) {
                continue;
            }

            $sku =
                $this->normalizeSku(
                    $row['sku']
                );

            $imageName =
                strtolower(
                    trim(
                        $row[
                            'image_name'
                        ]
                    )
                );

            $product =
                $products[
                    $sku
                ] ?? null;

            $image =
                $images[
                    $imageName
                ] ?? null;

            /*
            |--------------------------------------------------------------------------
            | Missing image
            |--------------------------------------------------------------------------
            */

            if (
                ! $product
                || ! $image
            ) {

                $this->storeError(
                    result:
                        $result,

                    rowNumber: 0,

                    message:
                        sprintf(
                            'Image [%s] not found for SKU [%s].',
                            $imageName,
                            $sku
                        )
                );

                continue;
            }

            $this->attachPrimaryImage(
                product:
                    $product,

                image:
                    $image
            );
        }
    }

    /**
     * Attach primary image.
     */
    private function attachPrimaryImage(
        Product $product,
        Image $image
    ): void {

        /*
        |--------------------------------------------------------------------------
        | No-op Reattach
        |--------------------------------------------------------------------------
        */

        if (
            (int)
            $product
                ->primary_image_id
            ===
            (int)
            $image->id
        ) {
            return;
        }

        DB::transaction(
            function () use (
                $product,
                $image
            ) {

                /*
                |--------------------------------------------------------------------------
                | Remove Existing Primary
                |--------------------------------------------------------------------------
                */

                DB::table(
                    'product_images'
                )
                ->where(
                    'product_id',
                    $product->id
                )
                ->update([
                    'is_primary'
                        => false,
                ]);

                /*
                |--------------------------------------------------------------------------
                | Attach Idempotently
                |--------------------------------------------------------------------------
                */

                $product->images()
                    ->syncWithoutDetaching([

                        $image->id => [

                            'is_primary'
                                => true,
                        ],
                    ]);

                /*
                |--------------------------------------------------------------------------
                | Update Existing Pivot
                |--------------------------------------------------------------------------
                */

                $product->images()
                    ->updateExistingPivot(
                        $image->id,
                        [
                            'is_primary'
                                => true,
                        ]
                    );

                /*
                |--------------------------------------------------------------------------
                | Fast FK
                |--------------------------------------------------------------------------
                */

                $product->update([

                    'primary_image_id'
                        => $image->id,
                ]);
            }
        );
    }

    /**
     * Mark import completed.
     */
    private function markCompleted(
        ImportHistory $history,
        ProductImportResultDTO $result
    ): void {

        $history->update([

            'status' =>
                ImportStatus::COMPLETED,

            'summary' =>
                $result->toArray(),

            'errors' =>
                $result->errors,

            'completed_at' =>
                now(),
        ]);
    }

    /**
     * Mark import failed.
     */
    private function markFailed(
        ImportHistory $history,
        Throwable $exception
    ): void {

        $history->update([

            'status' =>
                ImportStatus::FAILED,

            'completed_at' =>
                now(),

            'errors' => [[

                'message' =>
                    $exception
                        ->getMessage(),
            ]],
        ]);
    }
}