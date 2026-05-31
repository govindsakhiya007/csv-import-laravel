<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Api\ProductImportController;
use App\Http\Controllers\Api\ImageUploadController;

// Import CSV Routes
Route::prefix('imports-csv')
    ->group(function () {
        Route::post(
            '/',
            [ProductImportController::class, 'store']
        );
        Route::get(
            '/{uuid}',
            [ProductImportController::class, 'show']
        );
    });

// Image Upload Routes
Route::prefix('uploads')
    ->group(function () {

        /*
        |--------------------------------------------------------------------------
        | Init Upload
        |--------------------------------------------------------------------------
        */

        Route::post(
            '/init',
            [ImageUploadController::class, 'init']
        );

        /*
        |--------------------------------------------------------------------------
        | Upload Chunk
        |--------------------------------------------------------------------------
        */

        Route::post(
            '/chunk',
            [ImageUploadController::class, 'uploadChunk']
        );

        /*
        |--------------------------------------------------------------------------
        | Resume Upload
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/{uuid}/resume',
            [ImageUploadController::class, 'resume']
        );

        /*
        |--------------------------------------------------------------------------
        | Complete Upload
        |--------------------------------------------------------------------------
        */

        Route::post(
            '/complete',
            [ImageUploadController::class, 'complete']
        );
    });

// Route::get('/user', function (Request $request) {
//     return $request->user();
// })->middleware('auth:sanctum');
