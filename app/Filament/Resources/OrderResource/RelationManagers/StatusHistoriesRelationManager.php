<?php

namespace App\Filament\Resources\OrderResource\RelationManagers;

use App\Models\Order;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class StatusHistoriesRelationManager extends RelationManager
{
    protected static string $relationship = 'statusHistories';
    protected static ?string $title = 'Riwayat Status';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('status')
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Waktu')->dateTime('d M Y H:i'),
                TextColumn::make('status')->badge()
                    ->color(fn ($state) => match ($state) {
                        'diproses' => 'info', 'diantar' => 'warning', 'selesai' => 'success', 'batal' => 'danger', default => 'gray',
                    })
                    ->formatStateUsing(fn ($state) => Order::STATUS[$state] ?? $state),
                TextColumn::make('note')->label('Catatan')->placeholder('-'),
            ]);
    }
}
