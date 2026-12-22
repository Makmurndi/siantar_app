<?php

namespace App\Filament\Widgets;

use App\Filament\Concerns\MemakaiFilterDashboard;
use Filament\Widgets\ChartWidget;

class JamSibukChart extends ChartWidget
{
    use MemakaiFilterDashboard;

    protected ?string $heading = 'Jam tersibuk (jumlah pesanan per jam)';
    protected ?string $maxHeight = '260px';
    protected int|string|array $columnSpan = 'full';

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        // HOUR() tersedia di MySQL/MariaDB.
        $baris = $this->orders()->where('orders.status', '!=', 'batal')
            ->selectRaw('HOUR(orders.created_at) as jam, COUNT(*) as jml')
            ->groupByRaw('HOUR(orders.created_at)')->pluck('jml', 'jam');

        $label = $data = [];
        for ($j = 0; $j < 24; $j++) {
            $label[] = sprintf('%02d:00', $j);
            $data[] = (int) ($baris[$j] ?? 0);
        }

        return ['labels' => $label, 'datasets' => [[
            'label' => 'Pesanan', 'data' => $data, 'backgroundColor' => '#15803d',
        ]]];
    }

    protected function getOptions(): array
    {
        return ['plugins' => ['legend' => ['display' => false]], 'scales' => ['y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]]]];
    }
}
