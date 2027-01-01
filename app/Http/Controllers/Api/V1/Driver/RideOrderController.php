<?php

namespace App\Http\Controllers\Api\V1\Driver;

use App\Http\Controllers\Controller;
use App\Events\RideLocationUpdated;
use App\Events\RideStatusUpdated;
use App\Models\DriverRejection;
use App\Models\RideOrder;
use App\Models\RideOrderOffer;
use App\Models\RideTariff;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use App\Models\RideDriverLocation;

class RideOrderController extends Controller
{
    /**
     * Menampilkan tawaran untuk driver yang sedang login.
     */
    public function offers(Request $request)
    {
        // Selama masih ada pesanan berjalan, tidak ada tawaran baru.
        if ($request->user()->driverProfile?->sedangBertugas()) {
            return response()->json(['data' => []]);
        }

        $profile = $request->user()->driverProfile;

        abort_unless(
            $profile && $profile->is_active,
            403,
            'Profil driver tidak aktif atau tidak ditemukan.'
        );

        $offers = RideOrderOffer::with('rideOrder.customer')
            ->where('driver_profile_id', $profile->id)
            ->where('status', 'pending')
            ->where('expires_at', '>', now())
            ->latest()
            ->get();

        return response()->json(['data' => $offers]);
    }

    /**
     * Driver menerima tawaran.
     */
    public function acceptOffer(Request $request, RideOrderOffer $offer)
    {
        $profile = $request->user()->driverProfile;

        abort_unless(
            $profile && $profile->is_active,
            403,
            'Profil driver tidak aktif atau tidak ditemukan.'
        );

        $result = DB::transaction(function () use ($profile, $offer) {
            $lockedProfile = $profile->newQuery()
                ->whereKey($profile->id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedOffer = RideOrderOffer::whereKey($offer->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $lockedOffer->driver_profile_id === $lockedProfile->id,
                404,
                'Tawaran tidak ditemukan.'
            );

            abort_unless(
                $lockedOffer->status === 'pending' &&
                $lockedOffer->expires_at &&
                $lockedOffer->expires_at->isFuture(),
                422,
                'Tawaran sudah tidak berlaku.'
            );

            abort_unless(
                $lockedProfile->is_active &&
                $lockedProfile->status === 'tersedia',
                422,
                'Driver tidak sedang tersedia.'
            );

            $hasActiveRide = RideOrder::where(
                'driver_profile_id',
                $lockedProfile->id
            )
                ->whereIn('status', [
                    'diterima',
                    'menuju_penjemputan',
                    'perjalanan',
                ])
                ->exists();

            abort_if(
                $hasActiveRide,
                422,
                'Selesaikan perjalanan sebelumnya terlebih dahulu.'
            );

            $order = RideOrder::whereKey($lockedOffer->ride_order_id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $order->status === 'menunggu' && !$order->awaiting_payment &&
                !$order->driver_profile_id,
                409,
                'Pesanan sudah diambil atau tidak tersedia.'
            );

            abort_unless(
                $lockedProfile->vehicles()
                    ->where('type', $order->service_type)
                    ->where('status', 'aktif')
                    ->exists(),
                422,
                'Kendaraan tidak sesuai layanan.'
            );

            $lockedOffer->update([
                'status' => 'accepted',
                'responded_at' => now(),
            ]);

            $order->update([
                'driver_profile_id' => $lockedProfile->id,
                'status' => 'diterima',
            ]);

            $lockedProfile->update([
                'status' => 'mengantar',
            ]);

            RideOrderOffer::where('ride_order_id', $order->id)
                ->where('id', '!=', $lockedOffer->id)
                ->where('status', 'pending')
                ->update([
                    'status' => 'cancelled',
                    'responded_at' => now(),
                    'updated_at' => now(),
                ]);

            return $order->fresh([
                'customer',
                'driverProfile.user',
            ]);
        });

        broadcast(new RideStatusUpdated(
            customerUserId: (int) $result->user_id,
            rideOrderId: (int) $result->id,
            rideCode: (string) $result->code,
            status: (string) $result->status,
        ));

        return response()->json([
            'message' => 'Tawaran diterima. Pesanan berhasil ditugaskan.',
            'data' => $result,
        ]);
    }

    /**
     * Driver menolak tawaran.
     */
    /**
 * Driver mengirim lokasi GPS terbaru.
 */
    public function updateLocation(Request $request, RideOrder $rideOrder)
    {
        $profile = $request->user()->driverProfile;

        abort_unless(
            $profile && $profile->is_active,
            403,
            'Profil driver tidak aktif atau tidak ditemukan.'
        );

        abort_unless(
            (int) $rideOrder->driver_profile_id === (int) $profile->id,
            404,
            'Pesanan bukan milik driver ini.'
        );

        abort_unless(
            in_array($rideOrder->status, [
                'diterima',
                'menuju_penjemputan',
                'perjalanan',
            ], true),
            422,
            'Lokasi hanya dapat dikirim selama perjalanan aktif.'
        );

        $data = $request->validate([
            'latitude' => [
                'required',
                'numeric',
                'between:-90,90',
            ],
            'longitude' => [
                'required',
                'numeric',
                'between:-180,180',
            ],
            'accuracy' => [
                'nullable',
                'numeric',
                'min:0',
                'max:10000',
            ],
        ]);

        $location = RideDriverLocation::updateOrCreate(
            [
                'driver_profile_id' => $profile->id,
            ],
            [
                'ride_order_id' => $rideOrder->id,
                'latitude' => $data['latitude'],
                'longitude' => $data['longitude'],
                'accuracy' => $data['accuracy'] ?? null,
                'recorded_at' => now(),
            ]
        );

        broadcast(new RideLocationUpdated(
            customerUserId: (int) $rideOrder->user_id,
            rideOrderId: (int) $rideOrder->id,
            latitude: (float) $location->latitude,
            longitude: (float) $location->longitude,
        ));

        return response()->json([
            'message' => 'Lokasi driver berhasil diperbarui.',
            'data' => $location,
        ]);
    }
    public function rejectOffer(Request $request, RideOrderOffer $offer)
    {
        $profile = $request->user()->driverProfile;

        abort_unless(
            $profile && $profile->is_active,
            403,
            'Profil driver tidak aktif atau tidak ditemukan.'
        );

        DB::transaction(function () use ($profile, $offer) {
            $lockedOffer = RideOrderOffer::whereKey($offer->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $lockedOffer->driver_profile_id === $profile->id,
                404,
                'Tawaran tidak ditemukan.'
            );

            abort_unless(
                $lockedOffer->status === 'pending' &&
                $lockedOffer->expires_at &&
                $lockedOffer->expires_at->isFuture(),
                422,
                'Tawaran sudah tidak berlaku.'
            );

            $lockedOffer->update([
                'status' => 'rejected',
                'responded_at' => now(),
            ]);

            DriverRejection::record('ride', $lockedOffer->ride_order_id, $profile->id);
        });

        return response()->json([
            'message' => 'Tawaran berhasil ditolak.',
        ]);
    }

    /**
     * Daftar pesanan lama yang belum pernah masuk proses penawaran.
     */
    public function available(Request $request)
    {
        // Selama masih ada pesanan berjalan, tidak ada tawaran baru.
        if ($request->user()->driverProfile?->sedangBertugas()) {
            return response()->json(['data' => []]);
        }

        $profile = $request->user()->driverProfile;

        abort_unless(
            $profile && $profile->is_active,
            403,
            'Profil driver tidak aktif.'
        );

        $types = $profile->vehicles()
            ->where('status', 'aktif')
            ->pluck('type');

        $orders = RideOrder::where('status', 'menunggu')
            ->where('awaiting_payment', false)
            ->whereNull('driver_profile_id')
            ->whereIn('service_type', $types)
            ->whereDoesntHave('offers')
            ->whereNotIn('id', DriverRejection::where('type', 'ride')
                ->where('driver_profile_id', $profile->id)->select('order_id'))
            ->oldest()
            ->paginate(20);

        return response()->json(['data' => $orders]);
    }

    /**
     * Driver menolak pesanan dari daftar "tersedia".
     */
    public function reject(Request $request, RideOrder $rideOrder)
    {
        $profile = $request->user()->driverProfile;

        abort_unless(
            $profile && $profile->is_active,
            403,
            'Profil driver tidak aktif.'
        );

        abort_unless(
            $rideOrder->status === 'menunggu' && !$rideOrder->driver_profile_id,
            409,
            'Pesanan sudah tidak tersedia.'
        );

        DriverRejection::record('ride', $rideOrder->id, $profile->id);

        return response()->json(['message' => 'Pesanan ditolak.']);
    }

    /**
     * Pesanan perjalanan milik driver.
     */
    public function mine(Request $request)
    {
        $profile = $request->user()->driverProfile;

        abort_unless(
            $profile,
            403,
            'Profil driver tidak ditemukan.'
        );

        return response()->json([
            'data' => RideOrder::where(
                'driver_profile_id',
                $profile->id
            )
                ->with(['customer', 'rating'])
                ->latest()
                ->paginate(20),
        ]);
    }

    /**
     * Penerimaan langsung lama tetap dipertahankan.
     */
    public function accept(Request $request, RideOrder $rideOrder)
    {
        $profile = $request->user()->driverProfile;

        abort_unless(
            $profile &&
            $profile->is_active &&
            $profile->status === 'tersedia',
            422,
            'Driver harus aktif dan berstatus tersedia.'
        );

        abort_unless(
            $profile->vehicles()
                ->where('type', $rideOrder->service_type)
                ->where('status', 'aktif')
                ->exists(),
            403,
            'Kendaraan tidak sesuai layanan.'
        );

        DB::transaction(function () use ($rideOrder, $profile) {
            $lockedProfile = $profile->newQuery()
                ->whereKey($profile->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $lockedProfile->status === 'tersedia' &&
                $lockedProfile->is_active,
                422,
                'Driver tidak tersedia.'
            );

            $hasActiveRide = RideOrder::where(
                'driver_profile_id',
                $lockedProfile->id
            )
                ->whereIn('status', [
                    'diterima',
                    'menuju_penjemputan',
                    'perjalanan',
                ])
                ->exists();

            abort_if(
                $hasActiveRide,
                422,
                'Driver masih memiliki perjalanan aktif.'
            );

            $order = RideOrder::whereKey($rideOrder->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $order->status === 'menunggu' && !$order->awaiting_payment &&
                !$order->driver_profile_id,
                409,
                'Pesanan sudah diambil driver lain.'
            );

            abort_if(
                $order->offers()->exists(),
                409,
                'Pesanan sudah masuk proses penawaran driver.'
            );

            $order->update([
                'driver_profile_id' => $lockedProfile->id,
                'status' => 'diterima',
            ]);

            $lockedProfile->update([
                'status' => 'mengantar',
            ]);
        });

        return response()->json([
            'message' => 'Pesanan berhasil diterima.',
            'data' => $rideOrder->fresh([
                'customer',
                'driverProfile.user',
            ]),
        ]);
    }

    /**
     * Driver memilih tarif Hujan.
     *
     * Hanya dapat dilakukan oleh driver yang ditugaskan
     * dan sebelum perjalanan berstatus "perjalanan".
     */
    public function selectRainTariff(
        Request $request,
        RideOrder $rideOrder
    ) {
        $profile = $request->user()->driverProfile;

        abort_unless(
            $profile && $profile->is_active,
            403,
            'Profil driver tidak aktif atau tidak ditemukan.'
        );

        $result = DB::transaction(function () use (
            $profile,
            $rideOrder
        ) {
            $order = RideOrder::whereKey($rideOrder->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                (int) $order->driver_profile_id === (int) $profile->id,
                404,
                'Pesanan bukan milik driver ini.'
            );

            abort_unless(
                in_array($order->status, [
                    'diterima',
                    'menuju_penjemputan',
                ], true),
                422,
                'Tarif Hujan hanya dapat dipilih sebelum perjalanan dimulai.'
            );

            $tariff = RideTariff::query()
                ->where('service_type', $order->service_type)
                ->where('category', 'hujan')
                ->lockForUpdate()
                ->first();

            abort_unless(
                $tariff,
                422,
                'Tarif Hujan untuk kendaraan ini belum tersedia.'
            );

            abort_if(
                $tariff->rate_per_km <= 0,
                422,
                'Harga tarif Hujan belum diatur oleh admin.'
            );

            $fare = $tariff->calculate((float) $order->distance_km);

            $order->update([
                'ride_tariff_id' => $tariff->id,
                'tariff_name' => $tariff->display_name,
                'tariff_category' => 'hujan',
                'rate_per_km' => $tariff->rate_per_km,
                'tariff_selected_at' => now(),
                'fare' => $fare,
            ]);

            return $order->fresh([
                'customer',
                'driverProfile.user',
            ]);
        });

        return response()->json([
            'message' => 'Tarif Hujan berhasil dipilih. Ongkos perjalanan telah diperbarui.',
            'data' => $result,
        ]);
    }

    /**
     * Memperbarui status perjalanan.
     */
    public function updateStatus(Request $request, RideOrder $rideOrder)
    {
        $profile = $request->user()->driverProfile;

        abort_unless(
            $profile &&
            $rideOrder->driver_profile_id === $profile->id,
            404
        );

        $data = $request->validate([
            'status' => [
                'required',
                Rule::in([
                    'menuju_penjemputan',
                    'perjalanan',
                    'selesai',
                ]),
            ],
        ]);

        $result = DB::transaction(function () use (
            $rideOrder,
            $profile,
            $data
        ) {
            $order = RideOrder::whereKey($rideOrder->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $order->driver_profile_id === $profile->id,
                404
            );

            $next = [
                'diterima' => 'menuju_penjemputan',
                'menuju_penjemputan' => 'perjalanan',
                'perjalanan' => 'selesai',
            ][$order->status] ?? null;

            abort_unless(
                $next === $data['status'],
                422,
                'Perubahan status tidak valid.'
            );

            $order->update([
                'status' => $next,
            ]);

            if ($next === 'selesai') {
                $lockedProfile = $profile->newQuery()
                    ->whereKey($profile->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $anotherActiveRide = RideOrder::where(
                    'driver_profile_id',
                    $lockedProfile->id
                )
                    ->whereIn('status', [
                        'diterima',
                        'menuju_penjemputan',
                        'perjalanan',
                    ])
                    ->exists();

                if (!$anotherActiveRide) {
                    $lockedProfile->update([
                        'status' => 'tersedia',
                    ]);
                }
            }

            return $order->fresh([
                'customer',
                'driverProfile.user',
            ]);
        });

        broadcast(new RideStatusUpdated(
            customerUserId: (int) $result->user_id,
            rideOrderId: (int) $result->id,
            rideCode: (string) $result->code,
            status: (string) $result->status,
        ));

        return response()->json([
            'message' => 'Status perjalanan diperbarui.',
            'data' => $result,
        ]);
    }
}
