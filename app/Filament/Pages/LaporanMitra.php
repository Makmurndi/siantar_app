<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\RentangTanggal;
use App\Models\Merchant;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Table;
use UnitEnum;

class LaporanMitra extends Page implements HasTable
{
    use InteractsWithTable, RentangTanggal;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-building-storefront';
    protected static string|UnitEnum|null $navigationGroup = 'Keuangan';
    protected static ?string $navigationLabel = 'Laporan Mitra & Komisi';
    protected static ?string $slug = 'laporan-mitra';
    protected static ?int $navigationSort = 4;
    protected string $view = 'filament.pages.laporan-tabel';

    public function getTitle(): string
    {
        return 'Laporan Mitra & Komisi';
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(function () {
                [$dari, $sampai] = $this->rentang();
                $kondisi = fn ($q) => $q->where('status', 'selesai')->whereBetween('created_at', [$dari, $sampai]);

                return Merchant::query()
                    ->withCount(['orders as pesanan_selesai' => $kondisi])
                    ->withSum(['orders as penjualan' => $kondisi], 'subtotal')
                    ->withSum(['orders as total_ongkir' => $kondisi], 'delivery_fee');
            })
            ->defaultSort('penjualan', 'desc')
            ->columns([
                TextColumn::make('name')->label('Mitra')->searchable()->sortable(),
                TextColumn::make('pesanan_selesai')->label('Pesanan selesai')->sortable(),
                TextColumn::make('penjualan')->label('Penjualan makanan')->money('IDR', locale: 'id')->placeholder('Rp 0')->sortable(),
                TextColumn::make('commission_percent')->label('Komisi')->suffix('%'),
                TextColumn::make('komisi')->label('Komisi SiAntarFood')
                    ->state(fn ($record) => 
                        ((float) ($record->penjualan ?? 0) * (float) ($record->commission_percent ?? 0)) / 100
)->money('IDR', locale: 'id'),
                TextColumn::make('setoran')->label('Setoran ke mitra')
                    ->state(fn ($record) => 
                        ((float) ($record->penjualan ?? 0) * (100 - (float) ($record->commission_percent ?? 0))) / 100
)->money('IDR', locale: 'id'),
            ])
            ->filters([$this->tanggalFilter()], layout: FiltersLayout::AboveContent)
            ->headerActions([
                Action::make('csv')->label('Unduh CSV')->icon('heroicon-o-arrow-down-tray')
                    ->action(fn () => $this->unduhCsv('laporan-mitra',
                        ['Mitra', 'Pesanan selesai', 'Penjualan', 'Komisi %', 'Komisi SiAntarFood', 'Setoran ke mitra'],
                        $this->getFilteredTableQuery()->get()->map(fn ($r) => [
                            $r->name, $r->pesanan_selesai, $r->penjualan ?? 0, $r->commission_percent,
                            ($r->penjualan ?? 0) * $r->commission_percent / 100,
                            ($r->penjualan ?? 0) * (100 - $r->commission_percent) / 100,
                        ]))),
            ]);
    }
}
