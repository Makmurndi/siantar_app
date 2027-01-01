<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\RentangTanggal;
use App\Models\{DriverProfile, Order};
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Pages\Page;
use Filament\Tables\Columns\Summarizers\{Count, Sum};
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\{Filter, SelectFilter};
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class LaporanTransaksi extends Page implements HasTable
{
    use InteractsWithTable, RentangTanggal;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar';
    protected static string|UnitEnum|null $navigationGroup = 'Keuangan';
    protected static ?string $navigationLabel = 'Laporan Transaksi';
    protected static ?string $slug = 'laporan-transaksi';
    protected static ?int $navigationSort = 3;
    protected string $view = 'filament.pages.laporan-tabel';

    public function getTitle(): string
    {
        return 'Laporan Transaksi';
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(Order::query()->with(['customer', 'merchant', 'driverProfile.user'])->where('status', 'selesai'))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('code')->label('Kode')->searchable()->summarize(Count::make()->label('Jumlah transaksi')),
                TextColumn::make('created_at')->label('Tanggal')->dateTime('d M Y H:i')->sortable(),
                TextColumn::make('customer.name')->label('Pelanggan')->searchable(),
                TextColumn::make('merchant.name')->label('Mitra'),
                TextColumn::make('driverProfile.user.name')->label('Driver')->placeholder('-'),
                TextColumn::make('subtotal')->money('IDR', locale: 'id')
                    ->summarize(Sum::make()->money('IDR', locale: 'id')->label('Total makanan')),
                TextColumn::make('delivery_fee')->label('Ongkir')->money('IDR', locale: 'id')
                    ->summarize(Sum::make()->money('IDR', locale: 'id')->label('Total ongkir')),
                TextColumn::make('total')->money('IDR', locale: 'id')->sortable()
                    ->summarize(Sum::make()->money('IDR', locale: 'id')->label('Total transaksi')),
            ])
            ->filters([
                Filter::make('tanggal')
                    ->schema([
                        DatePicker::make('dari')->default(now()->startOfMonth()),
                        DatePicker::make('sampai')->default(now()),
                    ])
                    ->columns(2)
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['dari'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '>=', $v))
                        ->when($data['sampai'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '<=', $v))),
                SelectFilter::make('merchant_id')->label('Mitra')->relationship('merchant', 'name'),
                SelectFilter::make('driver_profile_id')->label('Driver')
                    ->options(fn () => DriverProfile::with('user')->get()->pluck('user.name', 'id')),
            ], layout: FiltersLayout::AboveContent)
            ->headerActions([
                Action::make('csv')->label('Unduh CSV')->icon('heroicon-o-arrow-down-tray')
                    ->action(fn () => $this->unduhCsv('laporan-transaksi',
                        ['Kode', 'Tanggal', 'Pelanggan', 'Mitra', 'Driver', 'Subtotal', 'Ongkir', 'Total'],
                        $this->getFilteredTableQuery()->orderByDesc('created_at')->get()->map(fn ($r) => [
                            $r->code, $r->created_at->format('Y-m-d H:i'), $r->customer?->name, $r->merchant?->name,
                            $r->driverProfile?->user?->name, $r->subtotal, $r->delivery_fee, $r->total,
                        ]))),
            ]);
    }
}
