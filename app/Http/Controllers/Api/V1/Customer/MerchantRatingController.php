<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class MerchantRatingController extends Controller
{
    public function store(Request $request, Order $order)
    {
        abort_unless($order->user_id === $request->user()->id, 404);
        abort_unless($order->status === 'selesai', 422, 'Resto hanya bisa dinilai setelah pesanan selesai.');

        $data = $request->validate([
            'score' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:500'],
        ]);

        $rating = $order->rating;
        if ($rating && $rating->merchant_score !== null) {
            abort(409, 'Resto pada pesanan ini sudah pernah dinilai.');
        }

        if ($rating) {
            $rating->update([
                'merchant_id' => $order->merchant_id,
                'merchant_score' => $data['score'],
                'merchant_comment' => $data['comment'] ?? null,
            ]);
        } else {
            $rating = $order->rating()->create([
                'user_id' => $request->user()->id,
                'merchant_id' => $order->merchant_id,
                'driver_profile_id' => null,
                'score' => 0,
                'merchant_score' => $data['score'],
                'merchant_comment' => $data['comment'] ?? null,
            ]);
        }

        return response()->json(['message' => 'Terima kasih atas penilaian resto.', 'data' => $rating], 201);
    }
}
