<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRecepcionRequest;
use App\Http\Requests\UpdateRecepcionPrecioRequest;
use App\Http\Resources\RecepcionResource;
use App\Models\OrdenRecoleccion;
use App\Models\Recepcion;
use App\Services\RecepcionService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class RecepcionController extends Controller
{
    /**
     * Register the physical reception captured by the Recolector.
     */
    public function store(StoreRecepcionRequest $request, RecepcionService $service): JsonResponse
    {
        $orden = OrdenRecoleccion::findOrFail($request->integer('orden_id'));

        $recepcion = $service->registrar($orden, $request->validated(), $request->user());

        return (new RecepcionResource($recepcion))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * Confirm the final price per qq and generate the finquero payable.
     */
    public function precio(
        UpdateRecepcionPrecioRequest $request,
        int $recepcion,
        RecepcionService $service,
    ): JsonResponse {
        $model = Recepcion::findOrFail($recepcion);

        $resultado = $service->confirmarPrecio(
            $model,
            (float) $request->validated()['precio_final'],
            $request->user(),
        );

        $data = (new RecepcionResource($resultado['recepcion']))->resolve();

        return response()->json(array_merge($data, [
            'advertencia_precio' => $resultado['advertencia_precio'],
            'cuenta_por_pagar_id' => $resultado['cuenta']->id,
        ]));
    }
}
