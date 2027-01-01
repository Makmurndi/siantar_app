<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Services\FoodDispatchService;
use Illuminate\Console\Command;

class ProcessFoodOrders extends Command
{
    protected $signature = 'orders:process';

    protected $description = 'Batalkan pesanan yang tidak direspons warung dan cari driver';

    public function handle(FoodDispatchService $dispatch): int
    {
        Order::expireOverdue();
        \App\Models\DriverProfile::pulihkanStatus();
        $dispatch->run();

        return self::SUCCESS;
    }
}
