<?php

namespace App\Filament\Resources\MerchantApplicationResource\Pages;

use App\Filament\Resources\MerchantApplicationResource;
use Filament\Resources\Pages\ListRecords;
use App\Filament\Concerns\TabMitra;

class ListMerchantApplications extends ListRecords
{
    use TabMitra;

    protected static string $resource = MerchantApplicationResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
