<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $t) {
            $t->timestamp('merchant_deadline_at')->nullable()->index();
            $t->string('cancel_reason')->nullable();
            // Tawaran otomatis ke driver (satu driver pada satu waktu).
            $t->unsignedBigInteger('offered_driver_id')->nullable()->index();
            $t->timestamp('offer_expires_at')->nullable();
            $t->json('tried_driver_ids')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $t) => $t->dropColumn([
            'merchant_deadline_at', 'cancel_reason', 'offered_driver_id', 'offer_expires_at', 'tried_driver_ids',
        ]));
    }
};
