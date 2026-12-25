<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ride_dispatch_settings', function (Blueprint $table) {
            $table->boolean('auto_dispatch_enabled')
                ->default(true)
                ->after('id');

            $table->unsignedSmallInteger('offer_duration_minutes')
                ->default(2)
                ->after('auto_dispatch_enabled');
        });

        // Pertahankan nilai durasi yang sebelumnya sudah disimpan Admin.
        // Jika sebelumnya berbeda, gunakan nilai otomatis sebagai nilai awal
        // durasi tunggal; setelah itu durasi ini berlaku untuk semua penawaran.
        DB::table('ride_dispatch_settings')->update([
            'offer_duration_minutes' => DB::raw('automatic_offer_duration_minutes'),
        ]);

        Schema::table('ride_dispatch_settings', function (Blueprint $table) {
            $table->dropColumn([
                'automatic_offer_duration_minutes',
                'manual_offer_duration_minutes',
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('ride_dispatch_settings', function (Blueprint $table) {
            $table->unsignedSmallInteger('automatic_offer_duration_minutes')
                ->default(2);
            $table->unsignedSmallInteger('manual_offer_duration_minutes')
                ->default(5);
        });

        DB::table('ride_dispatch_settings')->update([
            'automatic_offer_duration_minutes' => DB::raw('offer_duration_minutes'),
            'manual_offer_duration_minutes' => DB::raw('offer_duration_minutes'),
        ]);

        Schema::table('ride_dispatch_settings', function (Blueprint $table) {
            $table->dropColumn([
                'auto_dispatch_enabled',
                'offer_duration_minutes',
            ]);
        });
    }
};
