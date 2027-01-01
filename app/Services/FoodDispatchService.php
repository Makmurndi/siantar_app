<?php

namespace App\Services;

use App\Models\{DriverProfile, Order, RideDispatchSetting};
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Mencarikan driver untuk pesanan makanan yang SUDAH diterima warung. */
class FoodDispatchService
{
    public function run(): void
    {
        if (! RideDispatchSetting::current()->auto_dispatch_enabled) {
            return; // Manual: Admin yang memilih driver.
        }

        Order::where('status', 'diproses')->whereNull('driver_profile_id')
            ->oldest('id')->pluck('id')->each(fn ($id) => $this->offer($id));
    }

    /** Admin memilih driver: kirim tawaran (khusus motor), driver tetap harus menekan Terima. */
    public function offerManually(int $orderId, int $driverId): void
    {
        $settings = RideDispatchSetting::current();

        DB::transaction(function () use ($orderId, $driverId, $settings) {
            $order = Order::whereKey($orderId)->lockForUpdate()->first();
            if (! $order || $order->status !== 'diproses' || $order->driver_profile_id) {
                throw new \RuntimeException('Pesanan sudah tidak tersedia untuk ditugaskan.');
            }

            $driver = DriverProfile::whereKey($driverId)
                ->where('is_active', true)->where('status', 'tersedia')->bebas()
                ->whereHas('user', fn ($q) => $q->where('is_active', true)->where('role', 'driver'))
                ->whereHas('vehicles', fn ($q) => $q->where('type', 'motor')->where('status', 'aktif'))
                ->lockForUpdate()->first();
            if (! $driver) {
                throw new \RuntimeException('Driver tidak tersedia atau tidak memiliki motor aktif.');
            }

            $hasOtherOffer = $driver->rideOrderOffers()->where('status', 'pending')->where('expires_at', '>', now())->exists()
                || Order::whereKeyNot($orderId)->where('status', 'diproses')->whereNull('driver_profile_id')
                    ->where('offered_driver_id', $driverId)->where('offer_expires_at', '>', now())->exists();
            if ($hasOtherOffer) {
                throw new \RuntimeException('Driver sedang memiliki tawaran lain.');
            }

            // Menimpa tawaran sebelumnya, sehingga driver lama tidak bisa menerimanya lagi.
            $order->update([
                'offered_driver_id' => $driver->id,
                'offer_expires_at' => now()->addMinutes($settings->offer_duration_minutes),
                'tried_driver_ids' => array_values(array_unique([...($order->tried_driver_ids ?? []), $driver->id])),
            ]);
        }, 3);
    }

    public function offer(int $orderId): void
    {
        $settings = RideDispatchSetting::current();
        if (! $settings->auto_dispatch_enabled) {
            return;
        }

        DB::transaction(function () use ($orderId, $settings) {
            $order = Order::whereKey($orderId)->lockForUpdate()->first();
            if (! $order || $order->status !== 'diproses' || $order->driver_profile_id
                || $order->offer_expires_at?->isFuture()) {
                return;
            }

            // Beri Admin waktu memilih driver dulu, dihitung sejak warung menekan Terima.
            $acceptedAt = $order->statusHistories()->where('status', 'diproses')->oldest('id')->value('created_at')
                ?? $order->updated_at;
            if (Carbon::parse($acceptedAt)->addMinutes($settings->auto_dispatch_after_minutes)->isFuture()) {
                return;
            }

            $tried = $order->tried_driver_ids ?? [];
            $busy = Order::where('status', 'diproses')->whereNull('driver_profile_id')
                ->where('offer_expires_at', '>', now())->pluck('offered_driver_id');

            $driver = DriverProfile::where('is_active', true)->where('status', 'tersedia')->bebas()
                ->whereHas('user', fn ($q) => $q->where('is_active', true)->where('role', 'driver'))
                ->whereHas('vehicles', fn ($q) => $q->where('type', 'motor')->where('status', 'aktif'))
                ->whereDoesntHave('rideOrderOffers', fn ($q) => $q->where('status', 'pending')->where('expires_at', '>', now()))
                ->whereNotIn('id', $busy->merge($tried))
                ->orderBy('id')->lockForUpdate()->first();

            $order->update([
                'offered_driver_id' => $driver?->id,
                'offer_expires_at' => $driver ? now()->addMinutes($settings->offer_duration_minutes) : null,
                'tried_driver_ids' => $driver ? [...$tried, $driver->id] : $tried,
            ]);
        }, 3);
    }
}
