<?php

namespace App\Filament\Pages;

use App\Filament\Widgets;
use App\Models\Merchant;
use BackedEnum;
use Filament\Forms\Components\{DatePicker, Select};
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class Dashboard extends BaseDashboard
{
    use HasFiltersForm;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-chart-pie';
    protected static ?string $navigationLabel = 'Dashboard Analisis';

    public function getTitle(): string
    {
        return 'Dashboard Analisis';
    }

    public function filtersForm(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->schema([
                DatePicker::make('dari')->label('Dari tanggal')->default(now()->startOfMonth()),
                DatePicker::make('sampai')->label('Sampai tanggal')->default(now()),
                Select::make('merchant_id')->label('Mitra')->placeholder('Semua mitra')
                    ->options(fn () => Merchant::orderBy('name')->pluck('name', 'id')),
            ])->columns(3),
        ]);
    }

    public function getWidgets(): array
    {
        return [
            Widgets\StatistikWidget::class,
            Widgets\PesananHarianChart::class,
            Widgets\StatusPesananChart::class,
            Widgets\MetodePembayaranChart::class,
            Widgets\JamSibukChart::class,
            Widgets\MitraTerlarisWidget::class,
            Widgets\MenuTerlarisWidget::class,
            Widgets\DriverTerbaikWidget::class,
        ];
    }
}
