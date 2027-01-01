<?php
namespace App\Http\Controllers\Api\V1;
use App\Http\Controllers\Controller;
use App\Http\Resources\FoodProductResource;
use App\Http\Resources\MerchantResource;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Order;
use App\Services\FoodDispatchService;
class MerchantPortalController extends Controller {
    private function merchant(Request $request) { $merchant=$request->user()->merchant; abort_unless($merchant && $merchant->is_active,403,'Toko Mitra belum aktif.'); return $merchant; }
    public function acceptOrder(Request $request, string $code, FoodDispatchService $dispatch) {
        $order = $this->respond($request, $code, fn (Order $o) => $o->update(['status' => 'diproses']));
        $dispatch->offer($order->id); // langsung cari driver jika penugasan otomatis aktif
        return response()->json(['message' => 'Pesanan diterima.']);
    }

    public function rejectOrder(Request $request, string $code) {
        $this->respond($request, $code, fn (Order $o) => $o->batalkan('Ditolak oleh warung'));
        return response()->json(['message' => 'Pesanan ditolak.']);
    }

    private function respond(Request $request, string $code, callable $action): Order {
        $merchant = $this->merchant($request);
        Order::expireOverdue();
        return DB::transaction(function () use ($merchant, $code, $action) {
            $order = $merchant->orders()->where('awaiting_payment', false)->where('code', $code)->lockForUpdate()->firstOrFail();
            abort_unless($order->status === 'menunggu', 422, $order->cancel_reason ?? 'Pesanan sudah direspons.');
            $action($order);
            return $order;
        });
    }

    public function dashboard(Request $request) {
        Order::expireOverdue();
        $m=$this->merchant($request);
        $today=$m->orders()->where('awaiting_payment',false)->whereDate('created_at',today());
        return response()->json(['data'=>['merchant'=>$m->only(['id','name','address','image','latitude','longitude','is_active']),'orders_today'=>(clone $today)->count(),'orders_waiting'=>(clone $m->orders())->where('awaiting_payment',false)->where('status','menunggu')->count(),'orders_processing'=>(clone $m->orders())->where('status','diproses')->count(),'products_count'=>$m->products()->count(),'available_products'=>$m->products()->where('is_available',true)->count(),'today_revenue'=>(int)(clone $today)->whereIn('status',['diproses','diantar','selesai'])->sum('subtotal')]]);
    }
    public function orders(Request $request) {
        $m = $this->merchant($request);
        Order::expireOverdue();
        $filter = $request->query('filter');
        $query = $m->orders()->where('awaiting_payment', false)->with(['customer:id,name,phone', 'items.rating', 'rating', 'driverProfile.user:id,name,phone'])->latest();
        // Filter disamakan dengan hitungan di dashboard.
        if ($filter === 'today' || $filter === 'revenue') $query->whereDate('created_at', today());
        if ($filter === 'revenue') $query->whereIn('status', ['diproses', 'diantar', 'selesai']);
        if ($filter === 'waiting') $query->where('status', 'menunggu');
        // Sisa waktu dihitung di server agar tidak terpengaruh jam HP.
        return response()->json(['data' => $query->paginate(20)->through(fn (Order $o) => [
            ...$o->toArray(),
            'seconds_left' => $o->status === 'menunggu' && $o->merchant_deadline_at
                ? max(0, (int) now()->diffInSeconds($o->merchant_deadline_at, false)) : null,
        ])]);
    }
    public function products(Request $request) { return FoodProductResource::collection($this->merchant($request)->products()->with('category')->latest()->get()); }

    public function storeProduct(Request $request) {
        $m = $this->merchant($request);
        $product = $m->products()->create($this->productData($request));
        return new FoodProductResource($product->load('category'));
    }

    public function updateProduct(Request $request, int $id) {
        $product = $this->merchant($request)->products()->findOrFail($id);
        $old = $product->image;
        $product->update($this->productData($request));
        if ($old && $old !== $product->image) Storage::disk('public')->delete($old);
        return new FoodProductResource($product->load('category'));
    }

    public function availability(Request $request, int $id) {
        $product = $this->merchant($request)->products()->findOrFail($id);
        $product->update($request->validate(['is_available' => ['required', 'boolean']]));
        return new FoodProductResource($product->load('category'));
    }

    public function destroyProduct(Request $request, int $id) {
        $this->merchant($request)->products()->findOrFail($id)->delete();
        return response()->json(['message' => 'Produk dihapus.']);
    }

    public function profile(Request $request) {
        $m = $this->merchant($request);
        return (new MerchantResource($m))->additional(['is_temporarily_closed' => (bool) $m->is_temporarily_closed]);
    }

    public function updateProfile(Request $request) {
        $m = $this->merchant($request);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'phone' => ['required', 'string', 'max:30'],
            'address' => ['required', 'string', 'max:1000'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'opens_at' => ['nullable', 'required_with:closes_at', 'date_format:H:i'],
            'closes_at' => ['nullable', 'required_with:opens_at', 'date_format:H:i'],
            'is_temporarily_closed' => ['required', 'boolean'],
            'image' => ['nullable', 'image', 'max:3072'],
            'cover_image' => ['nullable', 'image', 'max:5120'],
        ]);
        unset($data['image'], $data['cover_image']);
        // Jam kosong berarti buka 24 jam
        $data['opens_at'] = $request->filled('opens_at') ? $request->input('opens_at').':00' : null;
        $data['closes_at'] = $request->filled('closes_at') ? $request->input('closes_at').':00' : null;
        foreach (['image', 'cover_image'] as $field) {
            if ($request->hasFile($field)) $data[$field] = $request->file($field)->store('merchants', 'public');
        }
        $m->update($data);
        return $this->profile($request);
    }

    private function productData(Request $request): array {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'food_category_id' => ['required', 'exists:food_categories,id'],
            'price' => ['required', 'integer', 'min:0', 'max:100000000'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_available' => ['required', 'boolean'],
            'image' => ['nullable', 'image', 'max:3072'],
        ]);
        unset($data['image']);
        if ($request->hasFile('image')) $data['image'] = $request->file('image')->store('menu', 'public');
        return $data;
    }
}
