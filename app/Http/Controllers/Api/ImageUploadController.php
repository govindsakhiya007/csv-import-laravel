<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\BaseApiController;
use Illuminate\Http\Request;

use App\Http\Requests\Upload\InitUploadRequest;
use App\Http\Requests\Upload\ChunkUploadRequest;
use App\Http\Requests\Upload\CompleteUploadRequest;
use App\Http\Resources\UploadResource;
use App\Services\Upload\UploadService;

class ImageUploadController extends BaseApiController
{
    /**
     * Init upload.
     */
    public function init(
        InitUploadRequest $request,
        UploadService $service
    ) {
        $upload =
            $service->init(
                $request->validated()
            );

        return $this->acceptedResponse(
            data:
                new UploadResource(
                    $upload
                ),
            message: 'Upload initialized.'
        );
    }

    /**
     * Upload chunk.
     */
    public function uploadChunk(
        ChunkUploadRequest $request,
        UploadService $service
    ) {
        $service->uploadChunk(
            $request->validated(),
            $request->file('chunk')
        );

        return $this->successResponse(
            data: [
                'uploaded' => true,
                'chunk_index' => $request->chunk_index,
            ]
        );
    }

    /**
     * Resume upload.
     */
    public function resume(
        string $uuid,
        UploadService $service
    ) {
        return $this->successResponse(
            data:
                $service->resume(
                    $uuid
                )
        );
    }

    /**
     * Complete upload.
     */
    public function complete(
        CompleteUploadRequest $request,
        UploadService $service
    ) {
        $upload =
            $service->complete(
                $request->upload_uuid
            );

        return $this->successResponse(
            data:
                new UploadResource(
                    $upload
                ),
            message: 'Upload completed successfully.'
        );
    }
}
