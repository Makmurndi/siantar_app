<?php

namespace App\Filament\Widgets;

use App\Filament\Concerns\MemakaiFilterDashboard;
use App\Models\Rating;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatistikWidget extends BaseWidget
{
    use MemakaiFilterDashboard;

    protected int|string|array $columnSpan = 'full';

    protected function getStats(): array
    {
        $semua = $this->orders()->count();
        $selesai = $this->orders()->where('orders.status', 'selesai');
        $jmlSelesai = (clone $selesai)->count();
        $omzet = (int) (clone $selesai)->sum('orders.total');
        $ongkir = (int) (clone $selesai)->sum('orders.delivery_fee');
        $batal = $this->orders()->where('orders.status', 'batal')->count();
        $tanpaDriver = $this->orders()->whereNull('orders.driver_profile_id')->whereIn('orders.status', ['menunggu', 'diproses'])->count();
        $rating = Rating::whereIn('order_id', $this->orders()->select('orders.id'))->where('score', '>', 0)->avg('score');

        return [
            Stat::make('Total pesanan', $semua)
                ->description("$jmlSelesai selesai · $batal batal · $tanpaDriver menunggu driver")->color('primary'),
            Stat::make('Omzet (pesanan selesai)', $this->rp($omzet))->description('Makanan + ongkir')->color('success'),
            Stat::make('Pendapatan ongkir', $this->rp($ongkir))->color('success'),
            Stat::make('Rata-rata nilai pesanan', $this->rp($jmlSelesai ? $omzet / $jmlSelesai : 0)),
            Stat::make('Tingkat penyelesaian', ($semua ? round($jmlSelesai / $semua * 100, 1) : 0) . '%')
                ->description('Pesanan selesai dari seluruh pesanan'),
            Stat::make('Rating driver rata-rata', $rating ? number_format($rating, 1) . ' / 5' : '-')->color('warning'),
        ];
    }
}
