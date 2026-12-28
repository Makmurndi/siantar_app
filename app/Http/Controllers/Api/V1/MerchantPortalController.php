<?php
namespace App\Http\Controllers\Api\V1;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
class MerchantPortalController extends Controller {
    private function merchant(Request $request) { $merchant=$request->user()->merchant; abort_unless($merchant && $merchant->is_active,403,'Toko Mitra belum aktif.'); return $merchant; }
    public function dashboard(Request $request) {
        $m=$this->merchant($request);
        $today=$m->orders()->whereDate('created_at',today());
        return response()->json(['data'=>['merchant'=>$m->only(['id','name','address','image','latitude','longitude','is_active']),'orders_today'=>(clone $today)->count(),'orders_waiting'=>(clone $m->orders())->where('status','menunggu')->count(),'orders_processing'=>(clone $m->orders())->where('status','diproses')->count(),'products_count'=>$m->products()->count(),'available_products'=>$m->products()->where('is_available',true)->count(),'today_revenue'=>(int)(clone $today)->whereIn('status',['diproses','diantar','selesai'])->sum('subtotal')]]);
    }
    public function orders(Request $request) { $m=$this->merchant($request); return response()->json(['data'=>$m->orders()->with(['customer:id,name,phone','items'])->latest()->paginate(20)]); }
    public function products(Request $request) { $m=$this->merchant($request); return response()->json(['data'=>$m->products()->with('category')->latest()->get()]); }
}
