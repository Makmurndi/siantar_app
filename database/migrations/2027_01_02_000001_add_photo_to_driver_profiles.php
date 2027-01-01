<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('driver_profiles', fn (Blueprint $t) => $t->string('photo')->nullable());

        // Driver harus melengkapi profil dulu sebelum online lagi.
        DB::table('driver_profiles')->where('status', 'tersedia')->update(['status' => 'offline']);
    }

    public function down(): void
    {
        Schema::table('driver_profiles', fn (Blueprint $t) => $t->dropColumn('photo'));
    }
};
