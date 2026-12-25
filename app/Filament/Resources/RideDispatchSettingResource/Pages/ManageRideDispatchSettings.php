<?php

namespace App\Filament\Resources\RideDispatchSettingResource\Pages;

use App\Filament\Resources\RideDispatchSettingResource;
use Filament\Resources\Pages\ManageRecords;

class ManageRideDispatchSettings extends ManageRecords
{
    protected static string $resource = RideDispatchSettingResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
