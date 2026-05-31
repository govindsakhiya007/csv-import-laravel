<?php

namespace App\Http\Resources\Api\Product;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

use App\Http\Resources\Api\Product\ProductResource;

class ProductCollection extends ResourceCollection
{
    /**
     * Resource mapping.
     */
    public $collects =
        ProductResource::class;

    /**
     * Transform collection.
     */
    public function toArray(
        Request $request
    ): array {

        return [
            'success' => true,
            'message' => 'Products fetched successfully.',
            'data' => $this->collection,
        ];
    }

    /**
     * Pagination meta.
     */
    public function with(
        Request $request
    ): array {
        return [
            'meta' => [
                'current_page' => $this->currentPage(),
                'last_page' => $this->lastPage(),
                'per_page' => $this->perPage(),
                'total' => $this->total(),
                'from' => $this->firstItem(),
                'to' => $this->lastItem(),
                'has_more_pages' => $this->hasMorePages()
            ],
        ];
    }
}