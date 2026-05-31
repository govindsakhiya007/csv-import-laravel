<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

use App\Enums\ImportStatus;
use App\Models\ImportHistory;
use App\Services\Import\ProductImportService;

use Throwable;

class ProcessProductImportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Max retries.
     */
    public int $tries = 3;

    /**
     * Retry delay.
     */
    public array $backoff = [
        30,
        60,
        120,
    ];

    /**
     * Job timeout.
     */
    public int $timeout = 3600;

    /**
     * Fail permanently after.
     */
    public int $maxExceptions = 3;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public readonly int
        $importHistoryId
    ) { }

    /**
     * Prevent concurrent execution.
     */
    public function middleware(): array
    {
        return [
            new WithoutOverlapping(
                'product-import-'
                . $this->importHistoryId
            ),
        ];
    }

    /**
     * Execute the job.
     */
    public function handle(ProductImportService $service): void
    {
        /*
        |--------------------------------------------------------------------------
        | Load Import
        |--------------------------------------------------------------------------
        */
        $history =
            ImportHistory::query()
                ->lockForUpdate()
                ->find(
                    $this
                    ->importHistoryId
                );

        if (! $history) {
            return;
        }

        /*
        |--------------------------------------------------------------------------
        | Prevent Reprocessing
        |--------------------------------------------------------------------------
        */
        if (
            in_array(
                $history->status,
                [
                    ImportStatus::COMPLETED,
                    ImportStatus::FAILED,
                ]
            )
        ) {
            return;
        }

        /*
        |--------------------------------------------------------------------------
        | Process Import
        |--------------------------------------------------------------------------
        */
        $service->import(
            $history
        );
    }

    /**
     * Handle permanent failure.
     */
    public function failed(
        ?Throwable $exception
    ): void {
        $history =
            ImportHistory::query()
                ->find(
                    $this
                    ->importHistoryId
                );

        if (! $history) {
            return;
        }

        $history->update([
            'status' =>ImportStatus::FAILED,
            'completed_at' =>now(),
            'errors' => [[
                'message' =>$exception?->getMessage() ?? 'Import job failed.',
            ]],
        ]);
    }
}