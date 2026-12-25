<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ride_driver_locations', function (Blueprint $table) {
            $table->id();

            $table->foreignId('driver_profile_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('ride_order_id')
                ->nullable()
                ->constrained()
                ->cascadeOnDelete();

            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);

            $table->decimal('accuracy', 8, 2)->nullable();

            $table->timestamp('recorded_at')->nullable();

            $table->timestamps();

            // Satu lokasi terakhir untuk setiap driver.
            $table->unique('driver_profile_id');

            $table->index('ride_order_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ride_driver_locations');
    }
};