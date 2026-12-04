<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePedidoVentaRequest;
use App\Http\Requests\UpdatePedidoEstadoRequest;
use App\Http\Requests\UpdatePedidoFacturaRequest;
use App\Http\Resources\PedidoVentaResource;
use App\Models\PedidoVenta;
use App\Services\PedidoVentaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PedidoVentaController extends Controller
{
    public function index(): \Illuminate\Http\Resources\Json\AnonymousResourceCollection
    {
        return PedidoVentaResource::collection(PedidoVenta::with(['comprador', 'nodoOrigen', 'items'])->latest()->get());
    }

    public function store(StorePedidoVentaRequest $request, PedidoVentaService $service): JsonResponse
    {
        $result = $service->crear($request->validated(), $request->user());
        $body = (new PedidoVentaResource($result['pedido']))->resolve($request);
        $body['stock_disponible'] = $result['stock_disponible'];
        $body['advertencia_stock'] = $result['advertencia_stock'];

        return response()->json($body, Response::HTTP_CREATED);
    }

    public function show(int $pedido): PedidoVentaResource
    {
        return new PedidoVentaResource(PedidoVenta::with(['comprador', 'nodoOrigen', 'items'])->findOrFail($pedido));
    }

    public function comprobante(int $pedido): JsonResponse|StreamedResponse
    {
        $model = PedidoVenta::findOrFail($pedido);
        if ($model->comprobante_path === null || ! Storage::disk('comprobantes')->exists($model->comprobante_path)) {
            return response()->json(['message' => 'El comprobante aún no está disponible.'], Response::HTTP_NOT_FOUND);
        }

        return Storage::disk('comprobantes')->download($model->comprobante_path, basename($model->comprobante_path), [
            'Content-Type' => 'application/pdf',
        ]);
    }

    public function cambiarEstado(UpdatePedidoEstadoRequest $request, int $pedido, PedidoVentaService $service): PedidoVentaResource
    {
        $model = PedidoVenta::findOrFail($pedido);
        $data = $request->validated();

        return new PedidoVentaResource($service->cambiarEstado(
            $model,
            $data['estado'],
            isset($data['cantidad_recibida']) ? (float) $data['cantidad_recibida'] : null,
            $request->user(),
        ));
    }

    public function factura(UpdatePedidoFacturaRequest $request, int $pedido, PedidoVentaService $service): PedidoVentaResource
    {
        return new PedidoVentaResource($service->registrarFactura(
            PedidoVenta::findOrFail($pedido),
            $request->validated()['numero_factura'],
        ));
    }
}
