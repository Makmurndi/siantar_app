<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('service_fee_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('amount')->default(2000);
            $table->boolean('is_active')->default(true);
            $table->string('label')->default('Biaya Layanan Aplikasi');
            $table->timestamps();
        });

        DB::table('service_fee_settings')->insert([
            'amount' => 2000,
            'is_active' => true,
            'label' => 'Biaya Layanan Aplikasi',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedInteger('service_fee')->default(0)->after('delivery_fee');
        });

        Schema::table('ride_orders', function (Blueprint $table) {
            $table->unsignedInteger('service_fee')->default(0)->after('fare');
            $table->unsignedInteger('total_amount')->default(0)->after('service_fee');
        });

        DB::table('ride_orders')->update(['total_amount' => DB::raw('fare + service_fee')]);
    }

    public function down(): void
    {
        Schema::table('ride_orders', fn (Blueprint $table) => $table->dropColumn(['service_fee', 'total_amount']));
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn('service_fee'));
        Schema::dropIfExists('service_fee_settings');
    }
};
