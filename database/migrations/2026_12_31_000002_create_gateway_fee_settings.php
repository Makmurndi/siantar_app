<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('gateway_fee_settings', function (Blueprint $table) {
            $table->id();
            $table->string('channel')->unique();
            $table->string('label');
            $table->decimal('percentage', 7, 4)->nullable();
            $table->unsignedInteger('fixed_amount')->nullable();
            $table->boolean('tax_included')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        foreach ([['qris', 'QRIS'], ['gopay', 'GoPay'], ['dana', 'DANA'], ['ovo', 'OVO']] as [$channel, $label]) {
            DB::table('gateway_fee_settings')->insert([
                'channel' => $channel,
                'label' => $label,
                'notes' => 'Tarif merchant belum diverifikasi. Isi berdasarkan dashboard/kontrak Midtrans.',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('gateway_fee_settings');
    }
};
