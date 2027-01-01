<?php

namespace App\Http\Controllers\Api\V1\Driver;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function show(Request $request): UserResource
    {
        return new UserResource($request->user()->load('driverProfile.vehicles'));
    }

    /** Driver hanya boleh berpindah antara "tersedia" dan "offline". Status "mengantar" diatur sistem. */
    public function updateStatus(Request $request): JsonResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(['tersedia', 'offline'])]]);
        $profile = $request->user()->driverProfile;
        abort_if($profile->status === 'mengantar', 422, 'Selesaikan pesanan yang sedang diantar dulu.');
        $profile->update(['status' => $data['status']]);

        return response()->json(['status' => $profile->status]);
    }

    /** ?from=2026-12-01&to=2026-12-31 (default: bulan ini). Ringkasan pesanan selesai. */
    public function earnings(Request $request): JsonResponse
    {
        $request->validate(['from' => ['nullable', 'date'], 'to' => ['nullable', 'date']]);
        $profile = $request->user()->driverProfile;
        $from = now()->parse($request->query('from', now()->startOfMonth()))->startOfDay();
        $to = now()->parse($request->query('to', now()))->endOfDay();

        $orders = Order::where('driver_profile_id', $profile->id)->where('status', 'selesai')->whereBetween('created_at', [$from, $to]);

        $rides = \App\Models\RideOrder::where('driver_profile_id', $profile->id)->where('status', 'selesai')->whereBetween('created_at', [$from, $to]);

        $foodIncome = (int) (clone $orders)->sum('delivery_fee');
        $rideIncome = (int) (clone $rides)->sum('fare');

        return response()->json([
            'total_income' => $foodIncome + $rideIncome,
            'food_income' => $foodIncome,
            'ride_income' => $rideIncome,
            'food_count' => (clone $orders)->count(),
            'ride_count' => (clone $rides)->count(),
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'deliveries' => (clone $orders)->count(),
            'total_delivery_fee' => (int) (clone $orders)->sum('delivery_fee'),
            'total_distance_km' => round((float) (clone $orders)->sum('distance_km') + (float) (clone $rides)->sum('distance_km'), 1),
            'average_rating' => $profile->ratings()->avg('score') ? round($profile->ratings()->avg('score'), 1) : null,
        ]);
    }
}