<?php

namespace App\Http\Controllers\Api\V1\Driver;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    private const WITH = ['merchant', 'customer', 'driverProfile.user', 'driverProfile.vehicles', 'items', 'payments', 'statusHistories'];

    /** Pesanan yang belum diambil siapa pun. */
    public function available()
    {
        $orders = Order::where('status', 'menunggu')->whereNull('driver_profile_id')
            ->with(['merchant', 'items'])->oldest('id')->paginate(20);

        return OrderResource::collection($orders);
    }

    /** Riwayat/pesanan milik driver ini. ?status=diantar */
    public function mine(Request $request)
    {
        $orders = Order::where('driver_profile_id', $request->user()->driverProfile->id)
            ->with(['merchant', 'customer', 'items'])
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
            abort_unless($fresh->status === 'menunggu' && ! $fresh->driver_profile_id, 409, 'Pesanan sudah diambil driver lain.');
            $fresh->update(['driver_profile_id' => $profile->id, 'status' => 'diproses']);
            $profile->update(['status' => 'mengantar']);
        });

        return new OrderResource($order->refresh()->load(self::WITH));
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

    /** Driver boleh melihat pesanan miliknya, atau pesanan yang masih menunggu. */
    private function bolehLihat(Request $request, Order $order): void
    {
        $mine = $order->driver_profile_id === $request->user()->driverProfile->id;
        abort_unless($mine || ($order->status === 'menunggu' && ! $order->driver_profile_id), 404);
    }
}
