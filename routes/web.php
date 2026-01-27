<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ImageController;

Route::get('/media/private/{hash_id}', [\App\Http\Controllers\v2\Media\MediaController::class, 'getPrivateFile'])
    ->name('media.private');

Route::get('/image/{folderName}/{fileName}', [ImageController::class, 'serveImage'])->name('image');

