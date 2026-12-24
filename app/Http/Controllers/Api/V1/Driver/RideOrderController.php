<?php

namespace App\Http\Controllers\Api\V1\Driver;

use App\Http\Controllers\Controller;
use App\Models\RideOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class RideOrderController extends Controller
{
    public function available(Request $request)
    {
        $profile = $request->user()->driverProfile;
        abort_unless($profile && $profile->is_active, 403, 'Profil driver tidak aktif.');
        $types = $profile->vehicles()->where('status', 'aktif')->pluck('type');
        return response()->json(['data' => RideOrder::where('status', 'menunggu')->whereNull('driver_profile_id')->whereIn('service_type', $types)->oldest()->paginate(20)]);
    }

    public function mine(Request $request)
    {
        $profile = $request->user()->driverProfile;
        abort_unless($profile, 403, 'Profil driver tidak ditemukan.');
        return response()->json(['data' => RideOrder::where('driver_profile_id', $profile->id)->latest()->paginate(20)]);
    }

    public function accept(Request $request, RideOrder $rideOrder)
    {
        $profile = $request->user()->driverProfile;
        abort_unless($profile && $profile->is_active && $profile->status === 'tersedia', 422, 'Driver harus aktif dan berstatus tersedia.');
        abort_unless($profile->vehicles()->where('type', $rideOrder->service_type)->where('status', 'aktif')->exists(), 403, 'Kendaraan tidak sesuai layanan.');
        DB::transaction(function () use ($rideOrder, $profile) {
            $order = RideOrder::whereKey($rideOrder->id)->lockForUpdate()->firstOrFail();
            abort_unless($order->status === 'menunggu' && !$order->driver_profile_id, 409, 'Pesanan sudah diambil driver lain.');
            $order->update(['driver_profile_id' => $profile->id, 'status' => 'diterima']);
            $profile->update(['status' => 'mengantar']);
        });
        return response()->json(['message' => 'Pesanan berhasil diterima.', 'data' => $rideOrder->refresh()]);
    }

    public function updateStatus(Request $request, RideOrder $rideOrder)
    {
        $profile = $request->user()->driverProfile;
        abort_unless($profile && $rideOrder->driver_profile_id === $profile->id, 404);
        $data = $request->validate(['status' => ['required', Rule::in(['menuju_penjemputan', 'perjalanan', 'selesai'])]]);
        $next = ['diterima' => 'menuju_penjemputan', 'menuju_penjemputan' => 'perjalanan', 'perjalanan' => 'selesai'][$rideOrder->status] ?? null;
        abort_unless($next === $data['status'], 422, 'Perubahan status tidak valid.');
        $rideOrder->update(['status' => $next]);
        if ($next === 'selesai') $profile->update(['status' => 'tersedia']);
        return response()->json(['message' => 'Status perjalanan diperbarui.', 'data' => $rideOrder]);
    }
}
