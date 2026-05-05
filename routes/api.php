<?php

use Illuminate\Support\Facades\Route;
use ESolution\BCAPayment\Http\Controllers\AuthTokenB2BController;
use ESolution\BCAPayment\Http\Controllers\BcaNotificationController;


Route::prefix('api')->group(function () {
    
    Route::post('/bca/openapi/v1.0/access-token/b2b', [\ESolution\BCAPayment\Http\Controllers\AuthTokenB2BController::class, 'handle']);
    Route::post('/bca/{tenantId}/openapi/v1.0/access-token/b2b', [\ESolution\BCAPayment\Http\Controllers\AuthTokenB2BController::class, 'handle']);

    Route::post('/bca/openapi/v1.0/transfer-va/inquiry', [BcaNotificationController::class, 'inquiry']);
    Route::post('/bca/{tenantId}/openapi/v1.0/transfer-va/inquiry', [BcaNotificationController::class, 'inquiry']);
    
    Route::post('/bca/openapi/v1.0/transfer-va/payment', [BcaNotificationController::class, 'payment']);
    Route::post('/bca/{tenantId}/openapi/v1.0/transfer-va/payment', [BcaNotificationController::class, 'payment']);
});

