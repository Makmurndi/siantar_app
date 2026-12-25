<?php

namespace App\Filament\Resources\RideTariffResource\Pages;

use App\Filament\Resources\RideTariffResource;
use Filament\Resources\Pages\ManageRecords;

class ManageRideTariffs extends ManageRecords
{
    protected static string $resource = RideTariffResource::class;

    protected function getHeaderActions(): array
    {
        // Tarif sudah disediakan sebanyak enam kategori.
        // Admin tidak dapat menambah tarif baru dari halaman ini.
        return [];
    }
}
