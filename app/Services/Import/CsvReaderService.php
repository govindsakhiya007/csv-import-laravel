<?php

namespace App\Services\Import;

use Illuminate\Support\LazyCollection;
use App\Exceptions\InvalidCsvException;
use App\Support\Csv\ProductCsvColumns;

use SplFileObject;
use RuntimeException;

class CsvReaderService
{
    private const CHUNK_SIZE = 1000;

    /**
     * Read CSV lazily.
     */
    public function read(
        string $path
    ): LazyCollection {

        if (! file_exists($path)) {
            throw new RuntimeException(
                'CSV file not found.'
            );
        }

        return LazyCollection::make(
            function () use ($path) {
                $file = new SplFileObject(
                    $path
                );

                $file->setFlags(
                    SplFileObject::READ_CSV
                    | SplFileObject::SKIP_EMPTY
                    | SplFileObject::DROP_NEW_LINE
                );

                $headers = null;

                foreach (
                    $file as $index => $row
                ) {

                    /*
                    |--------------------------------------------------------------------------
                    | Ignore Empty Rows
                    |--------------------------------------------------------------------------
                    */
                    if (
                        $this->isEmptyRow(
                            $row
                        )
                    ) {
                        continue;
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | First Row = Headers
                    |--------------------------------------------------------------------------
                    */

                    if (
                        $headers === null
                    ) {
                        $headers =
                            $this
                            ->normalizeHeaders(
                                $row
                            );
                        $this
                            ->validateHeaders(
                                $headers
                            );
                        continue;
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | UTF-8 Safe Row
                    |--------------------------------------------------------------------------
                    */
                    $row =
                        $this->sanitizeRow(
                            $row
                        );

                    /*
                    |--------------------------------------------------------------------------
                    | Combine Header + Values
                    |--------------------------------------------------------------------------
                    */
                    yield $index => array_combine(
                        $headers,
                        array_pad(
                            $row,
                            count(
                                $headers
                            ),
                            null
                        )
                    );
                }
            }
        );
    }

    /**
     * Return chunked rows.
     */
    public function chunk(
        string $path,
        int $size =
            self::CHUNK_SIZE
    ): LazyCollection {
        return $this
            ->read($path)
            ->chunk($size);
    }

    /**
     * Validate CSV headers.
     */
    private function validateHeaders(
        array $headers
    ): void {
        $missing = array_diff(
            ProductCsvColumns::REQUIRED,
            $headers
        );

        if (! empty($missing)) {
            throw new InvalidCsvException(
                'Missing required headers: '
                . implode(
                    ', ',
                    $missing
                )
            );
        }
    }

    /**
     * Normalize headers.
     */
    private function normalizeHeaders(
        array $headers
    ): array {
        return array_map(
            function (
                ?string $header
            ) {
                return strtolower(
                    trim(
                        $header ?? ''
                    )
                );
            },
            $headers
        );
    }

    /**
     * UTF-8 safety.
     */
    private function sanitizeRow(
        array $row
    ): array {
        return array_map(
            function (
                mixed $value
            ) {
                if (
                    ! is_string(
                        $value
                    )
                ) {
                    return $value;
                }
                return mb_convert_encoding(
                    trim($value),
                    'UTF-8',
                    'UTF-8'
                );
            },
            $row
        );
    }

    /**
     * Ignore blank rows.
     */
    private function isEmptyRow(
        array|false $row
    ): bool {
        if ($row === false) {
            return true;
        }

        return empty(
            array_filter(
                $row,
                fn ($value) =>
                    $value !== null
                    && trim(
                        (string) $value
                    ) !== ''
            )
        );
    }
}