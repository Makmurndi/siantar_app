<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\{Merchant, Rating};
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Penilaian yang masuk untuk driver dan mitra. */
class RatingInboxController extends Controller
{
    public function driver(Request $request): JsonResponse
    {
        $profile = $request->user()->driverProfile;
        abort_unless($profile, 404);
        $query = Rating::where('driver_profile_id', $profile->id)->where('score', '>', 0);

        return $this->inbox($query, 'score', fn (Rating $r) => [
            'score' => (int) $r->score,
            'comment' => $r->comment,
            'code' => $r->order?->code ?? $r->rideOrder?->code ?? ($r->jastip_id ? 'Jastip #'.$r->jastip_id : null),
            'mitra' => $r->order?->merchant?->name,
            'items' => [],
        ]);
    }

    public function merchant(Request $request): JsonResponse
    {
        $merchant = Merchant::where('user_id', $request->user()->id)->firstOrFail();
        $query = Rating::where('merchant_id', $merchant->id)->whereNotNull('merchant_score');

        return $this->inbox($query, 'merchant_score', fn (Rating $r) => [
            'score' => (int) $r->merchant_score,
            'comment' => $r->merchant_comment,
            'code' => $r->order?->code,
            'mitra' => null,
            'items' => $r->order?->items->filter(fn ($i) => $i->rating)
                ->map(fn ($i) => ['name' => $i->name, 'score' => (int) $i->rating->score])->values() ?? [],
        ]);
    }

    private function inbox($query, string $column, callable $map): JsonResponse
    {
        $average = (clone $query)->avg($column);
        $count = (clone $query)->count();
        $rows = $query->with(['customer', 'order.merchant', 'order.items.rating', 'rideOrder'])
            ->latest('id')->limit(50)->get();

        return response()->json([
            'average' => $average ? round((float) $average, 1) : null,
            'count' => $count,
            'data' => $rows->map(fn (Rating $r) => $map($r) + [
                'id' => $r->id,
                'customer' => $r->customer?->name,
                'at' => $r->created_at?->toIso8601String(),
            ]),
        ]);
    }
}
