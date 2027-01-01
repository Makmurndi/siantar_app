<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class EtaSettingController extends Controller
{
    private const FILE = 'eta-settings.json';

    // Nama setelan => angka awal (menit)
    private const DEFAULTS = [
        'confirm' => 3,
        'cook' => 15,
        'find_driver' => 5,
        'pickup' => 7,
        'shop' => 20,
        'per_km' => 5,
        'default_trip' => 15,
    ];

    public function show()
    {
        $saved = Storage::disk('local')->exists(self::FILE)
            ? json_decode(Storage::disk('local')->get(self::FILE), true)
            : [];

        return response()->json(array_merge(self::DEFAULTS, $saved ?: []));
    }

    public function update(Request $request)
    {
        $rules = array_fill_keys(array_keys(self::DEFAULTS), ['required', 'integer', 'between:1,180']);
        Storage::disk('local')->put(self::FILE, json_encode($request->validate($rules)));

        return $this->show();
    }
}
