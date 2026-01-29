<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Users\UserController;
use App\Http\Middleware\JwtMiddleware;

Route::prefix('v1')
    ->middleware(JwtMiddleware::class)
    ->group(function () {
        
        Route::match(['get', 'post'], '/users', [UserController::class, 'index']);
        Route::post('/users/create', [UserController::class, 'create']);
        Route::put('/users/update/{id}', [UserController::class, 'update']);
        Route::delete('/users/delete/{id}', [UserController::class, 'delete']);
        Route::post('/documents/reupload', [UserController::class, 'reupload']);
});
