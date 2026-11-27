<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\DeliveryController;
use App\Http\Controllers\Api\V1\OrderController;
use App\Http\Controllers\Api\V1\RouteController;

Route::prefix('v1')->name('api.v1.')->group(function () {
    // Public auth
    Route::post('auth/login', [AuthController::class, 'login'])->name('auth.login');

    // Protected delivery-boy / vendor API (Sanctum token)
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('route/customers', [RouteController::class, 'index'])->name('route.customers');
        Route::post('deliveries', [DeliveryController::class, 'store'])->name('deliveries.store');
        Route::get('orders', [OrderController::class, 'index'])->name('orders.index');
        Route::post('orders/{order}/fulfill', [OrderController::class, 'fulfill'])->name('orders.fulfill');
    });
});
