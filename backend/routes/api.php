<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CamionController;
use App\Http\Controllers\CompradorController;
use App\Http\Controllers\FinqueroController;
use App\Http\Controllers\FinanzasController;
use App\Http\Controllers\InventarioController;
use App\Http\Controllers\NodoController;
use App\Http\Controllers\OrdenRecoleccionController;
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
Route::post('/tenants', [TenantController::class, 'store'])->middleware('throttle:tenant-signup');

Route::middleware(['auth:sanctum', 'tenant'])->group(function (): void {
    Route::get('/user', fn (Request $request) => new UserResource($request->user()));
    Route::post('/auth/refresh', [AuthController::class, 'refresh']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/logout-all', [AuthController::class, 'logoutAll']);

    Route::post('/users', [UserController::class, 'store'])
        ->middleware('role:Admin');
    Route::get('/conductores', [UserController::class, 'conductores'])
        ->middleware('role:Jefe,Admin');

    Route::get('/territorios', [TerritorioController::class, 'index']);

    Route::apiResource('nodos', NodoController::class);
    Route::apiResource('finqueros', FinqueroController::class);
    Route::apiResource('compradores', CompradorController::class)
        ->parameters(['compradores' => 'comprador']);

    Route::put('/tenant/precios', [TenantController::class, 'updatePrecios'])
        ->middleware('role:Jefe');

    Route::get('/ordenes', [OrdenRecoleccionController::class, 'index']);
    Route::post('/ordenes', [OrdenRecoleccionController::class, 'store'])
        ->middleware('role:Jefe');
    Route::get('/ordenes/{orden}', [OrdenRecoleccionController::class, 'show']);
    Route::put('/ordenes/{orden}/cancelar', [OrdenRecoleccionController::class, 'cancelar'])
        ->middleware('role:Jefe');

    Route::post('/recepciones', [RecepcionController::class, 'store'])
        ->middleware('role:Recolector,Jefe');
    Route::put('/recepciones/{recepcion}/precio', [RecepcionController::class, 'precio'])
        ->middleware('can:confirm-price');

    Route::apiResource('camiones', CamionController::class)
        ->parameters(['camiones' => 'camion']);
    Route::post('/viajes', [ViajeController::class, 'store']);
    Route::get('/viajes/{viaje}', [ViajeController::class, 'show']);
    Route::put('/viajes/{viaje}/cerrar', [ViajeController::class, 'cerrar']);

    Route::get('/pedidos', [PedidoVentaController::class, 'index']);
    Route::post('/pedidos', [PedidoVentaController::class, 'store'])->middleware('role:Jefe');
    Route::get('/pedidos/{pedido}', [PedidoVentaController::class, 'show']);
    Route::get('/pedidos/{pedido}/comprobante', [PedidoVentaController::class, 'comprobante']);
    Route::put('/pedidos/{pedido}/estado', [PedidoVentaController::class, 'cambiarEstado'])->middleware('role:Jefe');
    Route::patch('/pedidos/{pedido}/factura', [PedidoVentaController::class, 'factura'])->middleware('role:Jefe');

    Route::prefix('finanzas')->middleware('role:Jefe')->group(function (): void {
        Route::get('/saldos', [FinanzasController::class, 'saldos']);
        Route::post('/movimientos', [FinanzasController::class, 'movimiento']);
        Route::post('/movimientos/{movimiento}/reversar', [FinanzasController::class, 'reversar']);
    });

    Route::get('/inventario', [InventarioController::class, 'index']);
    Route::post('/inventario/ajustes', [InventarioController::class, 'ajuste']);
});
