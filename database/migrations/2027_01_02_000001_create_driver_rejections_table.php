<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('driver_rejections', function (Blueprint $t) {
            $t->id();
            $t->string('type', 10); // food | ride
            $t->unsignedBigInteger('order_id');
            $t->foreignId('driver_profile_id')->constrained()->cascadeOnDelete();
            $t->timestamps();
            $t->unique(['type', 'order_id', 'driver_profile_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('driver_rejections');
    }
};
