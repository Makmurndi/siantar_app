<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CatalogController;
use App\Http\Controllers\Api\V1\Customer\OrderController as CustomerOrder;
use App\Http\Controllers\Api\V1\Driver\OrderController as DriverOrder;
use App\Http\Controllers\Api\V1\Driver\ProfileController as DriverProfile;
use Illuminate\Support\Facades\Route;

// Semua URL diawali /api  ->  contoh: POST /api/v1/auth/login
Route::prefix('v1')->group(function () {
    // ---- Publik ----
    Route::post('auth/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
    Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

    Route::get('categories', [CatalogController::class, 'categories']);
    Route::get('merchants', [CatalogController::class, 'merchants']);
    Route::get('merchants/{merchant}', [CatalogController::class, 'merchant']);
    Route::get('fee-estimate', [CatalogController::class, 'feeEstimate']);

    // ---- Wajib login (Bearer token) ----
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('auth/logout', [AuthController::class, 'logout']);
        Route::get('me', [AuthController::class, 'me']);
        Route::put('me', [AuthController::class, 'update']);

        // ---- Aplikasi pelanggan ----
        Route::middleware('role:customer')->prefix('customer')->group(function () {
            Route::get('orders', [CustomerOrder::class, 'index']);
            Route::post('orders', [CustomerOrder::class, 'store']);
            Route::get('orders/{order:code}', [CustomerOrder::class, 'show']);
            Route::post('orders/{order:code}/cancel', [CustomerOrder::class, 'cancel']);
            Route::post('orders/{order:code}/payments', [CustomerOrder::class, 'pay']);
            Route::post('orders/{order:code}/rating', [CustomerOrder::class, 'rate']);
        });

        // ---- Aplikasi driver ----
        Route::middleware('role:driver')->prefix('driver')->group(function () {
            Route::get('profile', [DriverProfile::class, 'show']);
            Route::patch('status', [DriverProfile::class, 'updateStatus']);
            Route::get('earnings', [DriverProfile::class, 'earnings']);

            Route::get('orders/available', [DriverOrder::class, 'available']);
            Route::get('orders', [DriverOrder::class, 'mine']);
            Route::get('orders/{order:code}', [DriverOrder::class, 'show']);
            Route::post('orders/{order:code}/accept', [DriverOrder::class, 'accept']);
            Route::post('orders/{order:code}/status', [DriverOrder::class, 'updateStatus']);
        });
    });
});
