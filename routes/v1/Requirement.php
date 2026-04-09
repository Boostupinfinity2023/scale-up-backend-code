<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Requirement\Requirement;
use App\Http\Middleware\JwtMiddleware;

Route::prefix('v1')
    ->middleware(JwtMiddleware::class)
    ->group(function () {
        Route::post('/requirement/create', [Requirement::class, 'create']);
        Route::put('/requirement/update/{id}', [Requirement::class, 'update_requirement']);
    });
