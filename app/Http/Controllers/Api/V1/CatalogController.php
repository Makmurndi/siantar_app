<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\MerchantResource;
use App\Models\{Banner, FoodCategory, Merchant, Tariff};
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    public function banners(Request $request): JsonResponse
    {
        $placement = $request->query('placement', 'top');
        abort_unless(in_array($placement, ['top', 'food'], true), 422, 'Penempatan banner tidak valid.');

        $banners = Banner::visible()->where('placement', $placement)
            ->orderBy('sort_order')->orderByDesc('id')->get();

        return response()->json(['data' => $banners->map(fn (Banner $banner) => [
            'id' => $banner->id,
            'title' => $banner->title,
            'image_url' => \App\Support\MediaUrl::make($banner->image),
            'target_url' => $banner->target_url,
        ])]);
    }

    public function categories(): JsonResponse
    {
        return response()->json(['data' => FoodCategory::orderBy('name')->get(['id', 'name', 'description'])]);
    }

    /** ?q=nama&category_id=1 */
    public function merchants(Request $request)
    {
        $merchants = Merchant::where('is_active', true)
            ->withCount(['products' => fn ($q) => $q->where('is_available', true)])
            ->withAvg(['ratings as rating_average' => fn ($q) => $q->whereNotNull('merchant_score')], 'merchant_score')
            ->withCount(['ratings as rating_count' => fn ($q) => $q->whereNotNull('merchant_score')])
            ->when($request->query('q'), fn ($q, $v) => $q->where('name', 'like', "%$v%"))
            ->when($request->query('category_id'), fn ($q, $v) => $q->whereHas('products',
                fn ($p) => $p->where('food_category_id', $v)->where('is_available', true)))
            ->orderByDesc('rating_average')->orderByDesc('rating_count')->orderBy('name')->paginate((int) $request->query('per_page', 100));

        return MerchantResource::collection($merchants);
    }

    public function merchant(Merchant $merchant): MerchantResource
    {
        abort_unless($merchant->is_active, 404);
        $merchant->load(['products' => fn ($q) => $q->where('is_available', true)->orderBy('name')
            ->withAvg('ratings as rating_average', 'score')->withCount('ratings as rating_count'), 'products.category']);

        return new MerchantResource($merchant);
    }

    /** Produk terlaris dihitung dari kuantitas item pesanan yang sudah selesai. */
    public function bestSellers(Request $request): JsonResponse
    {
        $limit = min(100, max(1, (int) $request->query('limit', 5)));

        // Agregasi dilakukan di subquery terpisah agar aman pada MySQL ONLY_FULL_GROUP_BY.
        $salesQuery = \Illuminate\Support\Facades\DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.status', 'selesai')
            ->select('order_items.food_product_id')
            ->selectRaw('SUM(order_items.quantity) as sold_quantity')
            ->groupBy('order_items.food_product_id');

        $rows = \App\Models\FoodProduct::query()
            ->where('food_products.is_available', true)
            ->whereHas('merchant', fn ($q) => $q->where('is_active', true))
            ->leftJoinSub($salesQuery, 'sales', function ($join) {
                $join->on('sales.food_product_id', '=', 'food_products.id');
            })
            ->select('food_products.*')
            ->selectRaw('COALESCE(sales.sold_quantity, 0) as sold_quantity')
            ->with('merchant')
            ->orderByDesc('sold_quantity')
            ->orderBy('food_products.name')
            ->limit($limit)
            ->get();

        return response()->json(['data' => $rows->map(fn ($p) => [
            'id' => $p->id, 'merchant_id' => $p->merchant_id, 'name' => $p->name,
            'description' => $p->description, 'price' => $p->price,
            'image_url' => \App\Support\MediaUrl::make($p->image),
            'is_available' => (bool) $p->is_available, 'sold_quantity' => (int) $p->sold_quantity, 'category_id' => $p->food_category_id,
            'merchant' => $p->merchant ? ['id' => $p->merchant->id, 'name' => $p->merchant->name] : null,
        ])]);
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
            'service_fee' => ($setting = \App\Models\ServiceFeeSetting::current())->charge(),
            'ppn_amount' => $setting->ppn(),
        ]);
    }
}
