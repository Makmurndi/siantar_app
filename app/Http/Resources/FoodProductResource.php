<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class FoodProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'merchant_id' => $this->merchant_id,
            'category' => $this->whenLoaded('category', fn () => ['id' => $this->category->id, 'name' => $this->category->name]),
            'name' => $this->name,
            'description' => $this->description,
            'price' => $this->price,
            'image_url' => \App\Support\MediaUrl::make($this->image),
            'is_available' => (bool) $this->is_available,
            'rating_average' => round((float) ($this->rating_average ?? 0), 1),
            'rating_count' => (int) ($this->rating_count ?? 0),
        ];
    }
}
