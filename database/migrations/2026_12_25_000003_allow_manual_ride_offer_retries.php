<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ride_order_offers', function (Blueprint $table) {
            // Simpan riwayat setiap percobaan. Otomatis tetap tidak
            // mengulang driver yang sama; Admin dapat mengirim ulang
            // tawaran secara manual setelah percobaan sebelumnya selesai.
            $table->dropUnique('ride_offer_order_driver_unique');
        });
    }

    public function down(): void
    {
        Schema::table('ride_order_offers', function (Blueprint $table) {
            $table->unique(
                ['ride_order_id', 'driver_profile_id'],
                'ride_offer_order_driver_unique'
            );
        });
    }
};
