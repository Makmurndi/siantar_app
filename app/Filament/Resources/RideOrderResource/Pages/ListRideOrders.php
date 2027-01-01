<?php

namespace App\Filament\Resources\RideOrderResource\Pages;

use App\Filament\Pages\ManajemenPesanan;
use App\Filament\Resources\RideOrderResource;
use Filament\Resources\Pages\ListRecords;

/** Daftar lama dialihkan ke halaman gabungan. */
class ListRideOrders extends ListRecords
{
    protected static string $resource = RideOrderResource::class;

    public function mount(): void
    {
        $this->redirect(ManajemenPesanan::getUrl());
    }
}
