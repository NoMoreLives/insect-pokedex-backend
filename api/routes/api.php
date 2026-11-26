<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DexController;
use App\Http\Controllers\SightingController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:6,1')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
});

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    Route::get('/dex', [DexController::class, 'index']);
    Route::get('/dex/{insect}', [DexController::class, 'show']);

    Route::get('/sightings', [SightingController::class, 'index']);
    Route::post('/sightings', [SightingController::class, 'store']);
    Route::get('/sightings/{sighting}', [SightingController::class, 'show']);
    Route::get('/sightings/{sighting}/photo', [SightingController::class, 'photo'])->name('sightings.photo');
});
