<?php

namespace App\Filament\Resources\ServiceFeeSettingResource\Pages;

use App\Filament\Resources\ServiceFeeSettingResource;
use App\Models\ServiceFeeSetting;
use Filament\Resources\Pages\ManageRecords;

class ManageServiceFeeSettings extends ManageRecords
{
    protected static string $resource = ServiceFeeSettingResource::class;

    public function mount(): void
    {
        parent::mount();
        if (! ServiceFeeSetting::query()->exists()) {
            ServiceFeeSetting::create(['label' => 'Biaya Layanan Aplikasi', 'amount' => 2000, 'is_active' => true]);
        }
    }

    protected function getHeaderActions(): array
    {
        return [];
    }
}
