<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CatalogController;
use App\Http\Controllers\Api\V1\MerchantApplicationController;
use App\Http\Controllers\Api\V1\RouteDistanceController;
use App\Http\Controllers\Api\V1\MerchantPortalController;

use App\Http\Controllers\Api\V1\Customer\OrderController as CustomerOrder;
use App\Http\Controllers\Api\V1\Customer\RideOrderController as CustomerRideOrder;

use App\Http\Controllers\Api\V1\Driver\OrderController as DriverOrder;
use App\Http\Controllers\Api\V1\Driver\ProfileController as DriverProfile;
use App\Http\Controllers\Api\V1\Driver\RideOrderController as DriverRideOrder;

use App\Http\Controllers\Api\V1\Admin\RideOrderController as AdminRideOrder;
use App\Http\Controllers\Api\V1\Admin\DashboardController as AdminDashboard;
use App\Http\Controllers\Api\V1\Admin\ManagementController as AdminManagement;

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

    // Katalog makanan, banner promosi, dan merchant
    Route::get('banners', [CatalogController::class, 'banners']);

    Route::get('categories', [CatalogController::class, 'categories']);

    Route::get('merchants', [CatalogController::class, 'merchants']);

    Route::get('merchants/{merchant}', [CatalogController::class, 'merchant']);

    Route::get('fee-estimate', [CatalogController::class, 'feeEstimate']);
    Route::get('route-distance', [RouteDistanceController::class, 'estimate'])->middleware('throttle:30,1');


    // =====================================================
    // ROUTE PENGGUNA YANG SUDAH LOGIN
    // =====================================================

    Route::middleware('auth:sanctum')->group(function () {

        // -------------------------------------------------
        // AUTENTIKASI DAN PROFIL
        // -------------------------------------------------

        Route::post('auth/logout', [AuthController::class, 'logout']);

        Route::get('me', [AuthController::class, 'me']);

        Route::put('me', [AuthController::class, 'update']);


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

                Route::post(
                    'orders/{order:code}/cancel',
                    [CustomerOrder::class, 'cancel']
                );

                Route::post(
                    'orders/{order:code}/payments',
                    [CustomerOrder::class, 'pay']
                );

                Route::post(
                    'orders/{order:code}/rating',
                    [CustomerOrder::class, 'rate']
                );


                // -----------------------------------------
                // PESANAN PERJALANAN MOTOR DAN MOBIL
                // -----------------------------------------

                Route::get(
                    'rides',
                    [CustomerRideOrder::class, 'index']
                );

                Route::get(
                    'rides/estimate',
                    [CustomerRideOrder::class, 'estimate']
                );

                Route::post(
                    'rides',
                    [CustomerRideOrder::class, 'store']
                );

                Route::post(
                    'rides/{rideOrder}/cancel',
                    [CustomerRideOrder::class, 'cancel']
                );

                // Tracking lokasi driver oleh pelanggan
                Route::get(
                    'rides/{rideOrder}/tracking',
                    [CustomerRideOrder::class, 'tracking']
                );
            });


        // =================================================
        // DRIVER
        // =================================================

        Route::middleware('role:driver')
            ->prefix('driver')
            ->group(function () {

                // -----------------------------------------
                // PROFIL DAN STATUS DRIVER
                // -----------------------------------------

                Route::get(
                    'profile',
                    [DriverProfile::class, 'show']
                );

                Route::patch(
                    'status',
                    [DriverProfile::class, 'updateStatus']
                );

                Route::get(
                    'earnings',
                    [DriverProfile::class, 'earnings']
                );


                // -----------------------------------------
                // PESANAN MAKANAN
                // -----------------------------------------

                Route::get(
                    'orders/available',
                    [DriverOrder::class, 'available']
                );

                Route::get(
                    'orders',
                    [DriverOrder::class, 'mine']
                );

                Route::get(
                    'orders/{order:code}',
                    [DriverOrder::class, 'show']
                );

                Route::post(
                    'orders/{order:code}/accept',
                    [DriverOrder::class, 'accept']
                );

                Route::post(
                    'orders/{order:code}/status',
                    [DriverOrder::class, 'updateStatus']
                );


                // -----------------------------------------
                // TAWARAN PESANAN PERJALANAN
                // -----------------------------------------

                Route::get(
                    'rides/offers',
                    [DriverRideOrder::class, 'offers']
                );

                Route::post(
                    'rides/offers/{offer}/accept',
                    [DriverRideOrder::class, 'acceptOffer']
                );

                Route::post(
                    'rides/offers/{offer}/reject',
                    [DriverRideOrder::class, 'rejectOffer']
                );


                // -----------------------------------------
                // PESANAN PERJALANAN MOTOR DAN MOBIL
                // -----------------------------------------

                // Daftar pesanan lama (kompatibilitas)
                Route::get(
                    'rides/available',
                    [DriverRideOrder::class, 'available']
                );

                // Pesanan yang sudah diterima driver
                Route::get(
                    'rides',
                    [DriverRideOrder::class, 'mine']
                );

                // Penerimaan langsung lama
                Route::post(
                    'rides/{rideOrder}/accept',
                    [DriverRideOrder::class, 'accept']
                );

                // Memperbarui status perjalanan
                Route::post(
                    'rides/{rideOrder}/status',
                    [DriverRideOrder::class, 'updateStatus']
                );

                // Driver mengirim lokasi GPS
                Route::post(
                    'rides/{rideOrder}/location',
                    [DriverRideOrder::class, 'updateLocation']
                );

                // Driver memilih tarif hujan
                Route::patch(
                    'rides/{rideOrder}/tariff/rain',
                    [DriverRideOrder::class, 'selectRainTariff']
                );
            });


        // =================================================
        // MITRA UMKM (akun pedagang khusus)
        // =================================================
        Route::middleware('role:merchant')->prefix('merchant')->group(function () {
            Route::get('dashboard', [MerchantPortalController::class, 'dashboard']);
            Route::get('orders', [MerchantPortalController::class, 'orders']);
            Route::get('products', [MerchantPortalController::class, 'products']);
        });

        // =================================================
        // ADMIN
        // =================================================

        Route::middleware('role:admin')
            ->prefix('admin')
            ->group(function () {

                // Penugasan driver perjalanan
                Route::get(
                    'rides',
                    [AdminRideOrder::class, 'index']
                );

                Route::get(
                    'dashboard',
                    [AdminDashboard::class, 'index']
                );

                // Operasional pesanan makanan
                Route::get('orders', [AdminManagement::class, 'orders']);
                Route::get('orders/{order:code}', [AdminManagement::class, 'showOrder']);
                Route::post(
                    'orders/{order:code}/payments/{payment}/confirm',
                    [AdminManagement::class, 'confirmPayment']
                );

                Route::get('merchant-applications', [MerchantApplicationController::class, 'adminIndex']);
                Route::patch('merchant-applications/{application}/review', [MerchantApplicationController::class, 'review']);

                // Data master yang dapat dipantau Admin
                Route::get('drivers', [AdminManagement::class, 'drivers']);
                Route::patch('drivers/{driverProfile}', [AdminManagement::class, 'updateDriver']);
                Route::get('customers', [AdminManagement::class, 'customers']);
                Route::patch('customers/{user}', [AdminManagement::class, 'updateCustomer']);
                Route::get('merchants', [AdminManagement::class, 'merchants']);
                Route::patch('merchants/{merchant}', [AdminManagement::class, 'updateMerchant']);

                Route::get(
                    'rides/available-drivers',
                    [AdminRideOrder::class, 'availableDrivers']
                );

                Route::post(
                    'rides/{rideOrder}/offer',
                    [AdminRideOrder::class, 'offerDriver']
                );
            });


        // =================================================
        // OWNER
        // =================================================

        // Route API Owner akan ditambahkan setelah
        // controller dan kebutuhan dashboard Owner diperiksa.

    });

});
