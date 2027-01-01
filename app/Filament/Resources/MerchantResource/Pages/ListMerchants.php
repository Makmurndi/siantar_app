<?php

namespace App\Filament\Resources\MerchantResource\Pages;

use App\Filament\Resources\MerchantResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use App\Filament\Concerns\TabMitra;

class ListMerchants extends ListRecords
{
    use TabMitra;

    protected static string $resource = MerchantResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
