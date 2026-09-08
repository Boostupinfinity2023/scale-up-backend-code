<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Activity\ActivityController;
use App\Http\Controllers\Activity\ActivityListController;
use App\Http\Middleware\JwtMiddleware;
use App\Http\Controllers\Notifications\NotificationFeedController;


Route::prefix('v1')
    ->middleware(JwtMiddleware::class)
    ->group(function () {
        Route::post('/activities/create', [ActivityController::class, 'store']);
        Route::match(['put', 'post'], '/activities/payment-status/{id}', [ActivityController::class, 'updatePaymentStatus']);
        Route::match(['delete', 'post'], '/activities/delete/{id}', [ActivityController::class, 'delete']);
        Route::post('/activities', [ActivityListController::class, 'index']);
        Route::get('/activities/{id}', [ActivityListController::class, 'show']);

        Route::get('/notifications/feed', [NotificationFeedController::class, 'index']);
    });
