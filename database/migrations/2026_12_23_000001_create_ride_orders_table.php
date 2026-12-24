<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('ride_orders', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('driver_profile_id')->nullable()->constrained()->nullOnDelete();
            $table->string('service_type', 20)->index(); // motor | mobil
            $table->text('pickup_address');
            $table->decimal('pickup_latitude', 10, 7);
            $table->decimal('pickup_longitude', 10, 7);
            $table->text('destination_address');
            $table->decimal('destination_latitude', 10, 7);
            $table->decimal('destination_longitude', 10, 7);
            $table->decimal('distance_km', 7, 2);
            $table->unsignedInteger('fare');
            $table->string('status')->default('menunggu')->index();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['status', 'service_type', 'driver_profile_id']);
        });
    }

    public function down(): void { Schema::dropIfExists('ride_orders'); }
};
