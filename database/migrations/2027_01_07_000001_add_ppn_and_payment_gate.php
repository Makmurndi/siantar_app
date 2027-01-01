<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('service_fee_settings', function (Blueprint $t) {
            $t->boolean('ppn_active')->default(false);
            $t->unsignedTinyInteger('ppn_rate')->default(11);
        });
        foreach (['orders', 'ride_orders'] as $name) {
            Schema::table($name, function (Blueprint $t) {
                $t->unsignedInteger('ppn_amount')->default(0);
                $t->boolean('awaiting_payment')->default(false);
            });
        }
        Schema::table('ride_orders', fn (Blueprint $t) => $t->timestamp('released_at')->nullable());
        \Illuminate\Support\Facades\DB::table('ride_orders')->where('total_amount', 0)
            ->update(['total_amount' => \Illuminate\Support\Facades\DB::raw('fare + service_fee')]);
    }

    public function down(): void
    {
        Schema::table('ride_orders', fn (Blueprint $t) => $t->dropColumn('released_at'));
        foreach (['orders', 'ride_orders'] as $name) {
            Schema::table($name, fn (Blueprint $t) => $t->dropColumn(['ppn_amount', 'awaiting_payment']));
        }
        Schema::table('service_fee_settings', fn (Blueprint $t) => $t->dropColumn(['ppn_active', 'ppn_rate']));
    }
};
