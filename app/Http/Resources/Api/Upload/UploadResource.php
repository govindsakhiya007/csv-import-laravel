<?php

namespace App\Http\Resources\Api\Upload;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

use App\Http\Resources\Api\Image\ImageResource;

class UploadResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'upload_uuid' => $this->upload_uuid,
            'file_name' => $this->original_name,
            'mime_type' => $this->mime_type,
            'size' => $this->size,

            /*
            |--------------------------------------------------------------------------
            | Upload Status
            |--------------------------------------------------------------------------
            */
            'status' => $this->status->value,
            'status_label' => $this->status->label(),

            /*
            |--------------------------------------------------------------------------
            | Progress
            |--------------------------------------------------------------------------
            */
            'progress_percentage' => $this->getProgressPercentage(),
            'uploaded_chunks' =>
                $this->when(
                    $this->relationLoaded(
                        'chunks'
                    ),
                    fn () => $this
                        ->getUploadedChunks()
                ),

            'missing_chunks' =>
                $this->when(
                    $this->relationLoaded(
                        'chunks'
                    ),
                    fn () => $this
                        ->getMissingChunks()
                ),

            /*
            |--------------------------------------------------------------------------
            | Upload Metadata
            |--------------------------------------------------------------------------
            */
            'total_chunks' => $this->total_chunks,
            'uploaded_chunks_count' => $this->uploaded_chunks,
            'checksum' => $this->checksum,

            /*
            |--------------------------------------------------------------------------
            | Generated Image
            |--------------------------------------------------------------------------
            */
            'image' =>
                $this->whenLoaded(
                    'image',
                    fn () =>
                        new ImageResource(
                            $this->image
                        )
                ),

            'completed_at' => $this->completed_at?->toDateTimeString(),
            'created_at' => $this->created_at?->toDateTimeString(),
        ];
    }
}
