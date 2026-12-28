<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\DriverProfile;
use App\Models\Merchant;
use App\Models\Order;
use App\Models\RideOrder;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    /**
     * Ringkasan dashboard operasional Admin.
     *
     * Default periode: awal bulan sampai hari ini.
     * Bisa difilter menggunakan ?from=YYYY-MM-DD&to=YYYY-MM-DD
     */
    public function index(Request $request)
    {
        $data = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);

        $from = isset($data['from'])
            ? Carbon::parse($data['from'])->startOfDay()
            : now()->startOfMonth()->startOfDay();

        $to = isset($data['to'])
            ? Carbon::parse($data['to'])->endOfDay()
            : now()->endOfDay();

        $dateFilter = function ($query) use ($from, $to) {
            $query->whereBetween('created_at', [$from, $to]);
        };

        $orders = Order::query()->where($dateFilter);
        $rides = RideOrder::query()->where($dateFilter);

        $orderStatuses = (clone $orders)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $rideStatuses = (clone $rides)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $driversByStatus = DriverProfile::query()
            ->where('is_active', true)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $recentOrders = (clone $orders)
            ->with(['customer:id,name,phone', 'merchant:id,name'])
            ->latest('created_at')
            ->limit(5)
            ->get([
                'id',
                'code',
                'user_id',
                'merchant_id',
                'total',
                'status',
                'created_at',
            ]);

        $recentRides = (clone $rides)
            ->with([
                'customer:id,name,phone',
                'driverProfile.user:id,name,phone',
            ])
            ->latest('created_at')
            ->limit(5)
            ->get([
                'id',
                'code',
                'user_id',
                'driver_profile_id',
                'service_type',
                'fare',
                'status',
                'created_at',
            ]);

        return response()->json([
            'message' => 'Dashboard Admin berhasil dimuat.',
            'data' => [
                'period' => [
                    'from' => $from->toDateString(),
                    'to' => $to->toDateString(),
                ],

                'users' => [
                    'customers' => User::where('role', 'customer')->count(),
                    'admins' => User::where('role', 'admin')->count(),
                    'owners' => User::where('role', 'owner')->count(),
                    'drivers' => DriverProfile::count(),
                    'active_drivers' => DriverProfile::where('is_active', true)->count(),
                    'merchants' => Merchant::count(),
                    'active_merchants' => Merchant::where('is_active', true)->count(),
                ],

                'orders' => [
                    'total' => (clone $orders)->count(),
                    'menunggu' => (int) ($orderStatuses['menunggu'] ?? 0),
                    'diproses' => (int) ($orderStatuses['diproses'] ?? 0),
                    'diantar' => (int) ($orderStatuses['diantar'] ?? 0),
                    'selesai' => (int) ($orderStatuses['selesai'] ?? 0),
                    'batal' => (int) ($orderStatuses['batal'] ?? 0),
                ],

                'rides' => [
                    'total' => (clone $rides)->count(),
                    'menunggu' => (int) ($rideStatuses['menunggu'] ?? 0),
                    'diterima' => (int) ($rideStatuses['diterima'] ?? 0),
                    'menuju_penjemputan' => (int) ($rideStatuses['menuju_penjemputan'] ?? 0),
                    'perjalanan' => (int) ($rideStatuses['perjalanan'] ?? 0),
                    'selesai' => (int) ($rideStatuses['selesai'] ?? 0),
                    'batal' => (int) ($rideStatuses['batal'] ?? 0),
                    'motor' => (clone $rides)->where('service_type', 'motor')->count(),
                    'mobil' => (clone $rides)->where('service_type', 'mobil')->count(),
                ],

                'drivers' => [
                    'tersedia' => (int) ($driversByStatus['tersedia'] ?? 0),
                    'mengantar' => (int) ($driversByStatus['mengantar'] ?? 0),
                    'offline' => (int) ($driversByStatus['offline'] ?? 0),
                ],

                'recent_orders' => $recentOrders,
                'recent_rides' => $recentRides,
            ],
        ]);
    }
}