<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Activity\ActivityController;
use App\Http\Controllers\Activity\ActivityListController;
use App\Http\Middleware\JwtMiddleware;

Route::prefix('v1')
    ->middleware(JwtMiddleware::class)
    ->group(function () {
        Route::post('/activities/create', [ActivityController::class, 'store']);
        Route::post('/activities', [ActivityListController::class, 'index']);
        Route::get('/activities/{id}', [ActivityListController::class, 'show']);
    });
