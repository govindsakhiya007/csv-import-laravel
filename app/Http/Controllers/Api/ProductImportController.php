<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\BaseApiController;
use Illuminate\Http\Request;

use App\Models\ImportHistory;
use App\Services\Import\ImportService;
use App\Http\Requests\Api\Import\ImportProductsRequest;

class ProductImportController extends BaseApiController
{
    /**
     * Start product import.
     */
    public function store(
        ImportProductsRequest $request,
        ImportService $service
    ) {

        $history =
            $service->import(
                $request->file(
                    'file'
                )
            );

        return $this->acceptedResponse(
            data:$history,
            message: 'Import started successfully.'
        );
    }

    /**
     * Get import history by UUID.
     */
    public function show(
        string $uuid
    ) {

        $history =
            ImportHistory::query()
                ->where(
                    'import_uuid',
                    $uuid
                )
                ->firstOrFail();

        return $this->successResponse(
            data: $history
        );
    }
}
