<?php

namespace App\Filament\Resources\GatewayFeeSettingResource\Pages;

use App\Filament\Resources\GatewayFeeSettingResource;
use Filament\Resources\Pages\ManageRecords;

class ManageGatewayFeeSettings extends ManageRecords
{
    protected static string $resource = GatewayFeeSettingResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
