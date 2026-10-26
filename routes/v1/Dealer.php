<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Dealer\OrderController;
use App\Http\Middleware\JwtMiddleware;

Route::prefix('v1')
    ->middleware(JwtMiddleware::class)
    ->group(function () {

        Route::post('/order/create', [OrderController::class, 'create']);
        Route::post('/order/delivery-status/{id}', [OrderController::class, 'updateDeliveryStatus']);
        Route::match(['GET', 'POST'], '/order/list', [OrderController::class, 'list']);
    });
