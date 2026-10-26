<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Users\UserController;
use App\Http\Middleware\JwtMiddleware;
use App\Http\Controllers\Users\UserListController;

Route::prefix('v1')
    ->middleware(JwtMiddleware::class)
    ->group(function () {

        Route::get('/users/zone-options', [UserController::class, 'zoneOptions']);
        Route::match(['get', 'post'], '/users', [UserController::class, 'index']);
        Route::post('/users/create', [UserController::class, 'create']);
        Route::put('/users/update/{id}', [UserController::class, 'update']);
        Route::put('/users/status/{id}', [UserController::class, 'updateStatus']);
        Route::put('/users/reset-device/{id}', [UserController::class, 'resetRegisteredDevice']);
        Route::delete('/users/delete/{id}', [UserController::class, 'delete']);
        Route::post('/documents/reupload', [UserController::class, 'reupload']);

        Route::get('/tree/users', [UserListController::class, 'tree']);
        Route::get('/tree/users/find', [UserListController::class, 'findById']);
        Route::get('/tree/users/cache', [UserListController::class, 'clearCache']);
    });
