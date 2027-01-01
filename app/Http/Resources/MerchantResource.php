<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class MerchantResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'address' => $this->address,
            'description' => $this->description,
            'cover_image_url' => \App\Support\MediaUrl::make($this->cover_image),
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'image_url' => \App\Support\MediaUrl::make($this->image),
            'phone' => $this->when(in_array($request->user('sanctum')?->role, ['merchant', 'driver', 'admin']), $this->phone),
            'opens_at' => $this->opens_at ? substr($this->opens_at, 0, 5) : null,
            'closes_at' => $this->closes_at ? substr($this->closes_at, 0, 5) : null,
            'is_open' => $this->isOpenNow(),
            'products_count' => $this->whenCounted('products'),
            'rating_average' => (float) ($this->rating_average ?? 0),
            'rating_count' => (int) ($this->rating_count ?? 0),
            'products' => FoodProductResource::collection($this->whenLoaded('products')),
        ];
    }
}
