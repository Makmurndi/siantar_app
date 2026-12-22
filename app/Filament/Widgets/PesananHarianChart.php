<?php

namespace App\Filament\Widgets;

use App\Filament\Concerns\MemakaiFilterDashboard;
use Carbon\CarbonPeriod;
use Filament\Widgets\ChartWidget;

class PesananHarianChart extends ChartWidget
{
    use MemakaiFilterDashboard;

    protected ?string $heading = 'Tren pesanan & omzet harian';
    protected ?string $maxHeight = '300px';
    protected int|string|array $columnSpan = 'full';

    protected function getType(): string
    {
        return 'line';
    }

    protected function getData(): array
    {
        $baris = $this->orders()->where('orders.status', '!=', 'batal')
            ->selectRaw("DATE(orders.created_at) as tgl, COUNT(*) as jml,
                         SUM(CASE WHEN orders.status = 'selesai' THEN orders.total ELSE 0 END) as omzet")
            ->groupByRaw('DATE(orders.created_at)')
            ->get()->keyBy('tgl');

        $label = $jml = $omzet = [];
        foreach (CarbonPeriod::create($this->dari(), $this->sampai()) as $hari) {
            $k = $hari->format('Y-m-d');
            $label[] = $hari->format('d M');
            $jml[] = (int) ($baris[$k]->jml ?? 0);
            $omzet[] = (int) ($baris[$k]->omzet ?? 0);
        }

        return [
            'labels' => $label,
            'datasets' => [
                ['label' => 'Pesanan', 'data' => $jml, 'yAxisID' => 'y', 'tension' => 0.3,
                    'borderColor' => '#15803d', 'backgroundColor' => '#15803d33'],
                ['label' => 'Omzet (Rp)', 'data' => $omzet, 'yAxisID' => 'y1', 'tension' => 0.3,
                    'borderColor' => '#eab308', 'backgroundColor' => '#eab30833'],
            ],
        ];
    }

    protected function getOptions(): array
    {
        return ['scales' => [
            'y' => ['position' => 'left', 'beginAtZero' => true, 'ticks' => ['precision' => 0]],
            'y1' => ['position' => 'right', 'beginAtZero' => true, 'grid' => ['drawOnChartArea' => false]],
        ]];
    }
}
