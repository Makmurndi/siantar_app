<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use App\Models\RideOrder;
use App\Models\RideTariff;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use App\Models\RideDriverLocation;

class RideOrderController extends Controller
{
    /**
     * Menentukan kategori tarif berdasarkan waktu pemesanan.
     *
     * Malam: 21.00 - 04.59
     * Reguler: 05.00 - 20.59
     */

    /**
     * Pelanggan mengambil lokasi driver pada pesanan miliknya.
     */
    public function tracking(Request $request, RideOrder $rideOrder)
    {
        abort_unless(
            (int) $rideOrder->user_id === (int) $request->user()->id,
            404,
            'Pesanan tidak ditemukan.'
        );

        $rideOrder->load(['driverProfile.user', 'driverProfile.vehicles']);

        $location = null;

        if ($rideOrder->driver_profile_id) {
            $location = RideDriverLocation::where(
                'driver_profile_id',
                $rideOrder->driver_profile_id
            )
                ->where('ride_order_id', $rideOrder->id)
                ->first();
        }

        return response()->json([
            'data' => [
                'code' => $rideOrder->code,
                'status' => $rideOrder->status,

                // Jenis kendaraan: motor atau mobil.
                'service_type' => $rideOrder->service_type,

                'pickup' => [
                    'address' => $rideOrder->pickup_address,
                    'latitude' => (float) $rideOrder->pickup_latitude,
                    'longitude' => (float) $rideOrder->pickup_longitude,
                ],

                'destination' => [
                    'address' => $rideOrder->destination_address,
                    'latitude' => (float) $rideOrder->destination_latitude,
                    'longitude' => (float) $rideOrder->destination_longitude,
                ],

                'driver' => $rideOrder->driverProfile ? [
                    'name' => $rideOrder->driverProfile->user?->name,
                    'phone' => $rideOrder->driverProfile->user?->phone,
                    'photo_url' => $rideOrder->driverProfile->photo_url,
                    'vehicle' => $rideOrder->driverProfile->vehicles
                        ->firstWhere('type', $rideOrder->service_type)
                        ?->only(['plate_number', 'brand', 'color']),
                    'location' => $location ? [
                        'latitude' => (float) $location->latitude,
                        'longitude' => (float) $location->longitude,
                        'accuracy' => $location->accuracy,
                        'recorded_at' => $location->recorded_at,
                    ] : null,
                ] : null,
            ],
        ]);
    }

    private function getAutomaticCategory(): string
    {
        $hour = (int) now()->format('H');

        return ($hour >= 21 || $hour < 5)
            ? 'malam'
            : 'reguler';
    }

    /**
     * Daftar pesanan perjalanan milik pelanggan.
     */
    public function index(Request $request)
    {
        $orders = RideOrder::where(
            'user_id',
            $request->user()->id
        )
            ->with(['driverProfile.user', 'driverProfile.vehicles', 'payments', 'rating'])
            ->latest()
            ->paginate(15);

        $orders->getCollection()->each(fn ($ride) => $ride->driverProfile?->append('photo_url'));

        return response()->json([
            'data' => $orders,
        ]);
    }

    private function roadRoute(array $data): array
    {
        try {
            $route = app(\App\Services\RouteDistanceService::class)->route(
                (float) $data['pickup_latitude'],
                (float) $data['pickup_longitude'],
                (float) $data['destination_latitude'],
                (float) $data['destination_longitude']
            );
        } catch (\Throwable $e) {
            report($e);
            abort(503, 'Rute jalan sedang tidak tersedia. Coba lagi sebentar.');
        }

        abort_if($route['distance_km'] < 0.1, 422, 'Jarak tujuan terlalu dekat.');
        abort_if($route['distance_km'] > 150, 422, 'Jarak tujuan lebih dari 150 km.');

        return $route;
    }

    /**
     * Estimasi tarif perjalanan.
     */
    public function estimate(Request $request)
    {
        $data = $request->validate([
            'service_type' => [
                'required',
                Rule::in(['motor', 'mobil']),
            ],
            'pickup_latitude' => ['required', 'numeric', 'between:-90,90'],
            'pickup_longitude' => ['required', 'numeric', 'between:-180,180'],
            'destination_latitude' => ['required', 'numeric', 'between:-90,90'],
            'destination_longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $route = $this->roadRoute($data);

        $category = $this->getAutomaticCategory();

        $tariff = RideTariff::where(
            'service_type',
            $data['service_type']
        )
            ->where('category', $category)
            ->first();

        abort_unless(
            $tariff,
            503,
            'Tarif perjalanan belum tersedia.'
        );

        abort_if(
            $tariff->rate_per_km <= 0,
            503,
            'Harga tarif perjalanan belum diatur oleh admin.'
        );

        $distance = $route['distance_km'];
        $fare = $tariff->calculate($distance);

        return response()->json([
            'service_type' => $data['service_type'],
            'distance_km' => $distance,
            'route' => $route['points'],
            'fare' => $fare,
            'service_fee' => ($setting = \App\Models\ServiceFeeSetting::current())->charge(),
            'ppn_amount' => $setting->ppn(),
            'total_amount' => $fare + $setting->charge() + $setting->ppn(),
            'tariff' => $tariff->display_name,
            'tariff_category' => $category,
            'rate_per_km' => $tariff->rate_per_km,
            'tariff_selected_at' => now()->toDateTimeString(),
        ]);
    }

    /**
     * Membuat pesanan perjalanan.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'service_type' => [
                'required',
                Rule::in(['motor', 'mobil']),
            ],

            'pickup_address' => [
                'required',
                'string',
                'max:500',
            ],

            'pickup_latitude' => [
                'required',
                'numeric',
                'between:-90,90',
            ],

            'pickup_longitude' => [
                'required',
                'numeric',
                'between:-180,180',
            ],

            'destination_address' => [
                'required',
                'string',
                'max:500',
            ],

            'destination_latitude' => [
                'required',
                'numeric',
                'between:-90,90',
            ],

            'destination_longitude' => [
                'required',
                'numeric',
                'between:-180,180',
            ],

            'payment_method' => ['nullable', Rule::in(['tunai', 'qris', 'dana', 'ovo', 'gopay', 'transfer'])],

            'notes' => [
                'nullable',
                'string',
                'max:500',
            ],
        ]);

        // Jarak dihitung server, bukan diambil dari aplikasi.
        $data['distance_km'] = $this->roadRoute($data)['distance_km'];

        $order = DB::transaction(function () use (
            $data,
            $request
        ) {
            // Waktu pemesanan menjadi dasar kategori tarif.
            $selectedAt = now();

            $hour = (int) $selectedAt->format('H');

            $category = ($hour >= 21 || $hour < 5)
                ? 'malam'
                : 'reguler';

            // Ambil tarif sesuai kendaraan dan kategori.
            $tariff = RideTariff::where(
                'service_type',
                $data['service_type']
            )
                ->where('category', $category)
                ->lockForUpdate()
                ->first();

            abort_unless(
                $tariff,
                503,
                'Tarif perjalanan belum tersedia.'
            );

            abort_if(
                $tariff->rate_per_km <= 0,
                503,
                'Harga tarif perjalanan belum diatur oleh admin.'
            );

            $distance = (float) $data['distance_km'];

            $fare = $tariff->calculate($distance);

            $method = $data['payment_method'] ?? 'tunai';
            unset($data['payment_method']);

            $ride = RideOrder::create($data + [
                'code' => 'RIDE-' . Str::upper(Str::random(8)),
                'user_id' => $request->user()->id,

                // Tarif dan harga disimpan sebagai snapshot.
                'ride_tariff_id' => $tariff->id,
                'tariff_name' => $tariff->display_name,
                'tariff_category' => $category,
                'rate_per_km' => $tariff->rate_per_km,
                'tariff_selected_at' => $selectedAt,

                'fare' => $fare,
                'status' => 'menunggu',
                'awaiting_payment' => $method !== 'tunai',
            ]);

            $ride->payments()->create(['method' => $method, 'amount' => $ride->total_amount, 'status' => 'belum_bayar']);

            return $ride;
        });

        return response()->json([
            'message' => 'Pesanan perjalanan berhasil dibuat.',
            'data' => $order,
        ], 201);
    }

    /**
     * Pelanggan membatalkan pesanan.
     */
    public function cancel(Request $request, RideOrder $rideOrder)
    {
        abort_unless(
            (int) $rideOrder->user_id === (int) $request->user()->id,
            404
        );

        abort_unless(
            $rideOrder->status === 'menunggu',
            422,
            'Pesanan sudah diterima driver dan tidak bisa dibatalkan dari aplikasi.'
        );

        $rideOrder->update([
            'status' => 'batal',
        ]);
        $rideOrder->payments()->where('status', 'belum_bayar')->update(['status' => 'gagal']);

        return response()->json([
            'message' => 'Pesanan dibatalkan.',
            'data' => $rideOrder,
        ]);
    }
}