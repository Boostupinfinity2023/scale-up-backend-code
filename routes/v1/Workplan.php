<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Workplan\WorkplanController;
use App\Http\Middleware\JwtMiddleware;

Route::prefix('v1')
    ->middleware(JwtMiddleware::class)
    ->group(function () {

        Route::match(['GET', 'POST'], '/workplan', [WorkplanController::class, 'index']);
        Route::post('/workplan/summary', [WorkplanController::class, 'groupedSummary']);
        Route::post('/workplan/agent/{userId}', [WorkplanController::class, 'agentPlans']);
        Route::post('/workplan/create', [WorkplanController::class, 'create']);
        Route::put('/workplan/update/{id}', [WorkplanController::class, 'update']);
        Route::delete('/workplan/delete/{id}', [WorkplanController::class, 'delete']);
    });
