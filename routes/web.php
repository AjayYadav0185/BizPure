<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

use App\Http\Controllers\CustomerPortalController;
use App\Http\Controllers\QrStickerController;

Route::prefix('c')->name('customer.')->group(function () {
    Route::get('/{portal_token}', [CustomerPortalController::class, 'show'])->name('portal');
    Route::post('/{portal_token}/reorder', [CustomerPortalController::class, 'reorder'])->name('reorder');
    Route::post('/{portal_token}/pause', [CustomerPortalController::class, 'pause'])->name('pause');
    Route::post('/{portal_token}/pay-confirm', [CustomerPortalController::class, 'confirmPayment'])->name('pay.confirm');
});

Route::middleware(['auth'])->prefix('vendor')->name('vendor.')->group(function () {
    Route::get('/qr-sticker/{token}', [QrStickerController::class, 'show'])->name('qr.sticker');
});
