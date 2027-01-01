<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('merchants', fn (Blueprint $t) => $t->boolean('is_temporarily_closed')->default(false));
        Schema::table('food_products', fn (Blueprint $t) => $t->softDeletes());
    }

    public function down(): void
    {
        Schema::table('merchants', fn (Blueprint $t) => $t->dropColumn('is_temporarily_closed'));
        Schema::table('food_products', fn (Blueprint $t) => $t->dropSoftDeletes());
    }
};
