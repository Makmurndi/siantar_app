<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('jastips', function (Blueprint $table) {
            $table->foreignId('offered_driver_id')->nullable()->constrained('driver_profiles')->nullOnDelete();
            $table->timestamp('offered_at')->nullable();
            $table->timestamp('searching_since')->nullable();
            $table->json('tried')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('jastips', function (Blueprint $table) {
            $table->dropConstrainedForeignId('offered_driver_id');
            $table->dropColumn(['offered_at', 'searching_since', 'tried']);
        });
    }
};
