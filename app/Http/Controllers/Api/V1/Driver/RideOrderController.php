<?php

namespace App\Http\Controllers\Api\V1\Driver;

use App\Http\Controllers\Controller;
use App\Models\RideOrder;
use App\Models\RideOrderOffer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class RideOrderController extends Controller
{
    /**
     * Menampilkan tawaran untuk driver yang sedang login.
     */
    public function offers(Request $request)
    {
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
                $order->status === 'menunggu' &&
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

            // Batalkan tawaran lain untuk pesanan yang sama.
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

        return response()->json([
            'message' => 'Tawaran diterima. Pesanan berhasil ditugaskan.',
            'data' => $result,
        ]);
    }

    /**
     * Driver menolak tawaran.
     */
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
            ->whereNull('driver_profile_id')
            ->whereIn('service_type', $types)
            ->whereDoesntHave('offers')
            ->oldest()
            ->paginate(20);

        return response()->json(['data' => $orders]);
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
                ->with('customer')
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
                $order->status === 'menunggu' &&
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

        return response()->json([
            'message' => 'Status perjalanan diperbarui.',
            'data' => $result,
        ]);
    }
}
