<?php

namespace App\Http\Resources;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'code' => $this->code,
            'status' => $this->status,
            'status_label' => Order::STATUS[$this->status] ?? $this->status,
            'merchant' => $this->whenLoaded('merchant', fn () => $this->merchant->only(['id', 'name', 'address', 'phone'])),
            'customer' => $this->whenLoaded('customer', fn () => $this->customer->only(['id', 'name', 'phone'])),
            'driver' => $this->whenLoaded('driverProfile', fn () => $this->driverProfile ? [
                'id' => $this->driverProfile->id,
                'name' => $this->driverProfile->user?->name,
                'phone' => $this->driverProfile->user?->phone,
                'vehicle' => $this->driverProfile->vehicles->first()?->only(['plate_number', 'brand', 'color']),
            ] : null),
            'delivery_address' => $this->delivery_address,
            'distance_km' => (float) $this->distance_km,
            'subtotal' => $this->subtotal,
            'delivery_fee' => $this->delivery_fee,
            'total' => $this->total,
            'notes' => $this->notes,
            'items' => $this->whenLoaded('items', fn () => $this->items->map(fn ($i) => [
                'food_product_id' => $i->food_product_id,
                'name' => $i->name,
                'price' => $i->price,
                'quantity' => $i->quantity,
                'line_total' => $i->price * $i->quantity,
            ])),
            'payments' => $this->whenLoaded('payments', fn () => $this->payments->map(fn ($p) => [
                'id' => $p->id,
                'method' => $p->method,
                'amount' => $p->amount,
                'status' => $p->status,
                'reference' => $p->reference,
                'paid_at' => $p->paid_at?->toIso8601String(),
            ])),
            'status_history' => $this->whenLoaded('statusHistories', fn () => $this->statusHistories->sortBy('id')->values()->map(fn ($h) => [
                'status' => $h->status,
                'note' => $h->note,
                'at' => $h->created_at?->toIso8601String(),
            ])),
            'rating' => $this->whenLoaded('rating', fn () => $this->rating?->only(['score', 'comment'])),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
