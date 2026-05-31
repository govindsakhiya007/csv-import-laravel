<?php

namespace App\Http\Resources\Api\Image;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ImageResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'original_name' => $this->original_name,
            'mime_type' => $this->mime_type,
            'width' => $this->width,
            'height' => $this->height,
            'size' => $this->size,
            'checksum' => $this->checksum,
            'variants' => [
                '256' => $this->getVariantUrl(256),
                '512' => $this->getVariantUrl(512),
                '1024' => $this->getVariantUrl(1024),
            ],
            'created_at' => $this->created_at?->toDateTimeString(),
        ];
    }
}
