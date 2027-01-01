<?php

namespace App\Filament\Concerns;

use App\Filament\Resources\{MerchantApplicationResource, MerchantResource};
use App\Models\MerchantApplication;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;

/** Tab "Daftar Mitra" dan "Verifikasi UMKM" supaya keduanya jadi satu menu. */
trait TabMitra
{
    public function getTitle(): string
    {
        return 'Mitra & Menu Makanan';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return new HtmlString(view('filament.partials.tab-mitra', [
            'verifikasi' => static::getResource() === MerchantApplicationResource::class,
            'menunggu' => MerchantApplication::where('status', 'pending')->count(),
            'urlMitra' => MerchantResource::getUrl('index'),
            'urlVerifikasi' => MerchantApplicationResource::getUrl('index'),
        ])->render());
    }
}
