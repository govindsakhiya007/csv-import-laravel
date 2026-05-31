<?php

namespace App\Services\Import;

use Throwable;
use App\Models\ImportHistory;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use App\Enums\ImportStatus;
use App\Jobs\ProcessProductImportJob;
use Illuminate\Support\Str;

class ImportService
{
    /**
     * Initialize import.
     */
    public function import(
        UploadedFile $file
    ): ImportHistory {
        return DB::transaction(
            function () use ($file) {

                /*
                |--------------------------------------------------------------------------
                | Store CSV File
                |--------------------------------------------------------------------------
                */
                $storedPath =
                    $this->storeFile(
                        $file
                    );

                /*
                |--------------------------------------------------------------------------
                | Create Import History
                |--------------------------------------------------------------------------
                */
                $history =
                    ImportHistory::query()
                        ->create([
                            'import_uuid' =>  Str::uuid(),
                            'file_name' => $file->getClientOriginalName(),
                            'file_path' => $storedPath,
                            'status' => ImportStatus::PROCESSING,
                            'summary' => [
                                'total' => 0,
                                'imported' => 0,
                                'updated' => 0,
                                'invalid' => 0,
                                'duplicates' => 0,
                                'failed' => 0,
                            ],
                            'errors' => [],
                            'started_at' => now(),
                        ]);

                /*
                |--------------------------------------------------------------------------
                | Dispatch Queue
                |--------------------------------------------------------------------------
                */
                ProcessProductImportJob::dispatch(
                    $history->id
                );
                return $history;
            }
        );
    }

    /**
     * Store CSV safely.
     */
    private function storeFile(
        UploadedFile $file
    ): string {
        return $file->storeAs(
            'imports',
            $this->generateFilename(
                $file
            ),
            'local'
        );
    }

    /**
     * Generate unique file name.
     */
    private function generateFilename(
        UploadedFile $file
    ): string {
        return now()
            ->format(
                'YmdHis'
            )
            . '_'
            . Str::uuid()
            . '.'
            . $file
                ->getClientOriginalExtension();
    }
}