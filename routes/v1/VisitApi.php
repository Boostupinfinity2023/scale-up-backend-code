<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Visit\ListController;
use App\Http\Middleware\JwtMiddleware;

Route::prefix('v1')
    ->middleware(JwtMiddleware::class)
    ->group(function () {

        Route::get('/visits/{visit_id}', [ListController::class, 'visit_info']);
    });
