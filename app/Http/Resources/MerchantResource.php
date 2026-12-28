<?php

namespace App\Http\Resources;

use App\Support\OpenHours;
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
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'image_url' => $this->image ? Storage::disk('public')->url($this->image) : null,
            'phone' => $this->phone,
            'opens_at' => $this->opens_at ? substr($this->opens_at, 0, 5) : null,
            'closes_at' => $this->closes_at ? substr($this->closes_at, 0, 5) : null,
            'is_open' => $this->is_active && OpenHours::isOpen($this->opens_at, $this->closes_at),
            'products_count' => $this->whenCounted('products'),
            'products' => FoodProductResource::collection($this->whenLoaded('products')),
        ];
    }
}
