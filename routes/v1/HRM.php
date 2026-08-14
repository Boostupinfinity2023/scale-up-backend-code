<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HRM\LeaveController;
use App\Http\Controllers\HRM\DisableAutoCheckoutController;
use App\Http\Middleware\JwtMiddleware;

Route::prefix('v1')
    ->middleware(JwtMiddleware::class)
    ->group(function () {

        Route::post('/leave/create', [LeaveController::class, 'create']);
        Route::match(['GET', 'POST'], '/leave/list', [LeaveController::class, 'list']);
        Route::post('/leave/approve', [LeaveController::class, 'approve']);

        Route::match(['GET', 'POST'], '/disable-auto-checkout/list', [DisableAutoCheckoutController::class, 'list']);
        Route::get('/disable-auto-checkout/{id}', [DisableAutoCheckoutController::class, 'show']);
        Route::post('/disable-auto-checkout/status', [DisableAutoCheckoutController::class, 'updateStatus']);
    });
