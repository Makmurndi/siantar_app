<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // USERS: admin, pelanggan, dan driver memakai satu tabel (dibedakan kolom role)
        Schema::table('users', function (Blueprint $t) {
            $t->string('phone')->nullable()->unique()->after('email');
            $t->string('role')->default('customer')->after('password');
            $t->text('address')->nullable()->after('role');
            $t->boolean('is_active')->default(true)->after('address');
        });

        Schema::create('driver_profiles', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $t->string('license_number')->nullable();
            $t->date('license_expires_at')->nullable();
            $t->string('status')->default('offline');
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('vehicles', function (Blueprint $t) {
            $t->id();
            $t->foreignId('driver_profile_id')->constrained()->cascadeOnDelete();
            $t->string('plate_number')->unique();
            $t->string('type')->default('motor');
            $t->string('brand');
            $t->unsignedSmallInteger('year')->nullable();
            $t->string('color')->nullable();
            $t->string('status')->default('aktif');
            $t->date('tax_expires_at')->nullable();
            $t->timestamps();
        });

        Schema::create('food_categories', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique();
            $t->text('description')->nullable();
            $t->timestamps();
        });

        Schema::create('merchants', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('owner_name')->nullable();
            $t->string('phone')->nullable();
            $t->text('address');
            $t->time('opens_at')->nullable();
            $t->time('closes_at')->nullable();
            $t->decimal('commission_percent', 5, 2)->default(10);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('food_products', function (Blueprint $t) {
            $t->id();
            $t->foreignId('merchant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('food_category_id')->constrained()->restrictOnDelete();
            $t->string('name');
            $t->text('description')->nullable();
            $t->unsignedInteger('price');
            $t->string('image')->nullable();
            $t->boolean('is_available')->default(true);
            $t->timestamps();
        });

        // Pengaturan tarif ongkir (di luar ERD, dipakai untuk menghitung orders.delivery_fee)
        Schema::create('tariffs', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->unsignedInteger('base_fee')->default(3000);
            $t->unsignedInteger('threshold_km')->default(10);
            $t->unsignedInteger('rate_near')->default(2000);
            $t->unsignedInteger('rate_far')->default(3000);
            $t->boolean('is_active')->default(false);
            $t->timestamps();
        });

        Schema::create('orders', function (Blueprint $t) {
            $t->id();
            $t->string('code')->unique();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();            // pelanggan (memesan)
            $t->foreignId('merchant_id')->constrained()->restrictOnDelete();        // mitra (menerima)
            $t->foreignId('driver_profile_id')->nullable()->constrained()->nullOnDelete(); // driver (menjalankan)
            $t->text('delivery_address');
            $t->decimal('distance_km', 6, 1)->default(1);
            $t->unsignedInteger('subtotal')->default(0);
            $t->unsignedInteger('delivery_fee')->default(0);
            $t->unsignedInteger('total')->default(0);
            $t->string('status')->default('menunggu')->index();
            $t->text('notes')->nullable();
            $t->timestamps();
        });

        Schema::create('order_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('food_product_id')->constrained()->restrictOnDelete();
            $t->string('name');                       // salinan nama saat dipesan
            $t->unsignedInteger('price');             // salinan harga saat dipesan
            $t->unsignedInteger('quantity')->default(1);
            $t->timestamps();
        });

        Schema::create('order_status_histories', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->string('status');
            $t->string('note')->nullable();
            $t->timestamp('created_at')->useCurrent();
        });

        Schema::create('payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->string('method')->default('tunai');
            $t->unsignedInteger('amount');
            $t->string('status')->default('belum_bayar');
            $t->string('reference')->nullable();
            $t->dateTime('paid_at')->nullable();
            $t->timestamps();
        });

        Schema::create('ratings', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->unique()->constrained()->cascadeOnDelete();   // 1 pesanan : 0..1 penilaian
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();              // pemberi nilai
            $t->foreignId('driver_profile_id')->constrained()->cascadeOnDelete();    // driver yang dinilai
            $t->unsignedTinyInteger('score');
            $t->text('comment')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['ratings', 'payments', 'order_status_histories', 'order_items', 'orders', 'tariffs',
                  'food_products', 'merchants', 'food_categories', 'vehicles', 'driver_profiles'] as $t) {
            Schema::dropIfExists($t);
        }
        Schema::table('users', function (Blueprint $t) {
            $t->dropUnique(['phone']);
            $t->dropColumn(['phone', 'role', 'address', 'is_active']);
        });
    }
};
