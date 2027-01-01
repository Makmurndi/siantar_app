<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('ratings', function (Blueprint $t) {
            $t->unsignedBigInteger('order_id')->nullable()->change();
            $t->foreignId('ride_order_id')->nullable()->unique()->after('order_id')->constrained()->cascadeOnDelete();
        });

        Schema::create('item_ratings', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_item_id')->unique()->constrained()->cascadeOnDelete();
            $t->foreignId('food_product_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->unsignedTinyInteger('score');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('item_ratings');
        Schema::table('ratings', function (Blueprint $t) {
            $t->dropConstrainedForeignId('ride_order_id');
        });
    }
};
