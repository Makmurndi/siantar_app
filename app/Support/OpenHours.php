<?php

namespace App\Support;

class OpenHours
{
    /** Jam buka/tutup berformat H:i:s. Mendukung toko yang buka lewat tengah malam. */
    public static function isOpen(?string $opens, ?string $closes): bool
    {
        if (! $opens || ! $closes) {
            return true;
        }
        $now = now()->format('H:i:s');

        return $opens <= $closes
            ? ($now >= $opens && $now <= $closes)
            : ($now >= $opens || $now <= $closes);
    }
}
