<?php

namespace App\Http\Controllers;

use App\Http\Requests\CerrarViajeRequest;
use App\Http\Requests\StoreViajeRequest;
use App\Http\Resources\ViajeResource;
use App\Models\Viaje;
use App\Services\ViajeService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class ViajeController extends Controller
{
    /**
     * Create a trip consolidating one or more receptions.
     */
    public function store(StoreViajeRequest $request, ViajeService $service): JsonResponse
    {
        $viaje = $service->crear($request->validated(), $request->user());

        return (new ViajeResource($viaje))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * Show the trip with its accumulated load and capacity warning.
     */
    public function show(int $viaje): ViajeResource
    {
        return new ViajeResource(
            Viaje::with(['camion', 'conductor', 'recepciones.nodo.territorio'])
                ->findOrFail($viaje),
        );
    }

    /**
     * Close the trip with the delivered weight and compute the merma.
     */
    public function cerrar(
        CerrarViajeRequest $request,
        int $viaje,
        ViajeService $service,
    ): ViajeResource {
        $model = Viaje::findOrFail($viaje);

        return new ViajeResource(
            $service->cerrar($model, (float) $request->validated()['peso_entregado']),
        );
    }
}
