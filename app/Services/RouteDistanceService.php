<?php
namespace App\Services;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;
class RouteDistanceService {
    public function drivingKm(float $fromLat, float $fromLng, float $toLat, float $toLng): float {
        return $this->route($fromLat, $fromLng, $toLat, $toLng)['distance_km'];
    }

    /** Jarak dan garis rute jalan. Disimpan 10 menit agar estimasi dan pesanan memakai angka yang sama. */
    public function route(float $fromLat, float $fromLng, float $toLat, float $toLng): array {
        $coords = sprintf('%.5F,%.5F;%.5F,%.5F', $fromLng, $fromLat, $toLng, $toLat);
        return Cache::remember('rute:' . $coords, now()->addMinutes(10), function () use ($coords) {
            $response = Http::timeout(10)->acceptJson()->get('https://router.project-osrm.org/route/v1/driving/' . $coords,
                ['overview' => 'full', 'geometries' => 'geojson', 'alternatives' => 'false', 'steps' => 'false']);
            if (!$response->successful() || $response->json('code') !== 'Ok' || !is_numeric($response->json('routes.0.distance'))) {
                throw new RuntimeException('Rute jalan tidak tersedia. Periksa titik lokasi, lalu coba lagi.');
            }
            return [
                'distance_km' => round(((float) $response->json('routes.0.distance')) / 1000, 2),
                'points' => $response->json('routes.0.geometry.coordinates', []), // [lng, lat]
            ];
        });
    }
}