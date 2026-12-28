<?php
namespace App\Services;
use Illuminate\Support\Facades\Http;
use RuntimeException;
class RouteDistanceService {
    public function drivingKm(float $fromLat, float $fromLng, float $toLat, float $toLng): float {
        $url = sprintf('https://router.project-osrm.org/route/v1/driving/%F,%F;%F,%F', $fromLng, $fromLat, $toLng, $toLat);
        $response = Http::timeout(10)->acceptJson()->get($url, ['overview'=>'false','alternatives'=>'false','steps'=>'false']);
        if (!$response->successful() || $response->json('code') !== 'Ok' || !is_numeric($response->json('routes.0.distance'))) throw new RuntimeException('Rute jalan tidak tersedia. Periksa titik lokasi toko dan alamat pengiriman.');
        return round(((float)$response->json('routes.0.distance')) / 1000, 2);
    }
}
