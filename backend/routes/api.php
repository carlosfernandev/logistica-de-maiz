<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CamionController;
use App\Http\Controllers\CompradorController;
use App\Http\Controllers\FinqueroController;
use App\Http\Controllers\FinanzasController;
use App\Http\Controllers\InventarioController;
use App\Http\Controllers\NodoController;
use App\Http\Controllers\OrdenRecoleccionController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\PedidoVentaController;
use App\Http\Controllers\RecepcionController;
use App\Http\Controllers\TenantController;
use App\Http\Controllers\TerritorioController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ViajeController;
use App\Http\Resources\UserResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
Route::post('/auth/forgot-password', [PasswordController::class, 'forgot'])->middleware('throttle:login');
Route::post('/auth/reset-password', [PasswordController::class, 'reset'])->middleware('throttle:login');
Route::post('/tenants', [TenantController::class, 'store'])->middleware('throttle:tenant-signup');
Route::get('/tenants/verify-email/{user}/{hash}', [TenantController::class, 'verifyEmail'])
    ->middleware(['signed', 'throttle:tenant-signup'])
    ->name('tenants.verify-email');

Route::middleware(['auth:sanctum', 'tenant'])->group(function (): void {
    Route::get('/user', fn (Request $request) => new UserResource($request->user()));
    Route::post('/auth/refresh', [AuthController::class, 'refresh']);
    Route::put('/auth/password', [PasswordController::class, 'change']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/logout-all', [AuthController::class, 'logoutAll']);

    Route::middleware('role:Admin')->group(function (): void {
        Route::get('/users', [UserController::class, 'index']);
        Route::post('/users', [UserController::class, 'store']);
        Route::patch('/users/{user}', [UserController::class, 'update']);
        Route::post('/users/{user}/revoke-sessions', [UserController::class, 'revokeSessions']);
    });
    Route::get('/conductores', [UserController::class, 'conductores'])
        ->middleware('role:Jefe,Admin');

    Route::get('/territorios', [TerritorioController::class, 'index']);

    Route::middleware('role:Jefe,Admin,Recolector')->group(function (): void {
        Route::apiResource('nodos', NodoController::class)->only(['index', 'show']);
        Route::apiResource('finqueros', FinqueroController::class)->only(['index', 'show']);
        Route::apiResource('compradores', CompradorController::class)
            ->parameters(['compradores' => 'comprador'])
            ->only(['index', 'show']);
    });

    Route::middleware('role:Jefe,Admin')->group(function (): void {
        Route::apiResource('nodos', NodoController::class)->only(['store', 'update', 'destroy']);
        Route::apiResource('finqueros', FinqueroController::class)->only(['store', 'update', 'destroy']);
        Route::apiResource('compradores', CompradorController::class)
            ->parameters(['compradores' => 'comprador'])
            ->only(['store', 'update', 'destroy']);
        Route::apiResource('camiones', CamionController::class)
            ->parameters(['camiones' => 'camion'])
            ->only(['store', 'update', 'destroy']);
    });

    Route::apiResource('camiones', CamionController::class)
        ->parameters(['camiones' => 'camion'])
        ->only(['index', 'show'])
        ->middleware('role:Jefe,Admin,Recolector,Conductor');

    Route::put('/tenant/precios', [TenantController::class, 'updatePrecios'])
        ->middleware('role:Jefe');

    Route::middleware('role:Jefe,Recolector')->group(function (): void {
        Route::get('/ordenes', [OrdenRecoleccionController::class, 'index']);
        Route::get('/ordenes/{orden}', [OrdenRecoleccionController::class, 'show']);
    });
    Route::post('/ordenes', [OrdenRecoleccionController::class, 'store'])
        ->middleware('role:Jefe');
    Route::put('/ordenes/{orden}/cancelar', [OrdenRecoleccionController::class, 'cancelar'])
        ->middleware('role:Jefe');

    Route::post('/recepciones', [RecepcionController::class, 'store'])
        ->middleware('role:Recolector,Jefe');
    Route::put('/recepciones/{recepcion}/precio', [RecepcionController::class, 'precio'])
        ->middleware('can:confirm-price');

    Route::post('/viajes', [ViajeController::class, 'store'])
        ->middleware('role:Jefe');
    Route::get('/viajes/{viaje}', [ViajeController::class, 'show'])
        ->middleware('role:Jefe,Admin,Conductor');
    Route::put('/viajes/{viaje}/cerrar', [ViajeController::class, 'cerrar'])
        ->middleware('role:Jefe,Conductor');

    Route::middleware('role:Jefe,Admin')->group(function (): void {
        Route::get('/pedidos', [PedidoVentaController::class, 'index']);
        Route::get('/pedidos/{pedido}', [PedidoVentaController::class, 'show']);
        Route::get('/pedidos/{pedido}/comprobante', [PedidoVentaController::class, 'comprobante']);
    });
    Route::post('/pedidos', [PedidoVentaController::class, 'store'])->middleware('role:Jefe');
    Route::put('/pedidos/{pedido}/estado', [PedidoVentaController::class, 'cambiarEstado'])->middleware('role:Jefe');
    Route::patch('/pedidos/{pedido}/factura', [PedidoVentaController::class, 'factura'])->middleware('role:Jefe');

    Route::prefix('finanzas')->middleware('role:Jefe')->group(function (): void {
        Route::get('/saldos', [FinanzasController::class, 'saldos']);
        Route::post('/movimientos', [FinanzasController::class, 'movimiento']);
        Route::post('/movimientos/{movimiento}/reversar', [FinanzasController::class, 'reversar']);
    });

    Route::get('/inventario', [InventarioController::class, 'index'])
        ->middleware('role:Jefe,Admin,Recolector');
    Route::post('/inventario/ajustes', [InventarioController::class, 'ajuste'])
        ->middleware('role:Jefe');
});
