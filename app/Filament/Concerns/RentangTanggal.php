<?php

namespace App\Filament\Concerns;

use Carbon\Carbon;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Filters\Filter;

/** Dipakai halaman laporan: filter rentang tanggal + unduh CSV. */
trait RentangTanggal
{
    protected function tanggalFilter(): Filter
    {
        return Filter::make('tanggal')
            ->schema([
                DatePicker::make('dari')->default(now()->startOfMonth()),
                DatePicker::make('sampai')->default(now()),
            ])
            ->columns(2)
            ->query(fn ($query) => $query); // rentang dibaca langsung lewat rentang()
    }

    /** @return array{0: Carbon, 1: Carbon} */
    protected function rentang(): array
    {
        $f = $this->tableFilters['tanggal'] ?? [];

        return [
            Carbon::parse($f['dari'] ?? now()->startOfMonth())->startOfDay(),
            Carbon::parse($f['sampai'] ?? now())->endOfDay(),
        ];
    }

    protected function unduhCsv(string $nama, array $header, iterable $baris)
    {
        return response()->streamDownload(function () use ($header, $baris) {
            $out = fopen('php://output', 'w');
            fputcsv($out, $header);
            foreach ($baris as $b) {
                fputcsv($out, $b);
            }
            fclose($out);
        }, $nama . '-' . now()->format('Ymd') . '.csv');
    }
}
