<?php

namespace App\Support;

class MediaUrl
{
    /** URL foto lewat API Laravel, supaya tetap tampil tanpa storage:link dan lolos CORS di Flutter Web. */
    public static function make(?string $path): ?string
    {
        if (! $path) return null;
        if (preg_match('#^https?://#i', $path)) return $path;

        $request = request();
        $encoded = implode('/', array_map('rawurlencode', explode('/', ltrim($path, '/'))));

        return $request->getSchemeAndHttpHost() . $request->getBaseUrl() . '/api/v1/media/' . $encoded;
    }
}
