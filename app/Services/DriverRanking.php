<?php

namespace App\Services;

/** Aturan urutan "driver paling cocok" (tanpa akses database agar mudah diubah dan diuji). */
class DriverRanking
{
    /**
     * Urutan: belum pernah menolak, paling dekat (selisih < 0,5 km dianggap sama),
     * paling sedikit pesanan hari ini, lalu rating tertinggi.
     *
     * @param  array<int, array<string, mixed>>  $drivers
     * @return array<int, array{label: string, description: string}>
     */
    public static function options(array $drivers): array
    {
        usort($drivers, fn (array $a, array $b) => self::key($a) <=> self::key($b));

        $options = [];
        foreach ($drivers as $i => $d) {
            $details = array_filter([
                $d['declined'] ? 'Sudah pernah ditawari, belum menerima' : null,
                $d['distance'] === null ? 'Jarak belum diketahui' : 'Jarak ' . number_format($d['distance'], 1, ',', '.') . ' km',
                $d['jobs_today'] . ' pesanan selesai hari ini',
                $d['rating'] === null ? 'Belum ada rating' : 'Rating ' . number_format($d['rating'], 1, ',', '.'),
                $d['vehicle'] ?: null,
            ]);

            $options[$d['id']] = [
                'label' => $d['name'] . ($i === 0 && ! $d['declined'] ? ' (Disarankan)' : ''),
                'description' => implode(' · ', $details),
            ];
        }

        return $options;
    }

    private static function key(array $d): array
    {
        return [
            (int) $d['declined'],
            $d['distance'] === null ? PHP_INT_MAX : (int) floor($d['distance'] * 2),
            $d['jobs_today'],
            -($d['rating'] ?? 0),
            $d['id'],
        ];
    }

    /** Jarak garis lurus (rumus haversine). */
    public static function distanceKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $a = sin(deg2rad($lat2 - $lat1) / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin(deg2rad($lng2 - $lng1) / 2) ** 2;

        return 6371 * 2 * asin(min(1, sqrt($a)));
    }
}
