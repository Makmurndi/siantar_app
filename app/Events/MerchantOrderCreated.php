<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/** Memberi tahu akun Mitra ketika pesanan makanan baru berhasil dibuat. */
class MerchantOrderCreated implements ShouldBroadcastNow
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public int $merchantUserId,
        public int $orderId,
        public string $orderCode,
    ) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel('App.Models.User.' . $this->merchantUserId)];
    }

    public function broadcastAs(): string
    {
        return 'merchant.order.created';
    }

    public function broadcastWith(): array
    {
        return [
            'order_id' => $this->orderId,
            'order_code' => $this->orderCode,
        ];
    }
}
