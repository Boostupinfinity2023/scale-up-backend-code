<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Announcement\AnnouncementController;
use App\Http\Middleware\JwtMiddleware;

Route::prefix('v1')
    ->middleware(JwtMiddleware::class)
    ->group(function () {
        Route::post('/announcement/create', [AnnouncementController::class, 'store']);
        Route::match(['GET', 'POST'], '/announcement/list', [AnnouncementController::class, 'index']);
    });
