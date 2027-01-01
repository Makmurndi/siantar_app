<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('jastips', function (Blueprint $table) {
            $table->string('buy_address')->nullable()->after('items');
            $table->decimal('distance_km', 8, 2)->nullable()->after('address');
        });
        Schema::table('ratings', function (Blueprint $table) {
            $table->foreignId('jastip_id')->nullable()->unique()->constrained()->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('ratings', fn (Blueprint $table) => $table->dropConstrainedForeignId('jastip_id'));
        Schema::table('jastips', fn (Blueprint $table) => $table->dropColumn(['buy_address', 'distance_km']));
    }
};
