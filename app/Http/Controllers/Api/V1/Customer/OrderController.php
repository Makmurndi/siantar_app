<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use App\Events\MerchantOrderCreated;
use App\Http\Resources\OrderResource;
use App\Models\{FoodProduct, Merchant, Order, Payment, Rating, Tariff};
use App\Services\RouteDistanceService;
use Throwable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    private const WITH = ['merchant', 'driverProfile.user', 'driverProfile.vehicles', 'items.rating', 'payments', 'statusHistories', 'rating'];

    public function index(Request $request)
    {
        Order::expireOverdue();
        $orders = Order::where('user_id', $request->user()->id)
            ->with(self::WITH)
            ->when($request->query('status'), fn ($q, $v) => $q->where('status', $v))
            ->latest('id')->paginate(15);

        return OrderResource::collection($orders);
    }

    public function show(Request $request, Order $order): OrderResource
    {
        Order::expireOverdue();
        $order->refresh();
        return new OrderResource($this->milik($request, $order)->load(self::WITH));
    }

    public function store(Request $request, RouteDistanceService $routeDistance)
    {
        $data = $request->validate([
            'merchant_id' => ['required', 'integer', 'exists:merchants,id'],
            'delivery_address' => ['required', 'string', 'max:500'],
            'delivery_latitude' => ['required', 'numeric', 'between:-90,90'],
            'delivery_longitude' => ['required', 'numeric', 'between:-180,180'],
            'notes' => ['nullable', 'string', 'max:500'],
            'payment_method' => ['required', Rule::in(array_keys(Payment::METHOD))],
            'items' => ['required', 'array', 'min:1', 'max:30'],
            'items.*.food_product_id' => ['required', 'integer', 'distinct'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:50'],
        ]);

        $merchant = Merchant::findOrFail($data['merchant_id']);
        abort_unless($merchant->isOpenNow(), 422, 'Mitra sedang tutup.');
        abort_unless(Tariff::current(), 503, 'Tarif ongkir belum diatur.');
        abort_if($merchant->latitude === null || $merchant->longitude === null, 422, 'Lokasi toko belum ditentukan. Hubungi Admin/Mitra.');
        try {
            $distanceKm = $routeDistance->drivingKm((float) $merchant->latitude, (float) $merchant->longitude, (float) $data['delivery_latitude'], (float) $data['delivery_longitude']);
        } catch (Throwable $e) {
            abort(503, $e->getMessage());
        }

        // Hanya menu milik mitra tersebut yang masih tersedia; harga selalu diambil dari server.
        $ids = collect($data['items'])->pluck('food_product_id');
        $products = FoodProduct::where('merchant_id', $merchant->id)->where('is_available', true)->whereIn('id', $ids)->get()->keyBy('id');
        abort_unless($products->count() === $ids->count(), 422, 'Ada menu yang tidak tersedia atau bukan milik mitra ini.');

        $order = DB::transaction(function () use ($request, $data, $merchant, $products, $distanceKm) {
            $order = Order::create([
                'user_id' => $request->user()->id,
                'merchant_id' => $merchant->id,
                'delivery_address' => $data['delivery_address'],
                'distance_km' => $distanceKm,
                'delivery_latitude' => $data['delivery_latitude'],
                'delivery_longitude' => $data['delivery_longitude'],
                'notes' => $data['notes'] ?? null,
                'status' => 'menunggu',
            ]);
            foreach ($data['items'] as $row) {
                $p = $products[$row['food_product_id']];
                $order->items()->create(['food_product_id' => $p->id, 'name' => $p->name, 'price' => $p->price, 'quantity' => $row['quantity']]);
            }
            $order->recalculate();
            if ($data['payment_method'] !== 'tunai') {
                $order->update(['awaiting_payment' => true, 'merchant_deadline_at' => null]);
            }
            $order->payments()->create(['method' => $data['payment_method'], 'amount' => $order->total, 'status' => 'belum_bayar']);

            return $order;
        });

        // Broadcast setelah transaksi tersimpan agar Mitra langsung menerima pesanan baru.
        if ($merchant->user_id && ! $order->awaiting_payment) {
            MerchantOrderCreated::dispatch((int) $merchant->user_id, (int) $order->id, (string) $order->code);
        }

        return (new OrderResource($order->load(self::WITH)))->response()->setStatusCode(201);
    }

    /** Pesanan hanya bisa dibatalkan selama masih "menunggu" (belum diambil driver). */
    public function cancel(Request $request, Order $order): OrderResource
    {
        $this->milik($request, $order);
        abort_unless($order->status === 'menunggu', 422, 'Pesanan sudah diproses dan tidak bisa dibatalkan.');

        DB::transaction(function () use ($order) {
            $order->update(['status' => 'batal']);
            $order->payments()->where('status', 'belum_bayar')->update(['status' => 'gagal']);
        });

        return new OrderResource($order->load(self::WITH));
    }

    /** Catat pembayaran non-tunai (nomor referensi/bukti). Konfirmasi lunas dilakukan admin. */
    public function pay(Request $request, Order $order): OrderResource
    {
        $this->milik($request, $order);
        $data = $request->validate([
            'method' => ['required', Rule::in(array_keys(Payment::METHOD))],
            'reference' => ['nullable', 'string', 'max:100'],
        ]);
        abort_if($order->status === 'batal', 422, 'Pesanan sudah dibatalkan.');
        abort_if($order->paid_amount >= $order->total, 422, 'Pesanan sudah lunas.');

        $order->payments()->where('status', 'belum_bayar')->update(['status' => 'gagal']); // ganti metode = percobaan lama gugur
        $order->payments()->create(['method' => $data['method'], 'amount' => $order->total, 'status' => 'belum_bayar', 'reference' => $data['reference'] ?? null]);

        return new OrderResource($order->load(self::WITH));
    }

    public function rate(Request $request, Order $order)
    {
        $this->milik($request, $order);
        $data = $request->validate(['score' => ['required', 'integer', 'between:1,5'], 'comment' => ['nullable', 'string', 'max:500']]);
        abort_unless($order->status === 'selesai' && $order->driver_profile_id, 422, 'Hanya pesanan selesai yang bisa dinilai.');
        abort_if($order->rating()->where('score', '>', 0)->exists(), 409, 'Pesanan ini sudah dinilai.');

        $order->rating()->updateOrCreate([], [
            'user_id' => $request->user()->id,
            'driver_profile_id' => $order->driver_profile_id,
            'score' => $data['score'],
            'comment' => $data['comment'] ?? null,
        ]);

        return (new OrderResource($order->load(self::WITH)))->response()->setStatusCode(201);
    }

    /** Pelanggan hanya boleh mengakses pesanannya sendiri (404 agar tidak membocorkan kode lain). */
    private function milik(Request $request, Order $order): Order
    {
        abort_unless($order->user_id === $request->user()->id, 404);

        return $order;
    }
}
