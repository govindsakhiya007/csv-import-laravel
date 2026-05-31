<?php

namespace App\Http\Resources\Api\Product;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

use App\Http\Resources\Api\Image\ImageResource;

class ProductResource extends JsonResource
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
            'sku' => $this->sku,
            'name' => $this->name,
            'description' => $this->description,
            'price' => number_format($this->price, 2),
            'has_image' => $this->hasImage(),

            /*
            |--------------------------------------------------------------------------
            | Primary Image
            |--------------------------------------------------------------------------
            */
            'primary_image' =>
                $this->whenLoaded(
                    'primaryImage',
                    fn () => new ImageResource(
                        $this->primaryImage
                    )
                ),

            /*
            |--------------------------------------------------------------------------
            | Product Gallery
            |--------------------------------------------------------------------------
            */
            'images' =>
                ImageResource::collection(
                    $this->whenLoaded(
                        'images'
                    )
                ),
            'created_at' =>
                $this->created_at
                    ?->toDateTimeString(),
        ];  
    }
}
