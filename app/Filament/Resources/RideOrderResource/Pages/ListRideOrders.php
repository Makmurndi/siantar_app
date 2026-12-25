<?php

namespace App\Filament\Resources\RideOrderResource\Pages;

use App\Filament\Resources\RideOrderResource;
use App\Filament\Resources\RideDispatchSettingResource;
use App\Models\RideOrder;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListRideOrders extends ListRecords
{
    protected static string $resource = RideOrderResource::class;

    public function getTabs(): array
    {
        return [
            'penugasan' => Tab::make('Penugasan')
                ->icon('heroicon-o-user-plus')
                ->badge(
                    RideOrder::query()
                        ->where('status', 'menunggu')
                        ->whereNull('driver_profile_id')
                        ->count()
                )
                ->modifyQueryUsing(fn (Builder $query) => $query
                    ->where('status', 'menunggu')
                    ->whereNull('driver_profile_id')
                ),

            'semua' => Tab::make('Semua Pesanan')
                ->icon('heroicon-o-queue-list')
                ->badge(
                    RideOrder::query()->count()
                ),
        ];
    }

    public function getDefaultActiveTab(): string | int | null
    {
        return 'penugasan';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('dispatchSettings')
                ->label('Pengaturan Penugasan')
                ->icon('heroicon-o-cog-6-tooth')
                ->color('gray')
                ->url(RideDispatchSettingResource::getUrl('index')),
        ];
    }
}
