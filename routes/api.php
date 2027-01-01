<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CatalogController;
use App\Http\Controllers\Api\V1\MerchantApplicationController;
use App\Http\Controllers\Api\V1\RouteDistanceController;
use App\Http\Controllers\Api\V1\MerchantPortalController;

use App\Http\Controllers\Api\V1\Customer\OrderController as CustomerOrder;
use App\Http\Controllers\Api\V1\Customer\RideOrderController as CustomerRideOrder;
use App\Http\Controllers\Api\V1\Customer\MerchantRatingController;

use App\Http\Controllers\Api\V1\Driver\OrderController as DriverOrder;
use App\Http\Controllers\Api\V1\Driver\ProfileController as DriverProfile;
use App\Http\Controllers\Api\V1\Driver\RideOrderController as DriverRideOrder;

use App\Http\Controllers\Api\V1\Admin\RideOrderController as AdminRideOrder;
use App\Http\Controllers\Api\V1\Admin\DashboardController as AdminDashboard;
use App\Http\Controllers\Api\V1\Admin\ManagementController as AdminManagement;

// Profil customer (folder Api, bukan Api/V1)
use App\Http\Controllers\Api\ProfileController as AccountProfile;

use Illuminate\Support\Facades\Route;

// Semua URL menggunakan prefix /api/v1

Route::prefix('v1')->group(function () {

    // =====================================================
    // ROUTE PUBLIK
    // =====================================================

    Route::post('auth/register', [AuthController::class, 'register'])
        ->middleware('throttle:10,1');

    Route::post('auth/login', [AuthController::class, 'login'])
        ->middleware('throttle:10,1');

    Route::post('midtrans/notification', [\App\Http\Controllers\Api\V1\MidtransController::class, 'notification']);

    Route::post('auth/google', [AuthController::class, 'google'])
        ->middleware('throttle:10,1');

    // Foto menu, toko, dan banner
    Route::get('media/{path}', [\App\Http\Controllers\Api\V1\MediaController::class, 'show'])->where('path', '.*');

    // Foto profil customer (nama file acak)
    Route::get('profile-photo/{file}', [AccountProfile::class, 'photo']);

    // Katalog makanan, banner promosi, dan merchant
    Route::get('banners', [CatalogController::class, 'banners']);
    Route::get('categories', [CatalogController::class, 'categories']);
    Route::get('merchants', [CatalogController::class, 'merchants']);
    Route::get('merchants/{merchant}', [CatalogController::class, 'merchant']);
    Route::get('best-sellers', [CatalogController::class, 'bestSellers']);
    Route::get('fee-estimate', [CatalogController::class, 'feeEstimate']);
    Route::get('route-distance', [RouteDistanceController::class, 'estimate'])->middleware('throttle:30,1');

    // =====================================================
    // ROUTE PENGGUNA YANG SUDAH LOGIN
    // =====================================================

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('jastip', [\App\Http\Controllers\Api\V1\JastipController::class, 'index']);
        Route::post('jastip', [\App\Http\Controllers\Api\V1\JastipController::class, 'store'])->middleware('throttle:10,1');
        Route::post('jastip/{jastip}/rating', [\App\Http\Controllers\Api\V1\JastipController::class, 'rate']);
        Route::post('jastip/{jastip}', [\App\Http\Controllers\Api\V1\JastipController::class, 'action']);

        // -------------------------------------------------
        // AUTENTIKASI DAN PROFIL
        // -------------------------------------------------

        Route::post('auth/logout', [AuthController::class, 'logout']);

        Route::get('me', [AuthController::class, 'me']);

        Route::put('me', [AuthController::class, 'update']);

        Route::get('profile', [AccountProfile::class, 'show']);
        Route::get('eta-settings', [\App\Http\Controllers\Api\EtaSettingController::class, 'show']);
        Route::post('profile', [AccountProfile::class, 'update']);
        Route::post('profile/password', [AccountProfile::class, 'password'])
            ->middleware('throttle:10,1');

        // =================================================
        // CUSTOMER
        // =================================================

        Route::middleware('role:customer')
            ->prefix('customer')
            ->group(function () {

                Route::get('merchant-application', [MerchantApplicationController::class, 'showMine']);
                Route::post('merchant-application', [MerchantApplicationController::class, 'submit'])->middleware('throttle:5,1');

                // -----------------------------------------
                // PESANAN MAKANAN
                // -----------------------------------------

                Route::get('orders', [CustomerOrder::class, 'index']);
                Route::post('orders', [CustomerOrder::class, 'store']);
                Route::get('orders/{order:code}', [CustomerOrder::class, 'show']);
                Route::post('orders/{order:code}/cancel', [CustomerOrder::class, 'cancel']);
                Route::post('orders/{order:code}/payments', [CustomerOrder::class, 'pay']);

                Route::post('orders/{order:code}/snap', [\App\Http\Controllers\Api\V1\MidtransController::class, 'snap']);
                Route::post('orders/{order:code}/snap/sync', [\App\Http\Controllers\Api\V1\MidtransController::class, 'sync']);

                Route::post('orders/{order:code}/merchant-rating', [MerchantRatingController::class, 'store']);
                Route::post('orders/{order:code}/review', [\App\Http\Controllers\Api\V1\Customer\ReviewController::class, 'food']);
                Route::post('rides/{rideOrder}/review', [\App\Http\Controllers\Api\V1\Customer\ReviewController::class, 'ride']);
                Route::post('orders/{order:code}/rating', [CustomerOrder::class, 'rate']);

                // -----------------------------------------
                // PESANAN PERJALANAN MOTOR DAN MOBIL
                // -----------------------------------------

                Route::get('rides', [CustomerRideOrder::class, 'index']);
                Route::get('rides/estimate', [CustomerRideOrder::class, 'estimate']);
                Route::post('rides', [CustomerRideOrder::class, 'store']);
                Route::post('rides/{rideOrder}/cancel', [CustomerRideOrder::class, 'cancel']);

                // Pembayaran SiAntarPay (Midtrans) untuk SiAntar Jek dan Car
                Route::post('rides/{rideOrder}/snap', [\App\Http\Controllers\Api\V1\MidtransController::class, 'snapRide']);
                Route::post('rides/{rideOrder}/snap/sync', [\App\Http\Controllers\Api\V1\MidtransController::class, 'syncRide']);

                // Tracking lokasi driver oleh pelanggan
                Route::get('rides/{rideOrder}/tracking', [CustomerRideOrder::class, 'tracking']);
            });

        // =================================================
        // DRIVER
        // =================================================

        Route::middleware('role:driver')
            ->prefix('driver')
            ->group(function () {

                Route::get('ratings', [\App\Http\Controllers\Api\V1\RatingInboxController::class, 'driver']);

                // -----------------------------------------
                // PROFIL DAN STATUS DRIVER
                // -----------------------------------------

                Route::get('profile', [DriverProfile::class, 'show']);
                Route::post('profile', [DriverProfile::class, 'update']);
                Route::patch('status', [DriverProfile::class, 'updateStatus']);
                Route::get('earnings', [DriverProfile::class, 'earnings']);

                // -----------------------------------------
                // PESANAN MAKANAN
                // -----------------------------------------

                Route::get('orders/available', [DriverOrder::class, 'available']);
                Route::get('orders', [DriverOrder::class, 'mine']);
                Route::get('orders/{order:code}', [DriverOrder::class, 'show']);
                Route::post('orders/{order:code}/accept', [DriverOrder::class, 'accept']);
                Route::post('orders/{order:code}/status', [DriverOrder::class, 'updateStatus']);
                Route::post('orders/{order:code}/reject', [DriverOrder::class, 'reject']);

                // -----------------------------------------
                // TAWARAN PESANAN PERJALANAN
                // -----------------------------------------

                Route::get('rides/offers', [DriverRideOrder::class, 'offers']);
                Route::post('rides/offers/{offer}/accept', [DriverRideOrder::class, 'acceptOffer']);
                Route::post('rides/offers/{offer}/reject', [DriverRideOrder::class, 'rejectOffer']);

                // -----------------------------------------
                // PESANAN PERJALANAN MOTOR DAN MOBIL
                // -----------------------------------------

                // Daftar pesanan lama (kompatibilitas)
                Route::get('rides/available', [DriverRideOrder::class, 'available']);

                // Pesanan yang sudah diterima driver
                Route::get('rides', [DriverRideOrder::class, 'mine']);

                // Penerimaan langsung lama
                Route::post('rides/{rideOrder}/accept', [DriverRideOrder::class, 'accept']);

                // Menolak pesanan dari daftar "tersedia"
                Route::post('rides/{rideOrder}/reject', [DriverRideOrder::class, 'reject']);

                // Memperbarui status perjalanan
                Route::post('rides/{rideOrder}/status', [DriverRideOrder::class, 'updateStatus']);

                // Driver mengirim lokasi GPS
                Route::post('rides/{rideOrder}/location', [DriverRideOrder::class, 'updateLocation']);

                // Driver memilih tarif hujan
                Route::patch('rides/{rideOrder}/tariff/rain', [DriverRideOrder::class, 'selectRainTariff']);
            });

        // =================================================
        // MITRA UMKM (akun pedagang khusus)
        // =================================================

        Route::middleware('role:merchant')->prefix('merchant')->group(function () {
            Route::get('dashboard', [MerchantPortalController::class, 'dashboard']);
            Route::get('ratings', [\App\Http\Controllers\Api\V1\RatingInboxController::class, 'merchant']);
            Route::get('orders', [MerchantPortalController::class, 'orders']);
            Route::post('orders/{code}/accept', [MerchantPortalController::class, 'acceptOrder']);
            Route::post('orders/{code}/reject', [MerchantPortalController::class, 'rejectOrder']);
            Route::get('products', [MerchantPortalController::class, 'products']);
            Route::post('products', [MerchantPortalController::class, 'storeProduct']);
            // POST (bukan PUT) agar upload foto multipart terbaca oleh PHP
            Route::post('products/{id}', [MerchantPortalController::class, 'updateProduct']);
            Route::patch('products/{id}/availability', [MerchantPortalController::class, 'availability']);
            Route::delete('products/{id}', [MerchantPortalController::class, 'destroyProduct']);
            Route::get('profile', [MerchantPortalController::class, 'profile']);
            Route::post('profile', [MerchantPortalController::class, 'updateProfile']);
        });

        // =================================================
        // ADMIN
        // =================================================

        Route::middleware('role:admin')
            ->prefix('admin')
            ->group(function () {

                Route::post('eta-settings', [\App\Http\Controllers\Api\EtaSettingController::class, 'update']);

                // Penugasan driver perjalanan
                Route::get('rides', [AdminRideOrder::class, 'index']);
                Route::get('dashboard', [AdminDashboard::class, 'index']);

                // Operasional pesanan makanan
                Route::get('orders', [AdminManagement::class, 'orders']);
                Route::get('orders/{order:code}', [AdminManagement::class, 'showOrder']);
                Route::post('orders/{order:code}/payments/{payment}/confirm', [AdminManagement::class, 'confirmPayment']);

                Route::get('merchant-applications', [MerchantApplicationController::class, 'adminIndex']);
                Route::patch('merchant-applications/{application}/review', [MerchantApplicationController::class, 'review']);

                // Data master yang dapat dipantau Admin
                Route::get('drivers', [AdminManagement::class, 'drivers']);
                Route::patch('drivers/{driverProfile}', [AdminManagement::class, 'updateDriver']);
                Route::get('customers', [AdminManagement::class, 'customers']);
                Route::patch('customers/{user}', [AdminManagement::class, 'updateCustomer']);
                Route::get('merchants', [AdminManagement::class, 'merchants']);
                Route::patch('merchants/{merchant}', [AdminManagement::class, 'updateMerchant']);

                Route::get('rides/available-drivers', [AdminRideOrder::class, 'availableDrivers']);
                Route::post('rides/{rideOrder}/offer', [AdminRideOrder::class, 'offerDriver']);
            });

        // =================================================
        // OWNER
        // =================================================

        // Route API Owner akan ditambahkan setelah
        // controller dan kebutuhan dashboard Owner diperiksa.
    });
});
