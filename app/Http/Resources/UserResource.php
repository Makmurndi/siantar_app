<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'role' => $this->role,
            'address' => $this->address,
            'photo_url' => $this->photo_url,
            'merchant' => $this->when($this->role === 'merchant' && $this->relationLoaded('merchant') && $this->merchant, fn () => [
                'id' => $this->merchant->id,
                'name' => $this->merchant->name,
                'is_active' => $this->merchant->is_active,
            ]),
            'driver' => $this->when($this->role === 'driver' && $this->relationLoaded('driverProfile') && $this->driverProfile, fn () => [
                'id' => $this->driverProfile->id,
                'status' => $this->driverProfile->status,
                'photo_url' => \App\Support\MediaUrl::make($this->driverProfile->photo),
                'vehicles' => $this->driverProfile->relationLoaded('vehicles')
                    ? $this->driverProfile->vehicles->map->only(['id', 'plate_number', 'type', 'brand', 'color'])
                    : [],
            ]),
        ];
    }
}
