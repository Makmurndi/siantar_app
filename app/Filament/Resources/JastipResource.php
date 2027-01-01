<?php

namespace App\Filament\Resources;

use App\Filament\Resources\JastipResource\Pages\ListJastips;
use App\Models\Jastip;
use App\Services\JastipDispatchService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class JastipResource extends Resource
{
    protected static ?string $model = Jastip::class;
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-shopping-bag';
    protected static string|UnitEnum|null $navigationGroup = 'Operasional';
    protected static ?string $navigationLabel = 'Pesanan Jastip';
    protected static ?string $modelLabel = 'Jastip';
    protected static ?string $pluralModelLabel = 'Pesanan Jastip';

    // Sudah digabung ke Manajemen Pesanan.
    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->poll('10s')
            ->columns([
                TextColumn::make('id')->label('No'),
                TextColumn::make('user.name')->label('Pelanggan')->searchable(),
                TextColumn::make('barang')->label('Barang')->wrap()
                    ->state(fn (Jastip $record) => collect($record->items)
                        ->map(fn ($i) => $i['qty'].'x '.$i['name'])->join(', ')),
                TextColumn::make('address')->label('Alamat antar')->wrap(),
                TextColumn::make('driverProfile.user.name')->label('Driver')->placeholder('-'),
                TextColumn::make('ongkos')->money('IDR')->placeholder('-'),
                TextColumn::make('status')->badge(),
                TextColumn::make('created_at')->label('Dibuat')->since(),
            ])
            ->recordActions([
                Action::make('pilih')
                    ->label('Pilih Driver')
                    ->visible(fn (Jastip $record) => $record->status === 'menunggu')
                    ->schema([
                        Select::make('driver')->label('Driver motor yang kosong')->required()
                            ->options(fn () => app(JastipDispatchService::class)->kandidat()
                                ->with('user')->get()->pluck('user.name', 'id')),
                    ])
                    ->action(fn (Jastip $record, array $data) => app(JastipDispatchService::class)
                        ->tawarkan($record, (int) $data['driver'])),
                Action::make('batalkan')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (Jastip $record) => ! in_array($record->status, ['selesai', 'dibatalkan']))
                    ->action(fn (Jastip $record) => $record->update(['status' => 'dibatalkan'])),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListJastips::route('/')];
    }
}
