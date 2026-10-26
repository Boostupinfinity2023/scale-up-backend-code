<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Expense\ExpenseController;
use App\Http\Middleware\JwtMiddleware;

Route::prefix('v1')
    ->middleware(JwtMiddleware::class)
    ->group(function () {
        
        Route::post('/expense', [ExpenseController::class, 'index']);
        Route::match(['get', 'post'], '/expense/list-main', [ExpenseController::class, 'list_main']);
        Route::match(['get', 'post'], '/expense/list_main', [ExpenseController::class, 'list_main']);
        Route::post('/expense/add', [ExpenseController::class, 'create']);
        Route::put('/expense/update/{id}', [ExpenseController::class, 'update']);
        Route::delete('/expense/delete/{id}', [ExpenseController::class, 'delete']);
        
});