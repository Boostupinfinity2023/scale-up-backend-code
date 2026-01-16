<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Expense\ExpenseController;
use App\Http\Middleware\JwtMiddleware;

Route::prefix('v1')
    ->middleware(JwtMiddleware::class)
    ->group(function () {
        
        Route::post('/expense', [ExpenseController::class, 'index']);
        Route::post('/expense/add', [ExpenseController::class, 'create']);
        Route::put('/expense/update/{id}', [ExpenseController::class, 'update']);
        Route::delete('/expense/delete/{id}', [ExpenseController::class, 'delete']);
        
});