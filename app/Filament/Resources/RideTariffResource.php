<?php

namespace App\Filament\Resources;

use App\Filament\Resources\RideTariffResource\Pages;
use App\Models\RideTariff;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;
use UnitEnum;

class RideTariffResource extends Resource
{
    protected static ?string $model = RideTariff::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-currency-dollar';

    protected static string|UnitEnum|null $navigationGroup = 'Keuangan';

    protected static ?string $navigationLabel = 'Pengaturan Tarif Perjalanan';

    protected static ?string $modelLabel = 'Tarif Perjalanan';

    protected static ?string $pluralModelLabel = 'Tarif Perjalanan';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('service_type')
                ->label('Jenis Kendaraan')
                ->formatStateUsing(fn ($state) => RideTariff::VEHICLES[$state] ?? $state)
                ->disabled()
                ->dehydrated(false),

            TextInput::make('category')
                ->label('Kategori Tarif')
                ->formatStateUsing(fn ($state) => RideTariff::CATEGORIES[$state] ?? $state)
                ->disabled()
                ->dehydrated(false),

            TextInput::make('rate_per_km')
                ->label('Tarif per Kilometer')
                ->numeric()
                ->integer()
                ->minValue(1)
                ->prefix('Rp')
                ->required()
                ->helperText('Masukkan nominal tarif untuk setiap kilometer.')
                ->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('service_type')
                    ->label('Jenis Kendaraan')
                    ->formatStateUsing(function ($state) {
                        $icon = match ($state) {
                            'motor' => '
                                <svg xmlns="http://www.w3.org/2000/svg"
                                    width="32" height="32"
                                    viewBox="0 0 48 48"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                    stroke-linecap="round"
                                    stroke-linejoin="round">
                                    <circle cx="12" cy="33" r="7"/>
                                    <circle cx="37" cy="33" r="7"/>
                                    <path d="M12 33l8-13h9l8 13M20 20l7 13h-6"/>
                                    <path d="M29 20l4-5h5m-2 0h5"/>
                                    <path d="M18 17h5m-3-3h5"/>
                                </svg>
                            ',

                            'mobil' => '
                                <svg xmlns="http://www.w3.org/2000/svg"
                                    width="32" height="32"
                                    viewBox="0 0 48 48"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                    stroke-linecap="round"
                                    stroke-linejoin="round">
                                    <path d="M6 29l3-10a5 5 0 0 1 5-4h20a5 5 0 0 1 5 4l3 10v9H6z"/>
                                    <path d="M10 28h28M14 15l3-8h14l4 8"/>
                                    <circle cx="14" cy="34" r="4"/>
                                    <circle cx="34" cy="34" r="4"/>
                                </svg>
                            ',

                            default => '',
                        };

                        $name = RideTariff::VEHICLES[$state] ?? $state;

                        return new HtmlString(
                            '<span style="
                                display:inline-flex;
                                align-items:center;
                                gap:10px;
                                color:#64748b;
                            ">'
                            . $icon .
                            '<span style="
                                font-weight:600;
                                color:inherit;
                            ">'
                            . e($name) .
                            '</span>
                            </span>'
                        );
                    })
                    ->html()
                    ->sortable(),

                TextColumn::make('category')
                    ->label('Kategori')
                    ->formatStateUsing(fn ($state) => RideTariff::CATEGORIES[$state] ?? $state)
                    ->badge()
                    ->color(fn ($state) => match ($state) {
                        'reguler' => 'success',
                        'hujan' => 'info',
                        'malam' => 'warning',
                        default => 'gray',
                    })
                    ->sortable(),

                TextColumn::make('rate_per_km')
                    ->label('Tarif per KM')
                    ->money('IDR', locale: 'id')
                    ->sortable(),

                TextColumn::make('example')
                    ->label('Contoh Biaya 10 KM')
                    ->state(fn (RideTariff $record) => $record->calculate(10))
                    ->money('IDR', locale: 'id'),
            ])
            ->defaultSort('service_type')
            ->recordActions([
                EditAction::make()
                    ->label('Ubah Tarif')
                    ->modalHeading('Ubah Tarif Perjalanan')
                    ->modalSubmitActionLabel('Simpan Tarif'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageRideTariffs::route('/'),
        ];
    }
}
