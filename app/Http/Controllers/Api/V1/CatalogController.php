<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\MerchantResource;
use App\Models\{FoodCategory, Merchant, Tariff};
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    public function categories(): JsonResponse
    {
        return response()->json(['data' => FoodCategory::orderBy('name')->get(['id', 'name', 'description'])]);
    }

    /** ?q=nama&category_id=1 */
    public function merchants(Request $request)
    {
        $merchants = Merchant::where('is_active', true)
            ->withCount(['products' => fn ($q) => $q->where('is_available', true)])
            ->when($request->query('q'), fn ($q, $v) => $q->where('name', 'like', "%$v%"))
            ->when($request->query('category_id'), fn ($q, $v) => $q->whereHas('products',
                fn ($p) => $p->where('food_category_id', $v)->where('is_available', true)))
            ->orderBy('name')->paginate(15);

        return MerchantResource::collection($merchants);
    }

    public function merchant(Merchant $merchant): MerchantResource
    {
        abort_unless($merchant->is_active, 404);
        $merchant->load(['products' => fn ($q) => $q->where('is_available', true)->orderBy('name'), 'products.category']);

        return new MerchantResource($merchant);
    }

    /** ?distance_km=7.5  -> estimasi ongkir sebelum memesan. */
    public function feeEstimate(Request $request): JsonResponse
    {
        $data = $request->validate(['distance_km' => ['required', 'numeric', 'min:0.1', 'max:100']]);
        $tariff = Tariff::current();
        abort_unless($tariff, 503, 'Tarif ongkir belum diatur.');

        return response()->json([
            'distance_km' => (float) $data['distance_km'],
            'delivery_fee' => $tariff->calculate((float) $data['distance_km']),
            'tariff' => $tariff->name,
        ]);
    }
}
