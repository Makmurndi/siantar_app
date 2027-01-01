<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use App\Models\{ItemRating, Order, Rating, RideOrder};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Penilaian pelanggan: driver, warung, dan tiap menu. */
class ReviewController extends Controller
{
    public function food(Request $request, Order $order)
    {
        abort_unless((int) $order->user_id === (int) $request->user()->id, 404);
        abort_unless($order->status === 'selesai', 422, 'Pesanan hanya bisa dinilai setelah selesai.');

        $data = $request->validate([
            'merchant_score' => ['required', 'integer', 'between:1,5'],
            'driver_score' => ['nullable', 'integer', 'between:1,5'],
            'driver_comment' => ['nullable', 'string', 'max:500'],
            'merchant_comment' => ['nullable', 'string', 'max:500'],
            'items' => ['nullable', 'array'],
            'items.*' => ['integer', 'between:1,5'],
        ]);

        DB::transaction(function () use ($data, $order, $request) {
            $rating = Rating::where('order_id', $order->id)->lockForUpdate()->first()
                ?? new Rating(['order_id' => $order->id, 'score' => 0]);
            abort_if($rating->merchant_score !== null, 409, 'Pesanan ini sudah dinilai.');

            $rating->fill([
                'user_id' => $request->user()->id,
                'merchant_id' => $order->merchant_id,
                'merchant_score' => $data['merchant_score'],
                'merchant_comment' => $data['merchant_comment'] ?? null,
            ]);
            if (! empty($data['driver_score']) && $order->driver_profile_id && ! $rating->score) {
                $rating->driver_profile_id = $order->driver_profile_id;
                $rating->score = $data['driver_score'];
                $rating->comment = $data['driver_comment'] ?? null;
            }
            $rating->save();

            // Hanya item milik pesanan ini yang dicatat.
            foreach ($order->items as $item) {
                if ($score = $data['items'][$item->id] ?? null) {
                    ItemRating::updateOrCreate(['order_item_id' => $item->id], [
                        'food_product_id' => $item->food_product_id,
                        'user_id' => $request->user()->id,
                        'score' => $score,
                    ]);
                }
            }
        });

        return response()->json(['message' => 'Terima kasih atas penilaiannya.'], 201);
    }

    public function ride(Request $request, RideOrder $rideOrder)
    {
        abort_unless((int) $rideOrder->user_id === (int) $request->user()->id, 404);
        abort_unless($rideOrder->status === 'selesai' && $rideOrder->driver_profile_id, 422, 'Hanya perjalanan selesai yang bisa dinilai.');

        $data = $request->validate([
            'driver_score' => ['required', 'integer', 'between:1,5'],
            'driver_comment' => ['nullable', 'string', 'max:500'],
        ]);

        abort_if(Rating::where('ride_order_id', $rideOrder->id)->exists(), 409, 'Perjalanan ini sudah dinilai.');

        Rating::create([
            'ride_order_id' => $rideOrder->id,
            'user_id' => $request->user()->id,
            'driver_profile_id' => $rideOrder->driver_profile_id,
            'score' => $data['driver_score'],
            'comment' => $data['driver_comment'] ?? null,
        ]);

        return response()->json(['message' => 'Terima kasih atas penilaiannya.'], 201);
    }
}
