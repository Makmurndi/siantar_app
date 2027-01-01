<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class RideLocationUpdated implements ShouldBroadcastNow
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public int $customerUserId,
        public int $rideOrderId,
        public float $latitude,
        public float $longitude,
    ) {}

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('App.Models.User.' . $this->customerUserId),
        ];
    }

    public function broadcastAs(): string
    {
        return 'ride.location.updated';
    }

    public function broadcastWith(): array
    {
        return [
            'ride_order_id' => $this->rideOrderId,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
        ];
    }
}
