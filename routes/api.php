<?php

use App\Http\Controllers\Api\AuthApiController;
use App\Http\Controllers\Api\ServicioApiController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthApiController::class, 'login']);

Route::get('/servicios', [ServicioApiController::class, 'index']);
Route::get('/servicios/{id}', [ServicioApiController::class, 'show']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthApiController::class, 'logout']);

    Route::post('/servicios', [ServicioApiController::class, 'store']);
    Route::put('/servicios/{id}', [ServicioApiController::class, 'update']);
    Route::delete('/servicios/{id}', [ServicioApiController::class, 'destroy']);
});