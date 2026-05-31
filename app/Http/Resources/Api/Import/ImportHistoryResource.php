<?php

namespace App\Http\Resources\Api\Import;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ImportHistoryResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'import_uuid' => $this->import_uuid,
            'file_name' => $this->file_name,

            /*
            |--------------------------------------------------------------------------
            | Status
            |--------------------------------------------------------------------------
            */
            'status' => $this->status->value,
            'status_label' => $this->status->label(),

            /*
            |--------------------------------------------------------------------------
            | Result Summary
            |--------------------------------------------------------------------------
            */
            'summary' => $this->getSummary(),

            /*
            |--------------------------------------------------------------------------
            | Errors
            |--------------------------------------------------------------------------
            */
            'errors' => $this->errors,

            /*
            |--------------------------------------------------------------------------
            | Metrics
            |--------------------------------------------------------------------------
            */
            'duration_seconds' => $this->getDuration(),
            'started_at' => $this->started_at?->toDateTimeString(),
            'completed_at' => $this->completed_at?->toDateTimeString(),
            'created_at' => $this->created_at?->toDateTimeString(),
        ];
    }
}
