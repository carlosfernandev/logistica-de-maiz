<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CompradorController;
use App\Http\Controllers\FinqueroController;
use App\Http\Controllers\NodoController;
use App\Http\Controllers\TenantController;
use App\Http\Controllers\TerritorioController;
use App\Http\Controllers\UserController;
use App\Http\Resources\UserResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login']);
Route::post('/tenants', [TenantController::class, 'store']);

Route::middleware(['auth:sanctum', 'tenant'])->group(function (): void {
    Route::get('/user', fn (Request $request) => new UserResource($request->user()));
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::post('/users', [UserController::class, 'store'])
        ->middleware('role:Jefe,Admin');

    Route::get('/territorios', [TerritorioController::class, 'index']);

    Route::apiResource('nodos', NodoController::class);
    Route::apiResource('finqueros', FinqueroController::class);
    Route::apiResource('compradores', CompradorController::class)
        ->parameters(['compradores' => 'comprador']);
});
