<?php

namespace App\Http\Controllers\Api\V1\Driver;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Models\DriverRejection;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    private const WITH = ['merchant', 'customer', 'driverProfile.user', 'driverProfile.vehicles', 'items', 'payments', 'statusHistories'];

    /** Tawaran (dari sistem atau Admin) untuk driver ini, setelah warung menerima pesanan. */
    public function available(Request $request)
    {
        $orders = Order::where('status', 'diproses')->whereNull('driver_profile_id')
            ->where('offered_driver_id', $request->user()->driverProfile->id)
            ->where('offer_expires_at', '>', now())
            // Selama masih ada pesanan berjalan, tidak ada tawaran baru.
            ->when($request->user()->driverProfile->sedangBertugas(), fn ($q) => $q->whereRaw('1 = 0'))
            ->with(['merchant', 'items'])->oldest('id')->paginate(20);

        return OrderResource::collection($orders);
    }

    /** Riwayat/pesanan milik driver ini. ?status=diantar */
    public function mine(Request $request)
    {
        $orders = Order::where('driver_profile_id', $request->user()->driverProfile->id)
            ->with(['merchant', 'customer', 'items', 'rating'])
            ->when($request->query('status'), fn ($q, $v) => $q->where('status', $v))
            ->latest('id')->paginate(15);

        return OrderResource::collection($orders);
    }

    public function show(Request $request, Order $order): OrderResource
    {
        $this->bolehLihat($request, $order);

        return new OrderResource($order->load(self::WITH));
    }

    /** Driver mengambil pesanan. Dikunci di database agar dua driver tidak bisa mengambil pesanan yang sama. */
    public function accept(Request $request, Order $order): OrderResource
    {
        $profile = $request->user()->driverProfile;
        abort_unless($profile->is_active, 403, 'Profil driver tidak aktif.');
        abort_unless($profile->status === 'tersedia', 422, 'Ubah status ke "tersedia" dan selesaikan pesanan aktif dulu.');

        DB::transaction(function () use ($order, $profile) {
            $fresh = Order::whereKey($order->id)->lockForUpdate()->first();
            abort_unless($fresh->status === 'diproses' && ! $fresh->driver_profile_id
                && (int) $fresh->offered_driver_id === (int) $profile->id
                && $fresh->offer_expires_at?->isFuture(), 409, 'Tawaran sudah tidak berlaku.');
            $fresh->update(['driver_profile_id' => $profile->id, 'offered_driver_id' => null, 'offer_expires_at' => null]);
            $profile->update(['status' => 'mengantar']);
        });

        return new OrderResource($order->refresh()->load(self::WITH));
    }

    /** Driver menolak tawaran: dicatat untuk Admin, pesanan bisa ditawarkan ke driver lain. */
    public function reject(Request $request, Order $order)
    {
        $profile = $request->user()->driverProfile;

        DB::transaction(function () use ($order, $profile) {
            $fresh = Order::whereKey($order->id)->lockForUpdate()->first();
            abort_unless($fresh->status === 'diproses' && ! $fresh->driver_profile_id
                && (int) $fresh->offered_driver_id === (int) $profile->id, 409, 'Tawaran sudah tidak berlaku.');
            $fresh->update(['offered_driver_id' => null, 'offer_expires_at' => null]);
            DriverRejection::record('food', $fresh->id, $profile->id);
        });

        return response()->json(['message' => 'Pesanan ditolak.']);
    }

    /** diproses -> diantar -> selesai. Saat selesai, pembayaran tunai otomatis lunas dan driver kembali "tersedia". */
    public function updateStatus(Request $request, Order $order): OrderResource
    {
        $profile = $request->user()->driverProfile;
        abort_unless($order->driver_profile_id === $profile->id, 404);
        $data = $request->validate(['status' => ['required', Rule::in(['diantar', 'selesai'])]]);

        $next = ['diproses' => 'diantar', 'diantar' => 'selesai'][$order->status] ?? null;
        abort_unless($next && $next === $data['status'], 422, "Status tidak valid. Dari \"{$order->status}\" hanya bisa ke \"" . ($next ?? '-') . '".');

        DB::transaction(function () use ($order, $profile, $next) {
            $order->update(['status' => $next]);
            if ($next === 'selesai') {
                $order->payments()->where('method', 'tunai')->where('status', 'belum_bayar')->get()->each->update(['status' => 'lunas']);
                $profile->update(['status' => 'tersedia']);
            }
        });

        return new OrderResource($order->refresh()->load(self::WITH));
    }

    /** Driver boleh melihat pesanan miliknya, atau yang sedang ditawarkan kepadanya. */
    private function bolehLihat(Request $request, Order $order): void
    {
        $mine = $order->driver_profile_id === $request->user()->driverProfile->id;
        $offered = $order->status === 'diproses' && ! $order->driver_profile_id
            && (int) $order->offered_driver_id === (int) $request->user()->driverProfile->id
            && $order->offer_expires_at?->isFuture();
        abort_unless($mine || $offered, 404);
    }
}
