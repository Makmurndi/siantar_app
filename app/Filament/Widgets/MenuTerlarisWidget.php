<?php

namespace App\Filament\Widgets;

use App\Filament\Concerns\MemakaiFilterDashboard;
use App\Models\OrderItem;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class MenuTerlarisWidget extends BaseWidget
{
    use MemakaiFilterDashboard;

    protected static ?string $heading = '5 menu terlaris';

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => $this->terapkan(
                OrderItem::query()
                    ->join('orders', 'orders.id', '=', 'order_items.order_id')
                    ->where('orders.status', 'selesai')
            )
                ->groupBy(
                    'order_items.food_product_id',
                    'order_items.name'
                )
                ->selectRaw('
                    MIN(order_items.id) as id,
                    order_items.name,
                    SUM(order_items.quantity) as terjual,
                    SUM(order_items.quantity * order_items.price) as omzet
                ')
                ->orderByDesc('terjual')
                ->limit(5)
            )
            ->defaultKeySort(false)
            ->columns([
                TextColumn::make('name')
                    ->label('Menu'),

                TextColumn::make('terjual')
                    ->label('Terjual'),

                TextColumn::make('omzet')
                    ->label('Omzet')
                    ->money('IDR', locale: 'id'),
            ])
            ->paginated(false);
    }
}