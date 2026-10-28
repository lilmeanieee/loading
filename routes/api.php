<?php

use App\Http\Controllers\Api\ScadaApiController;
use App\Http\Middleware\ScadaApiAuth;
use Illuminate\Support\Facades\Route;

/*
 | SCADA (WinCC) integration. Served under /api/scada/...
 | Every call needs a token created with: php artisan scada:token create "Name"
 */
Route::prefix('scada')
    ->middleware(['throttle:240,1', ScadaApiAuth::class])
    ->group(function () {
        Route::get('/ping', [ScadaApiController::class, 'ping']);
        Route::get('/tanks', [ScadaApiController::class, 'tanks']);
        Route::post('/readings', [ScadaApiController::class, 'store']);
    });