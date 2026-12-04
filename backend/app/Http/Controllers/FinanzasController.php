<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReversarMovimientoFinancieroRequest;
use App\Http\Requests\StoreMovimientoFinancieroRequest;
use App\Http\Resources\MovimientoFinancieroResource;
use App\Services\FinanzasService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class FinanzasController extends Controller
{
    public function movimiento(StoreMovimientoFinancieroRequest $request, FinanzasService $service): JsonResponse
    {
        $movimiento = $service->registrarMovimiento($request->validated(), $request->user());

        return (new MovimientoFinancieroResource($movimiento))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function reversar(
        ReversarMovimientoFinancieroRequest $request,
        int $movimiento,
        FinanzasService $service,
    ): JsonResponse {
        $reversa = $service->reversar($movimiento, $request->validated()['motivo'], $request->user());

        return (new MovimientoFinancieroResource($reversa))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function saldos(FinanzasService $service): JsonResponse
    {
        return response()->json($service->saldos());
    }
}
