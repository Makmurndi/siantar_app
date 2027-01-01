<?php

namespace App\Services;

use App\Models\{AssignmentQueue, DriverProfile, Merchant, Order, RideOrder, RideOrderOffer};

/** Daftar driver yang boleh dipilih Admin, diurutkan dari yang paling cocok. */
class DriverSuggestionService
{
    /** Lokasi GPS yang lebih lama dari ini dianggap tidak bisa dipakai. */
    private const LOCATION_MAX_AGE_MINUTES = 30;

    /** Alasan tiap driver aktif tidak muncul di daftar pilihan. */
    public function alasan(AssignmentQueue $row): string
    {
        $jenis = $row->type === 'ride' ? RideOrder::findOrFail($row->record_id)->service_type : 'motor';

        return DriverProfile::with(['user', 'vehicles'])->where('is_active', true)->get()
            ->map(function (DriverProfile $d) use ($jenis): string {
                $sebab = match (true) {
                    ! $d->user?->is_active || $d->user->role !== 'driver' => 'akun tidak aktif',
                    $d->status === 'offline' => 'offline',
                    ! $d->vehicles->contains(fn ($v) => $v->type === $jenis && $v->status === 'aktif') => "tidak punya {$jenis} berstatus aktif",
                    $d->sedangBertugas() => 'masih punya pesanan yang belum selesai',
                    default => 'sedang memegang tawaran lain',
                };

                return ($d->user?->name ?? 'Driver #' . $d->id) . ': ' . $sebab;
            })->implode('; ') ?: 'Tidak ada profil driver yang aktif.';
    }

    /**
     * @return array<int, array{label: string, description: string}> kunci = driver_profile_id
     */
    public function for(AssignmentQueue $row): array
    {
        DriverProfile::pulihkanStatus();
        $isRide = $row->type === 'ride';

        if ($isRide) {
            $ride = RideOrder::findOrFail($row->record_id);
            $vehicleType = $ride->service_type;
            [$lat, $lng] = [$ride->pickup_latitude, $ride->pickup_longitude];
        } else {
            $merchant = Merchant::find(Order::findOrFail($row->record_id)->merchant_id);
            $vehicleType = 'motor';
            [$lat, $lng] = [$merchant?->latitude, $merchant?->longitude];
        }

        // Driver yang sedang memegang tawaran lain (ojek/mobil atau makanan) tidak ditampilkan.
        $busy = RideOrderOffer::where('status', 'pending')->where('expires_at', '>', now())
            ->pluck('driver_profile_id')
            ->merge(Order::where('status', 'diproses')->whereNull('driver_profile_id')
                ->where('offer_expires_at', '>', now())
                ->when(! $isRide, fn ($q) => $q->where('id', '!=', $row->record_id))
                ->pluck('offered_driver_id'))
            ->filter()->unique()->all();

        // Driver yang sudah menolak / tidak menjawab pesanan ini.
        $declined = $isRide
            ? RideOrderOffer::where('ride_order_id', $row->record_id)
                ->whereIn('status', ['rejected', 'expired'])->pluck('driver_profile_id')->all()
            : (Order::find($row->record_id)->tried_driver_ids ?? []);

        // Untuk makanan, driver yang tawarannya masih berjalan belum dianggap belum menjawab.
        if (! $isRide) {
            $current = Order::whereKey($row->record_id)->where('offer_expires_at', '>', now())->value('offered_driver_id');
            $declined = array_diff($declined, [$current]);
        }

        $today = now()->startOfDay();

        $candidates = DriverProfile::query()
            ->with(['user', 'vehicles', 'rideDriverLocation'])
            ->withAvg('ratings', 'score')
            ->withCount([
                'orders as food_today' => fn ($q) => $q->where('status', 'selesai')->where('updated_at', '>=', $today),
                'rideOrders as ride_today' => fn ($q) => $q->where('status', 'selesai')->where('updated_at', '>=', $today),
            ])
            ->where('is_active', true)
            ->where('status', 'tersedia')
            ->bebas()
            ->whereHas('user', fn ($q) => $q->where('is_active', true)->where('role', 'driver'))
            ->whereHas('vehicles', fn ($q) => $q->where('type', $vehicleType)->where('status', 'aktif'))
            ->whereNotIn('id', $busy)
            ->get()
            ->map(function (DriverProfile $driver) use ($vehicleType, $lat, $lng, $declined): array {
                $vehicle = $driver->vehicles->first(fn ($v) => $v->type === $vehicleType && $v->status === 'aktif');
                $location = $driver->rideDriverLocation;
                $fresh = $location?->recorded_at?->gte(now()->subMinutes(self::LOCATION_MAX_AGE_MINUTES));

                return [
                    'id' => $driver->id,
                    'name' => $driver->user?->name ?? 'Driver #' . $driver->id,
                    'vehicle' => trim(($vehicle?->brand ?? '') . ' ' . ($vehicle?->plate_number ?? '')),
                    'distance' => $fresh && $lat !== null && $lng !== null
                        ? DriverRanking::distanceKm((float) $lat, (float) $lng, $location->latitude, $location->longitude)
                        : null,
                    'jobs_today' => (int) $driver->food_today + (int) $driver->ride_today,
                    'rating' => $driver->ratings_avg_score !== null ? round((float) $driver->ratings_avg_score, 1) : null,
                    'declined' => in_array($driver->id, $declined),
                ];
            })
            ->all();

        return DriverRanking::options($candidates);
    }
}
