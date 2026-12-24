<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use App\Models\{RideOrder, Tariff};
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class RideOrderController extends Controller
{
    public function index(Request $request)
    {
        return response()->json(['data' => RideOrder::where('user_id', $request->user()->id)->with('driverProfile.user')->latest()->paginate(15)]);
    }

    public function estimate(Request $request)
    {
        $data = $request->validate([
            'service_type' => ['required', Rule::in(['motor', 'mobil'])],
            'distance_km' => ['required', 'numeric', 'min:0.1', 'max:150'],
        ]);
        $tariff = Tariff::current();
        abort_unless($tariff, 503, 'Tarif belum diatur oleh admin.');
        $multiplier = $data['service_type'] === 'mobil' ? 2 : 1;
        return response()->json(['distance_km' => (float) $data['distance_km'], 'fare' => $tariff->calculate((float) $data['distance_km']) * $multiplier, 'tariff' => $tariff->name]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'service_type' => ['required', Rule::in(['motor', 'mobil'])],
            'pickup_address' => ['required', 'string', 'max:500'],
            'pickup_latitude' => ['required', 'numeric', 'between:-90,90'],
            'pickup_longitude' => ['required', 'numeric', 'between:-180,180'],
            'destination_address' => ['required', 'string', 'max:500'],
            'destination_latitude' => ['required', 'numeric', 'between:-90,90'],
            'destination_longitude' => ['required', 'numeric', 'between:-180,180'],
            'distance_km' => ['required', 'numeric', 'min:0.1', 'max:150'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);
        $tariff = Tariff::current();
        abort_unless($tariff, 503, 'Tarif belum diatur oleh admin.');
        $fare = $tariff->calculate((float) $data['distance_km']) * ($data['service_type'] === 'mobil' ? 2 : 1);
        $order = RideOrder::create($data + [
            'code' => 'RIDE-' . Str::upper(Str::random(8)),
            'user_id' => $request->user()->id,
            'fare' => $fare,
            'status' => 'menunggu',
        ]);
        return response()->json(['message' => 'Pesanan perjalanan berhasil dibuat.', 'data' => $order], 201);
    }

    public function cancel(Request $request, RideOrder $rideOrder)
    {
        abort_unless($rideOrder->user_id === $request->user()->id, 404);
        abort_unless($rideOrder->status === 'menunggu', 422, 'Pesanan sudah diterima driver dan tidak bisa dibatalkan dari aplikasi.');
        $rideOrder->update(['status' => 'batal']);
        return response()->json(['message' => 'Pesanan dibatalkan.', 'data' => $rideOrder]);
    }
}
