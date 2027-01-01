<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Events\RideOfferCreated;
use App\Models\DriverProfile;
use App\Models\DriverRejection;
use App\Models\RideOrder;
use App\Models\RideOrderOffer;
use App\Models\RideDispatchSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RideOrderController extends Controller
{
    /**
     * Menampilkan seluruh pesanan perjalanan untuk Admin.
     */
    public function index(Request $request)
    {
        $query = RideOrder::with([
            'customer',
            'driverProfile.user',
            'offers.driverProfile.user',
        ])->latest();

        // Filter berdasarkan status jika dikirim dari aplikasi.
        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        // Filter berdasarkan jenis layanan Motor atau Mobil.
        if ($request->filled('service_type')) {
            $query->where(
                'service_type',
                $request->query('service_type')
            );
        }

        $page = $query->paginate(20);
        $page->getCollection()->each(fn (RideOrder $r) => $r->setAttribute('rejected_by', DriverRejection::names('ride', $r->id)));

        return response()->json([
            'data' => $page,
        ]);
    }

    /**
     * Menampilkan driver tersedia berdasarkan jenis layanan.
     */
    public function availableDrivers(Request $request)
    {
        $data = $request->validate([
            'service_type' => [
                'required',
                'in:motor,mobil',
            ],
        ]);

        $drivers = DriverProfile::with([
            'user',
            'vehicles',
            'rideDriverLocation',
        ])
            ->where('is_active', true)
            ->where('status', 'tersedia')
            ->whereHas('vehicles', function ($query) use ($data) {
                $query->where('type', $data['service_type'])
                    ->where('status', 'aktif');
            })
            // Driver yang sedang memiliki tawaran aktif
            // tidak ditampilkan sebagai pilihan baru.
            ->whereDoesntHave('rideOrderOffers', function ($query) {
                $query->where('status', 'pending')
                    ->where('expires_at', '>', now());
            })
            ->orderBy('id')
            ->get();

        return response()->json([
            'data' => $drivers,
        ]);
    }

    /**
     * Admin mengirim tawaran perjalanan kepada driver pilihan.
     *
     * Pesanan belum langsung ditugaskan.
     * Driver harus menerima tawaran terlebih dahulu.
     */
    public function offerDriver(Request $request, RideOrder $rideOrder)
    {
        $data = $request->validate([
            'driver_profile_id' => [
                'required',
                'integer',
                'exists:driver_profiles,id',
            ],
        ]);

        $settings = RideDispatchSetting::current();

        $offer = DB::transaction(function () use (
            $request,
            $rideOrder,
            $data,
            $settings
        ) {
            // Kunci pesanan agar tidak ditawarkan bersamaan.
            $order = RideOrder::whereKey($rideOrder->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $order->status === 'menunggu' &&
                !$order->driver_profile_id,
                422,
                'Pesanan sudah ditugaskan atau tidak tersedia.'
            );

            // Cegah pengiriman tawaran ganda untuk pesanan yang sama.
            $hasPendingOffer = $order->offers()
                ->where('status', 'pending')
                ->where('expires_at', '>', now())
                ->exists();

            abort_if(
                $hasPendingOffer,
                422,
                'Pesanan masih memiliki tawaran driver yang aktif. Tunggu sampai tawaran selesai atau kedaluwarsa.'
            );

            $driver = DriverProfile::whereKey(
                $data['driver_profile_id']
            )
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $driver->is_active &&
                $driver->status === 'tersedia',
                422,
                'Driver tidak aktif atau sedang tidak tersedia.'
            );

            // Pastikan driver memiliki kendaraan yang sesuai.
            abort_unless(
                $driver->vehicles()
                    ->where('type', $order->service_type)
                    ->where('status', 'aktif')
                    ->exists(),
                422,
                'Driver tidak memiliki kendaraan aktif yang sesuai layanan.'
            );

            // Cegah satu driver menerima beberapa tawaran aktif.
            $hasOtherPendingOffer = RideOrderOffer::where(
                'driver_profile_id',
                $driver->id
            )
                ->where('status', 'pending')
                ->where('expires_at', '>', now())
                ->exists();

            abort_if(
                $hasOtherPendingOffer,
                422,
                'Driver sedang memiliki tawaran perjalanan lain.'
            );

            // Tawaran manual boleh dikirim ulang oleh Admin setelah
            // tawaran sebelumnya berstatus expired/rejected/cancelled.
            // Tawaran aktif tetap diblokir oleh pemeriksaan di atas.
            $order->offers()
                ->where('driver_profile_id', $driver->id)
                ->where('status', 'pending')
                ->where('expires_at', '<=', now())
                ->update([
                    'status' => 'expired',
                    'updated_at' => now(),
                ]);

            return RideOrderOffer::create([
                'ride_order_id' => $order->id,
                'driver_profile_id' => $driver->id,
                'offered_by' => $request->user()->id,
                'source' => 'manual',
                'status' => 'pending',
                'expires_at' => now()->addMinutes($settings->offer_duration_minutes),
            ]);
        });

        // Broadcast setelah transaksi selesai agar data tawaran sudah tersimpan.
        $offer->load(['rideOrder', 'driverProfile.user']);
        $driverUserId = $offer->driverProfile?->user?->id;

        if ($driverUserId && $offer->rideOrder) {
            broadcast(new RideOfferCreated(
                driverUserId: (int) $driverUserId,
                offerId: (int) $offer->id,
                rideOrderId: (int) $offer->ride_order_id,
                rideCode: (string) $offer->rideOrder->code,
            ));
        }

        return response()->json([
            'message' => 'Tawaran perjalanan berhasil dikirim kepada driver.',
            'data' => $offer->load([
                'rideOrder.customer',
                'driverProfile.user',
            ]),
        ], 201);
    }
}
