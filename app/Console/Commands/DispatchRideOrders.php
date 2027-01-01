<?php

namespace App\Console\Commands;

use App\Models\DriverProfile;
use App\Models\RideOrder;
use App\Models\RideOrderOffer;
use App\Models\RideDispatchSetting;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class DispatchRideOrders extends Command
{
    protected $signature = 'rides:dispatch';

    protected $description = 'Mengirim tawaran perjalanan kepada driver tersedia';

    public function handle(): int
    {
        // Kedaluwarsakan tawaran yang sudah melewati batas waktu.
        RideOrderOffer::where('status', 'pending')
            ->where('expires_at', '<=', now())
            ->update([
                'status' => 'expired',
                'updated_at' => now(),
            ]);

        // Berlaku juga saat penugasan otomatis dimatikan.
        $cancelled = RideOrder::expireOverdue();
        if ($cancelled > 0) {
            $this->info("{$cancelled} perjalanan dibatalkan otomatis karena tidak mendapat driver.");
        }

        $settings = RideDispatchSetting::current();

        if (!$settings->auto_dispatch_enabled) {
            if ($this->output->isVerbose()) {
                $this->info('Penugasan otomatis sedang dinonaktifkan oleh Admin.');
            }

            return self::SUCCESS;
        }

        // Hanya pesanan yang sudah melewati waktu tunggu Admin.
        $orders = RideOrder::query()
            ->where('status', 'menunggu')
            ->whereNull('driver_profile_id')
            ->where('awaiting_payment', false)
            ->whereRaw('COALESCE(released_at, created_at) <= ?', [now()->subMinutes($settings->auto_dispatch_after_minutes)])
            ->oldest()
            ->limit(50)
            ->get();

        $createdCount = 0;

        foreach ($orders as $ride) {
            $created = DB::transaction(function () use ($ride, $settings) {
                $now = now();

                $order = RideOrder::whereKey($ride->id)
                    ->lockForUpdate()
                    ->first();

                if (
                    !$order ||
                    $order->status !== 'menunggu' ||
                    $order->driver_profile_id !== null
                ) {
                    return false;
                }

                // Satu pesanan hanya boleh memiliki satu tawaran aktif.
                $hasActiveOffer = $order->offers()
                    ->where('status', 'pending')
                    ->where('expires_at', '>', $now)
                    ->exists();

                if ($hasActiveOffer) {
                    return false;
                }

                // Driver yang sudah pernah dicoba untuk pesanan ini tidak
                // akan ditawari otomatis lagi. Admin tetap bisa mengirim
                // tawaran manual ulang bila memang diperlukan.
                $drivers = DriverProfile::query()
                    ->where('is_active', true)
                    ->where('status', 'tersedia')
                    ->whereHas('user', function ($query) {
                        $query->where('is_active', true)
                            ->where('role', 'driver');
                    })
                    ->with('user')
                    ->whereHas('vehicles', function ($query) use ($order) {
                        $query->where('type', $order->service_type)
                            ->where('status', 'aktif');
                    })
                    ->whereDoesntHave('rideOrderOffers', function ($query) use ($order) {
                        $query->where('ride_order_id', $order->id);
                    })
                    ->orderBy('id')
                    ->get();

                foreach ($drivers as $candidate) {
                    $driver = DriverProfile::whereKey($candidate->id)
                        ->lockForUpdate()
                        ->first();

                    if (
                        !$driver ||
                        !$driver->is_active ||
                        $driver->status !== 'tersedia'
                    ) {
                        continue;
                    }

                    // Jangan berikan beberapa tawaran aktif kepada driver.
                    $hasOtherActiveOffer = $driver->rideOrderOffers()
                        ->where('status', 'pending')
                        ->where('expires_at', '>', now())
                        ->exists();

                    if ($hasOtherActiveOffer) {
                        continue;
                    }

                    RideOrderOffer::create([
                        'ride_order_id' => $order->id,
                        'driver_profile_id' => $driver->id,
                        'offered_by' => null,
                        'source' => 'automatic',
                        'status' => 'pending',
                        'expires_at' => now()->addMinutes($settings->offer_duration_minutes),
                    ]);

                    return $candidate->user->name;
                }

                return false;
            }, 3);

            if ($created !== false) {
                $createdCount++;
                $this->info("Tawaran {$ride->code} dikirim kepada {$created}.");
            } elseif ($this->output->isVerbose()) {
                $this->warn("Pesanan {$ride->code}: tidak ada driver baru yang memenuhi syarat. Pesanan tetap menunggu Admin.");
            }
        }

        if ($this->output->isVerbose()) {
            $this->info("Selesai. Jumlah tawaran otomatis baru: {$createdCount}.");
        }

        return self::SUCCESS;
    }
}