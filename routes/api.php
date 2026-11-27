<?php

use App\Http\Controllers\Api\AuthApiController;
use App\Http\Controllers\Api\CitaApiController;
use App\Http\Controllers\Api\ServiceApiController;
use Illuminate\Support\Facades\Route;

// Pública: obtiene el token
Route::post('/login', [AuthApiController::class, 'login']);

// Pública: catálogo de servicios
Route::get('/servicios', [ServiceApiController::class, 'index']);

// Requieren token (Bearer) en el header Authorization
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/citas/usuario/{id}', [CitaApiController::class, 'porUsuario']);
    Route::post('/citas', [CitaApiController::class, 'store']);
    Route::put('/citas/{id}', [CitaApiController::class, 'update']);
});