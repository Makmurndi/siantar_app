<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class RideOfferCreated implements ShouldBroadcastNow
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public int $driverUserId,
        public int $offerId,
        public int $rideOrderId,
        public string $rideCode,
    ) {}

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('App.Models.User.' . $this->driverUserId),
            new PrivateChannel('admins'),
        ];
    }

    public function broadcastAs(): string
    {
        return 'ride.offer.created';
    }

    public function broadcastWith(): array
    {
        return [
            'offer_id' => $this->offerId,
            'ride_order_id' => $this->rideOrderId,
            'ride_code' => $this->rideCode,
        ];
    }
}
