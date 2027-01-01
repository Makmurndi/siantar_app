<?php

namespace App\Services;

use App\Models\{DriverProfile, Jastip, Order, RideDispatchSetting, RideOrderOffer};

/** Pencarian driver jastip: otomatis, atau dipilih Admin. */
class JastipDispatchService
{
    public const TAWARAN = 60;   // detik driver menjawab
    public const BATAS = 300;    // detik sebelum batal otomatis

    public function kandidat()
    {
        $sibuk = Jastip::whereIn('status', ['ditawar', 'diproses', 'diantar'])
            ->whereNotNull('driver_profile_id')->pluck('driver_profile_id');
        $ditawari = Jastip::where('status', 'menunggu')
            ->where('offered_at', '>', now()->subSeconds(self::TAWARAN))
            ->whereNotNull('offered_driver_id')->pluck('offered_driver_id')
            // Driver yang sedang memegang tawaran ojek/mobil atau makanan.
            ->merge(RideOrderOffer::where('status', 'pending')->where('expires_at', '>', now())->pluck('driver_profile_id'))
            ->merge(Order::where('status', 'diproses')->whereNull('driver_profile_id')
                ->where('offer_expires_at', '>', now())->pluck('offered_driver_id'))
            ->filter();

        return DriverProfile::query()->bebas()->where('status', 'tersedia')
            ->whereHas('vehicles', fn ($q) => $q->where('type', 'motor')->where('status', 'aktif'))
            ->whereNotIn('id', $sibuk->merge($ditawari));
    }

    public function tawarkan(Jastip $jastip, int $driverId): void
    {
        Jastip::whereKey($jastip->id)->where('status', 'menunggu')
            ->update(['offered_driver_id' => $driverId, 'offered_at' => now()]);
    }

    public function process(): void
    {
        $setting = RideDispatchSetting::current();

        foreach (Jastip::where('status', 'menunggu')->oldest()->get() as $jastip) {
            if ($jastip->offered_at?->gt(now()->subSeconds(self::TAWARAN))) {
                continue;
            }

            $tried = $jastip->tried ?? [];
            if ($jastip->offered_driver_id) {
                $tried[] = $jastip->offered_driver_id;
                $jastip->update(['offered_driver_id' => null, 'offered_at' => null, 'tried' => $tried]);
            }

            $mulai = $jastip->searching_since ?? $jastip->created_at;
            if ($mulai->lte(now()->subSeconds(self::BATAS))) {
                Jastip::whereKey($jastip->id)->where('status', 'menunggu')->update(['status' => 'dibatalkan']);
            } elseif ($setting->auto_dispatch_enabled
                && $mulai->lte(now()->subMinutes($setting->auto_dispatch_after_minutes))) {
                $driver = $this->kandidat()->whereNotIn('id', $tried)->inRandomOrder()->first();
                if ($driver) {
                    $this->tawarkan($jastip, $driver->id);
                }
            }
        }
    }
}
