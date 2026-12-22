<?php

namespace App\Filament\Widgets;

use App\Filament\Concerns\MemakaiFilterDashboard;
use App\Models\Payment;
use Filament\Widgets\ChartWidget;

class MetodePembayaranChart extends ChartWidget
{
    use MemakaiFilterDashboard;

    protected ?string $heading = 'Pembayaran lunas per metode (Rp)';
    protected ?string $maxHeight = '260px';

    protected function getType(): string
    {
        return 'doughnut';
    }

    protected function getData(): array
    {
        $baris = Payment::query()
            ->whereIn('order_id', $this->orders()->select('orders.id'))
            ->where('status', 'lunas')
            ->selectRaw('method, SUM(amount) as total')->groupBy('method')->pluck('total', 'method');

        $label = $data = [];
        foreach ($baris as $metode => $total) {
            $label[] = Payment::METHOD[$metode] ?? $metode;
            $data[] = (int) $total;
        }

        return ['labels' => $label, 'datasets' => [[
            'data' => $data,
            'backgroundColor' => ['#16a34a', '#eab308', '#3b82f6', '#a855f7', '#f97316'],
        ]]];
    }
}
