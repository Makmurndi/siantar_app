<?php

namespace App\Filament\Concerns;

use App\Models\Order;
use Carbon\Carbon;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Illuminate\Database\Eloquent\Builder;

/** Dipakai widget dashboard: membaca filter tanggal & mitra dari halaman Dashboard. */
trait MemakaiFilterDashboard
{
    use InteractsWithPageFilters;

    protected function dari(): Carbon
    {
        return Carbon::parse($this->filters['dari'] ?? now()->startOfMonth())->startOfDay();
    }

    protected function sampai(): Carbon
    {
        return Carbon::parse($this->filters['sampai'] ?? now())->endOfDay();
    }

    /** Terapkan rentang tanggal dan mitra ke query apa pun yang memakai tabel `orders`. */
    protected function terapkan($query)
    {
        return $query
            ->whereBetween('orders.created_at', [$this->dari(), $this->sampai()])
            ->when($this->filters['merchant_id'] ?? null, fn ($q, $v) => $q->where('orders.merchant_id', $v));
    }

    protected function orders(): Builder
    {
        return $this->terapkan(Order::query());
    }

    protected function rp(float|int $n): string
    {
        return 'Rp ' . number_format($n, 0, ',', '.');
    }
}
