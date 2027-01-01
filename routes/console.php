<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Periksa penawaran dan cari driver berikutnya setiap 10 detik.
// Ini membuat kedaluwarsa dan penawaran ulang tidak perlu menunggu satu menit.
Schedule::command('rides:dispatch')
    ->everyTenSeconds()
    ->withoutOverlapping();

// Batas 3 menit respons warung dan pencarian driver makanan.
Schedule::command('orders:process')
    ->everyTenSeconds()
    ->withoutOverlapping();

// Refund otomatis untuk pesanan batal yang sudah dibayar.
Schedule::command('payments:refund')
    ->everyMinute()
    ->withoutOverlapping();

// Pencarian driver jastip dan batal otomatis.
Schedule::call(fn () => app(\App\Services\JastipDispatchService::class)->process())
    ->name('jastip:dispatch')
    ->everyTenSeconds()
    ->withoutOverlapping();
