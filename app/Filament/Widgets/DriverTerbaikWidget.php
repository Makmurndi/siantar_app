<?php

namespace App\Filament\Widgets;

use App\Filament\Concerns\MemakaiFilterDashboard;
use App\Models\DriverProfile;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class DriverTerbaikWidget extends BaseWidget
{
    use MemakaiFilterDashboard;

    protected static ?string $heading = '5 driver teraktif';

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => $this->terapkan(
                DriverProfile::query()
                    ->join('orders', 'orders.driver_profile_id', '=', 'driver_profiles.id')
                    ->join('users', 'users.id', '=', 'driver_profiles.user_id')
                    ->where('orders.status', 'selesai')
            )
                ->groupBy('driver_profiles.id', 'users.name')
                ->select('driver_profiles.id', 'users.name as driver_name')
                ->selectRaw('COUNT(orders.id) as jml, SUM(orders.distance_km) as km,
                    (SELECT AVG(r.score) FROM ratings r WHERE r.driver_profile_id = driver_profiles.id) as avg_rating')
                ->orderByDesc('jml')->limit(5))
            ->columns([
                TextColumn::make('driver_name')->label('Driver'),
                TextColumn::make('jml')->label('Pengantaran'),
                TextColumn::make('km')->label('Total jarak')->numeric(decimalPlaces: 1)->suffix(' km'),
                TextColumn::make('avg_rating')->label('Rating')->numeric(decimalPlaces: 1)->placeholder('-'),
            ])
            ->paginated(false);
    }
}
