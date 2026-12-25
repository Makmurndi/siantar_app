<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ride_dispatch_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('automatic_offer_duration_minutes')->default(2);
            $table->unsignedSmallInteger('manual_offer_duration_minutes')->default(5);
            $table->unsignedSmallInteger('auto_dispatch_after_minutes')->default(2);
            $table->timestamps();
        });

        DB::table('ride_dispatch_settings')->insert([
            'id' => 1,
            'automatic_offer_duration_minutes' => 2,
            'manual_offer_duration_minutes' => 5,
            'auto_dispatch_after_minutes' => 2,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('ride_dispatch_settings');
    }
};
