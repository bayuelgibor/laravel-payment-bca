<?php

use Illuminate\Support\Facades\Route;
use ESolution\BCAPayment\Http\Controllers\BcaCallbackController;
use ESolution\BCAPayment\Http\Controllers\PaymentNotificationController;

Route::group([
    'prefix' => config('bca.routes.prefix'),
    'middleware' => config('bca.routes.middleware')
], function () {
    Route::post('/bca/va/callback', [BcaCallbackController::class, 'va'])->name('bca.va.callback');
    Route::post('/bca/qris/callback', [BcaCallbackController::class, 'qris'])->name('bca.qris.callback');
    Route::post('/bca/va/payment-notification', [PaymentNotificationController::class, 'receive'])->name('bca.va.payment_notification');
});

// Mock endpoints
Route::post('/bca/va/mock-create', [\ESolution\BCAPayment\Http\Controllers\MockController::class, 'createVa']);
Route::put('/bca/va/mock-update', [\ESolution\BCAPayment\Http\Controllers\MockController::class, 'updateVa']);
Route::post('/bca/va/mock-inquiry', [\ESolution\BCAPayment\Http\Controllers\MockController::class, 'inquiryVa']);
