<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->foreignId('order_id')->nullable()->change();
            $table->foreignId('ride_order_id')->nullable()->after('order_id')->constrained('ride_orders')->cascadeOnDelete();
        });
        Schema::table('payments', function (Blueprint $table) {
            $table->index(['ride_order_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropIndex(['ride_order_id', 'status']);
            $table->dropConstrainedForeignId('ride_order_id');
            // order_id remains nullable so existing ride payment rows can be safely removed first.
        });
    }
};
