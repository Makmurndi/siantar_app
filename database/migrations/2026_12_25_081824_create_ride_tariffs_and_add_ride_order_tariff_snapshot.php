<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ride_tariffs', function (Blueprint $table) {
            $table->id();
            $table->string('service_type', 20); // motor | mobil
            $table->string('category', 20); // reguler | hujan | malam
            $table->unsignedInteger('rate_per_km')->default(0);
            $table->timestamps();

            $table->unique(
                ['service_type', 'category'],
                'ride_tariffs_service_category_unique'
            );
        });

        $now = now();

        $rows = [];

        foreach (['motor', 'mobil'] as $vehicle) {
            foreach (['reguler', 'hujan', 'malam'] as $category) {
                $rows[] = [
                    'service_type' => $vehicle,
                    'category' => $category,
                    'rate_per_km' => 0,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        DB::table('ride_tariffs')->insert($rows);

        Schema::table('ride_orders', function (Blueprint $table) {
            $table->foreignId('ride_tariff_id')
                ->nullable()
                ->constrained('ride_tariffs')
                ->nullOnDelete();

            // Snapshot tarif saat pesanan dibuat atau tarif diubah.
            $table->string('tariff_name')->nullable();
            $table->string('tariff_category', 20)->nullable();
            $table->unsignedInteger('rate_per_km')->nullable();
            $table->timestamp('tariff_selected_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('ride_orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('ride_tariff_id');
            $table->dropColumn([
                'tariff_name',
                'tariff_category',
                'rate_per_km',
                'tariff_selected_at',
            ]);
        });

        Schema::dropIfExists('ride_tariffs');
    }
};
