<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('ratings', function (Blueprint $table) {
            $table->foreignId('merchant_id')->nullable()->after('driver_profile_id')->constrained()->nullOnDelete();
            $table->unsignedTinyInteger('merchant_score')->nullable()->after('score');
            $table->text('merchant_comment')->nullable()->after('comment');
            $table->foreignId('driver_profile_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('ratings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('merchant_id');
            $table->dropColumn(['merchant_score', 'merchant_comment']);
            // Jangan mengubah kembali nullable menjadi NOT NULL karena data lama mungkin memiliki rating resto saja.
        });
    }
};
