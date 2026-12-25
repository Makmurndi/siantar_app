<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ride_order_offers', function (Blueprint $table) {
            $table->id();

            // Pesanan perjalanan yang ditawarkan
            $table->foreignId('ride_order_id')
                ->constrained('ride_orders')
                ->cascadeOnDelete();

            // Driver yang menerima tawaran
            $table->foreignId('driver_profile_id')
                ->constrained('driver_profiles')
                ->cascadeOnDelete();

            // Admin yang mengirim tawaran (nullable untuk otomatis)
            $table->foreignId('offered_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // Sumber penawaran
            $table->string('source', 20)->default('automatic');

            // Status penawaran
            $table->string('status', 20)->default('pending');

            // Batas waktu driver merespons
            $table->timestamp('expires_at');

            // Waktu driver merespons
            $table->timestamp('responded_at')->nullable();

            $table->timestamps();

            // Satu driver tidak boleh mendapat tawaran aktif
            // berulang untuk pesanan yang sama.
            $table->unique(
                ['ride_order_id', 'driver_profile_id'],
                'ride_offer_order_driver_unique'
            );

            // Mempermudah pencarian tawaran yang masih menunggu.
            $table->index(
                ['driver_profile_id', 'status', 'expires_at'],
                'ride_offer_driver_status_expiry_index'
            );

            $table->index(
                ['ride_order_id', 'status'],
                'ride_offer_order_status_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ride_order_offers');
    }
};
