<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\RentangTanggal;
use App\Models\DriverProfile;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Table;
use UnitEnum;

class LaporanDriver extends Page implements HasTable
{
    use InteractsWithTable, RentangTanggal;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-user-circle';
    protected static string|UnitEnum|null $navigationGroup = 'Keuangan';
    protected static ?string $navigationLabel = 'Laporan Kinerja Driver';
    protected static ?string $slug = 'laporan-driver';
    protected static ?int $navigationSort = 5;

    protected string $view = 'filament.pages.laporan-tabel';

    public function getTitle(): string
    {
        return 'Laporan Kinerja Driver';
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(function () {
                [$dari, $sampai] = $this->rentang();

                $kondisi = fn ($q) => $q
                    ->where('status', 'selesai')
                    ->whereBetween('created_at', [$dari, $sampai]);

                return DriverProfile::query()
                    ->with(['user', 'vehicles'])
                    ->withCount([
                        'orders as pengantaran' => $kondisi,
                    ])
                    ->withSum([
                        'orders as total_km' => $kondisi,
                    ], 'distance_km')
                    ->withSum([
                        'orders as total_ongkir' => $kondisi,
                    ], 'delivery_fee')
                    ->withAvg('ratings as rating_rata', 'score');
            })
            ->defaultSort('pengantaran', 'desc')
            ->columns([
                TextColumn::make('user.name')
                    ->label('Driver')
                    ->searchable()
                    ->placeholder('-'),

                TextColumn::make('vehicles.plate_number')
                    ->label('Kendaraan')
                    ->listWithLineBreaks()
                    ->placeholder('-'),

                TextColumn::make('pengantaran')
                    ->label('Pengantaran selesai')
                    ->numeric()
                    ->sortable(),

                TextColumn::make('total_km')
                    ->label('Total jarak')
                    ->numeric(decimalPlaces: 1)
                    ->suffix(' km')
                    ->placeholder('0 km')
                    ->sortable(),

                TextColumn::make('rata_km')
                    ->label('Rata-rata jarak')
                    ->state(function ($record) {
                        if (!$record) {
                            return 0;
                        }

                        $pengantaran = (int) ($record->pengantaran ?? 0);
                        $totalKm = (float) ($record->total_km ?? 0);

                        return $pengantaran > 0
                            ? round($totalKm / $pengantaran, 1)
                            : 0;
                    })
                    ->suffix(' km'),

                TextColumn::make('total_ongkir')
                    ->label('Ongkir dihasilkan')
                    ->money('IDR', locale: 'id')
                    ->placeholder('Rp 0')
                    ->sortable(),

                TextColumn::make('rating_rata')
                    ->label('Rating')
                    ->numeric(decimalPlaces: 1)
                    ->placeholder('-')
                    ->sortable(),
            ])
            ->filters([
                $this->tanggalFilter(),
            ], layout: FiltersLayout::AboveContent)
            ->headerActions([
                Action::make('csv')
                    ->label('Unduh CSV')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->action(fn () => $this->unduhCsv(
                        'laporan-driver',
                        [
                            'Driver',
                            'Kendaraan',
                            'Pengantaran selesai',
                            'Total km',
                            'Ongkir dihasilkan',
                            'Rating',
                        ],
                        $this->getFilteredTableQuery()->get()->map(fn ($r) => [
                            $r->user?->name,
                            $r->vehicles->pluck('plate_number')->join(', '),
                            $r->pengantaran ?? 0,
                            $r->total_km ?? 0,
                            $r->total_ongkir ?? 0,
                            $r->rating_rata !== null
                                ? round($r->rating_rata, 1)
                                : '',
                        ])
                    )),
            ]);
    }
}
