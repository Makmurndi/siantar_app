<?php

namespace App\Filament\Resources\OrderResource\Pages;

use App\Filament\Pages\ManajemenPesanan;
use App\Filament\Resources\OrderResource;
use Filament\Resources\Pages\ListRecords;

/** Daftar lama dialihkan ke halaman gabungan. */
class ListOrders extends ListRecords
{
    protected static string $resource = OrderResource::class;

    public function mount(): void
    {
        $this->redirect(ManajemenPesanan::getUrl());
    }
}
