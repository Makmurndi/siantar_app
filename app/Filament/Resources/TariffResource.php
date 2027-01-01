<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TariffResource\Pages;
use App\Models\Tariff;
use BackedEnum;
use Filament\Actions\{Action, DeleteAction, EditAction};
use Filament\Forms\Components\{TextInput, Toggle};
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\{IconColumn, TextColumn};
use Filament\Tables\Table;
use UnitEnum;

class TariffResource extends Resource
{
    protected static ?string $model = Tariff::class;
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-currency-dollar';
    protected static string|UnitEnum|null $navigationGroup = 'Keuangan';
    protected static ?string $navigationLabel = 'Pengaturan Tarif';
    protected static ?string $modelLabel = 'Tarif';
    protected static ?string $pluralModelLabel = 'Tarif';
    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nama tarif')->required()->maxLength(60)->placeholder('Tarif Reguler'),
            TextInput::make('base_fee')->label('Ongkir awal')->numeric()->prefix('Rp')->default(3000)->required(),
            TextInput::make('threshold_km')->label('Batas jarak dekat')->numeric()->suffix('km')->default(10)->required(),
            TextInput::make('rate_near')->label('Tarif per km (s.d. batas)')->numeric()->prefix('Rp')->default(2000)->required(),
            TextInput::make('rate_far')->label('Tarif per km (di atas batas)')->numeric()->prefix('Rp')->default(3000)->required(),
            Toggle::make('is_active')->label('Jadikan tarif aktif')->helperText('Hanya satu tarif yang aktif; tarif lain otomatis nonaktif.'),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Nama')->searchable(),
                TextColumn::make('base_fee')->label('Awal')->money('IDR', locale: 'id'),
                TextColumn::make('rate_near')->label('/km dekat')->money('IDR', locale: 'id'),
                TextColumn::make('threshold_km')->label('Batas')->suffix(' km'),
                TextColumn::make('rate_far')->label('/km jauh')->money('IDR', locale: 'id'),
                TextColumn::make('example')->label('Contoh 12 km')->state(fn (Tariff $record) => $record->calculate(12))->money('IDR', locale: 'id'),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
            ])
            ->recordActions([
                Action::make('activate')->label('Aktifkan')->icon('heroicon-o-check-circle')->color('success')
                    ->visible(fn (Tariff $record) => ! $record->is_active)->requiresConfirmation()
                    ->action(fn (Tariff $record) => $record->update(['is_active' => true])),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageTariffs::route('/')];
    }
}
