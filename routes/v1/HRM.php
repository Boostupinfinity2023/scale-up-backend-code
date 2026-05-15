<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HRM\LeaveController;
use App\Http\Middleware\JwtMiddleware;

Route::prefix('v1')
    ->middleware(JwtMiddleware::class)
    ->group(function () {

        Route::post('/leave/create', [LeaveController::class, 'create']);
        Route::match(['GET', 'POST'], '/leave/list', [LeaveController::class, 'list']);
        Route::post('/leave/approve', [LeaveController::class, 'approve']);
    });
