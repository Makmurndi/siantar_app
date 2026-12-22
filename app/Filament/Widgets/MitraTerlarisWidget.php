<?php

namespace App\Filament\Widgets;

use App\Filament\Concerns\MemakaiFilterDashboard;
use App\Models\Merchant;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class MitraTerlarisWidget extends BaseWidget
{
    use MemakaiFilterDashboard;

    protected static ?string $heading = '5 mitra terlaris';

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                fn () => $this->terapkan(
                    Merchant::query()
                        ->join(
                            'orders',
                            'orders.merchant_id',
                            '=',
                            'merchants.id'
                        )
                        ->where('orders.status', 'selesai')
                        ->groupBy(
                            'merchants.id',
                            'merchants.name',
                            'merchants.commission_percent'
                        )
                        ->select(
                            'merchants.id',
                            'merchants.name',
                            'merchants.commission_percent'
                        )
                        ->selectRaw('
                            COUNT(orders.id) as jml,
                            COALESCE(SUM(orders.subtotal), 0) as penjualan
                        ')
                        ->orderByDesc('penjualan')
                        ->limit(5)
                )
            )
            ->columns([
                TextColumn::make('name')
                    ->label('Mitra'),

                TextColumn::make('jml')
                    ->label('Pesanan selesai')
                    ->numeric(),

                TextColumn::make('penjualan')
                    ->label('Penjualan')
                    ->money('IDR', locale: 'id'),

                TextColumn::make('komisi')
                    ->label('Komisi untuk SiAntarFood')
                    ->state(fn ($record) =>
                        (float) ($record->penjualan ?? 0)
                        * (float) ($record->commission_percent ?? 0)
                        / 100
                    )
                    ->money('IDR', locale: 'id'),
            ])
            ->paginated(false);
    }
}
