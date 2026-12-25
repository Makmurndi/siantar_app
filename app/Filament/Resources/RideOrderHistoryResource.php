<?php

namespace App\Filament\Resources;

use App\Models\RideOrder;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;
use App\Filament\Resources\RideOrderHistoryResource\Pages;

class RideOrderHistoryResource extends Resource
{
    protected static ?string $model = RideOrder::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clock';
    protected static string|UnitEnum|null $navigationGroup = 'Operasional';
    protected static ?string $navigationLabel = 'Riwayat Pesanan';
    protected static ?string $modelLabel = 'Riwayat Pesanan';
    protected static ?string $pluralModelLabel = 'Riwayat Pesanan';
    protected static ?string $recordTitleAttribute = 'code';
    protected static ?int $navigationSort = 3;

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['customer', 'driverProfile.user'])
            ->whereNotIn('status', [
                'menunggu',
                'diterima',
                'menuju_penjemputan',
                'perjalanan',
            ]);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('updated_at', 'desc')
            ->columns([
                TextColumn::make('code')
                    ->label('Kode Pesanan')
                    ->searchable()
                    ->copyable()
                    ->weight('bold'),

                TextColumn::make('updated_at')
                    ->label('Waktu Selesai / Perubahan')
                    ->dateTime('d M Y H:i')
                    ->sortable(),

                TextColumn::make('customer.name')
                    ->label('Pelanggan')
                    ->searchable()
                    ->placeholder('-'),

                TextColumn::make('driverProfile.user.name')
                    ->label('Driver')
                    ->searchable()
                    ->placeholder('Belum ditugaskan'),

                TextColumn::make('service_type')
                    ->label('Layanan')
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state === 'motor' ? 'Motor' : 'Mobil'),

                TextColumn::make('pickup_address')
                    ->label('Penjemputan')
                    ->limit(30)
                    ->tooltip(fn (RideOrder $record) => $record->pickup_address),

                TextColumn::make('destination_address')
                    ->label('Tujuan')
                    ->limit(30)
                    ->tooltip(fn (RideOrder $record) => $record->destination_address),

                TextColumn::make('fare')
                    ->label('Tarif')
                    ->money('IDR', locale: 'id'),

                TextColumn::make('status')
                    ->label('Status Akhir')
                    ->badge()
                    ->color(fn ($state) => match ($state) {
                        'selesai' => 'success',
                        'batal', 'dibatalkan' => 'danger',
                        'gagal' => 'warning',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn ($state) => match ($state) {
                        'selesai' => 'Selesai',
                        'batal', 'dibatalkan' => 'Dibatalkan',
                        'gagal' => 'Gagal',
                        default => str($state)->replace('_', ' ')->title(),
                    }),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status Pesanan')
                    ->options([
                        'selesai' => 'Selesai',
                        'batal' => 'Dibatalkan',
                        'dibatalkan' => 'Dibatalkan',
                        'gagal' => 'Gagal',
                    ]),

                SelectFilter::make('service_type')
                    ->label('Jenis Layanan')
                    ->options([
                        'motor' => 'Motor',
                        'mobil' => 'Mobil',
                    ]),
            ])
            ->emptyStateHeading('Belum ada riwayat pesanan')
            ->emptyStateDescription('Pesanan yang selesai, dibatalkan, atau gagal akan muncul di halaman ini.');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListRideOrderHistory::route('/'),
        ];
    }
}
