<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\DeliveryController;
use App\Http\Controllers\Api\V1\OrderController;
use App\Http\Controllers\Api\V1\RouteController;
use App\Http\Controllers\Api\V1\TripController;
use App\Http\Controllers\Api\V1\PaymentClaimController;
use App\Http\Controllers\Api\V1\JarAuditController;
use App\Http\Controllers\Api\V1\DashboardSummaryController;

Route::prefix('v1')->name('api.v1.')->group(function () {
    // Public auth
    Route::post('auth/login', [AuthController::class, 'login'])->name('auth.login');
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('auth/logout', [AuthController::class, 'logout'])->name('auth.logout');
        Route::get('me', [AuthController::class, 'me'])->name('auth.me');

        // Delivery run sheet & route customers
        Route::get('run-sheet', [RouteController::class, 'runSheet'])->name('run-sheet');
        Route::get('route/customers', [RouteController::class, 'index'])->name('route.customers');

        // Deliveries (single-tap logging)
        Route::post('deliveries', [DeliveryController::class, 'store'])->name('deliveries.store');
        Route::put('deliveries/{delivery}', [DeliveryController::class, 'update'])->name('deliveries.update');
        Route::delete('deliveries/{delivery}', [DeliveryController::class, 'destroy'])->name('deliveries.destroy');

        // Orders
        Route::get('orders', [OrderController::class, 'index'])->name('orders.index');
        Route::post('orders/{order}/fulfill', [OrderController::class, 'fulfill'])->name('orders.fulfill');

        // Trip reconciliation (delivery boy load-out / load-in)
        Route::post('trips/load-out', [TripController::class, 'loadOut'])->name('trips.load-out');
        Route::post('trips/load-in', [TripController::class, 'loadIn'])->name('trips.load-in');
        Route::get('trips/today', [TripController::class, 'today'])->name('trips.today');
        Route::post('trips/close-day', [TripController::class, 'closeDay'])->name('trips.close-day');

        // Payment claims
        Route::get('payment-claims', [PaymentClaimController::class, 'index'])->name('payment-claims.index');
        Route::post('payment-claims/{claim}/approve', [PaymentClaimController::class, 'approve'])->name('payment-claims.approve');
        Route::post('payment-claims/{claim}/reject', [PaymentClaimController::class, 'reject'])->name('payment-claims.reject');

        // Jar audit
        Route::post('customers/{customer}/jar-audit', [JarAuditController::class, 'audit'])->name('customers.jar-audit');

        // Dashboard summary
        Route::get('dashboard/summary', [DashboardSummaryController::class, 'summary'])->name('dashboard.summary');
    });
});
