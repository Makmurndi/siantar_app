<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Models\DriverProfile;
use App\Models\Merchant;
use App\Models\DriverRejection;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ManagementController extends Controller
{
    private const ORDER_WITH = [
        'merchant',
        'customer',
        'driverProfile.user',
        'driverProfile.vehicles',
        'items',
        'payments',
        'statusHistories',
        'rating',
    ];

    public function orders(Request $request)
    {
        $query = Order::query()
            ->with(['merchant:id,name,phone', 'customer:id,name,phone', 'driverProfile.user:id,name,phone'])
            ->withCount('items')
            ->latest('created_at');

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        if ($request->filled('q')) {
            $term = trim((string) $request->query('q'));
            $query->where(function ($builder) use ($term) {
                $builder->where('code', 'like', "%{$term}%")
                    ->orWhereHas('customer', fn ($user) => $user->where('name', 'like', "%{$term}%")
                        ->orWhere('phone', 'like', "%{$term}%"))
                    ->orWhereHas('merchant', fn ($merchant) => $merchant->where('name', 'like', "%{$term}%"));
            });
        }

        $page = $query->paginate(20);
        $page->getCollection()->each(fn (Order $o) => $o->setAttribute('rejected_by', DriverRejection::names('food', $o->id)));

        return response()->json(['data' => $page]);
    }

    public function showOrder(Order $order): OrderResource
    {
        return new OrderResource($order->load(self::ORDER_WITH));
    }

    public function confirmPayment(Order $order, Payment $payment): OrderResource
    {
        abort_unless($payment->order_id === $order->id, 404, 'Pembayaran tidak ditemukan untuk pesanan ini.');
        abort_unless($payment->status === 'belum_bayar', 422, 'Pembayaran ini sudah diproses.');
        abort_unless($payment->method !== 'tunai', 422, 'Pembayaran tunai diproses otomatis saat pesanan selesai.');

        DB::transaction(function () use ($payment) {
            $payment->update(['status' => 'lunas']);
        });

        return new OrderResource($order->fresh()->load(self::ORDER_WITH));
    }

    public function drivers(Request $request)
    {
        $query = DriverProfile::query()
            ->with(['user:id,name,email,phone,is_active', 'vehicles'])
            ->withCount('orders')
            ->withAvg('ratings', 'score')
            ->latest('id');

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }
        if ($request->has('active')) {
            $query->where('is_active', filter_var($request->query('active'), FILTER_VALIDATE_BOOLEAN));
        }
        if ($request->filled('q')) {
            $term = trim((string) $request->query('q'));
            $query->whereHas('user', fn ($user) => $user->where('name', 'like', "%{$term}%")
                ->orWhere('phone', 'like', "%{$term}%"));
        }

        return response()->json(['data' => $query->paginate(30)]);
    }

    public function updateDriver(Request $request, DriverProfile $driverProfile)
    {
        $data = $request->validate(['is_active' => ['required', 'boolean']]);

        abort_if(
            ! $data['is_active'] && $driverProfile->status === 'mengantar',
            422,
            'Driver sedang mengantar pesanan. Selesaikan pesanan terlebih dahulu.'
        );

        $driverProfile->update([
            'is_active' => $data['is_active'],
            'status' => $data['is_active'] ? $driverProfile->status : 'offline',
        ]);

        return response()->json([
            'message' => 'Status driver berhasil diperbarui.',
            'data' => $driverProfile->fresh()->load(['user:id,name,email,phone,is_active', 'vehicles']),
        ]);
    }

    public function customers(Request $request)
    {
        $query = User::query()->where('role', 'customer')
            ->withCount('orders')->latest('id');

        if ($request->has('active')) {
            $query->where('is_active', filter_var($request->query('active'), FILTER_VALIDATE_BOOLEAN));
        }
        if ($request->filled('q')) {
            $term = trim((string) $request->query('q'));
            $query->where(fn ($builder) => $builder->where('name', 'like', "%{$term}%")
                ->orWhere('email', 'like', "%{$term}%")
                ->orWhere('phone', 'like', "%{$term}%"));
        }

        return response()->json(['data' => $query->paginate(30)]);
    }

    public function updateCustomer(Request $request, User $user)
    {
        abort_unless($user->role === 'customer', 404);
        $data = $request->validate(['is_active' => ['required', 'boolean']]);
        $user->update(['is_active' => $data['is_active']]);

        return response()->json([
            'message' => 'Status pelanggan berhasil diperbarui.',
            'data' => $user->only(['id', 'name', 'email', 'phone', 'is_active']),
        ]);
    }

    public function merchants(Request $request)
    {
        $query = Merchant::query()->withCount('products')->latest('id');

        if ($request->has('active')) {
            $query->where('is_active', filter_var($request->query('active'), FILTER_VALIDATE_BOOLEAN));
        }
        if ($request->filled('q')) {
            $term = trim((string) $request->query('q'));
            $query->where(fn ($builder) => $builder->where('name', 'like', "%{$term}%")
                ->orWhere('phone', 'like', "%{$term}%"));
        }

        return response()->json(['data' => $query->paginate(30)]);
    }

    public function updateMerchant(Request $request, Merchant $merchant)
    {
        $data = $request->validate(['is_active' => ['required', 'boolean']]);
        $merchant->update(['is_active' => $data['is_active']]);

        return response()->json([
            'message' => 'Status mitra berhasil diperbarui.',
            'data' => $merchant->fresh(),
        ]);
    }
}
