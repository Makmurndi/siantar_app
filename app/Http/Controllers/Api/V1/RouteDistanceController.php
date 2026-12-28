<?php
namespace App\Http\Controllers\Api\V1;
use App\Http\Controllers\Controller;
use App\Models\Merchant;
use App\Services\RouteDistanceService;
use Illuminate\Http\Request;
use Throwable;
class RouteDistanceController extends Controller {
    public function estimate(Request $request, RouteDistanceService $routes) {
        $data=$request->validate(['merchant_id'=>['required','integer','exists:merchants,id'],'latitude'=>['required','numeric','between:-90,90'],'longitude'=>['required','numeric','between:-180,180']]);
        $merchant=Merchant::findOrFail($data['merchant_id']);
        abort_if($merchant->latitude===null || $merchant->longitude===null,422,'Lokasi toko belum ditentukan oleh Admin/Mitra.');
        try { $km=$routes->drivingKm((float)$merchant->latitude,(float)$merchant->longitude,(float)$data['latitude'],(float)$data['longitude']); return response()->json(['distance_km'=>$km,'source'=>'OpenStreetMap OSRM']); }
        catch(Throwable $e) { return response()->json(['message'=>$e->getMessage()],503); }
    }
}
