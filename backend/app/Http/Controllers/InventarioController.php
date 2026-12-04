<?php

namespace App\Http\Controllers;

use App\Http\Requests\AjusteInventarioRequest;
use App\Http\Resources\MovimientoInventarioResource;
use App\Services\InventarioService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class InventarioController extends Controller
{
    /**
     * Report the derived stock per node and the total in transit.
     */
    public function index(InventarioService $service): JsonResponse
    {
        $nodos = $service->stockPorNodo();

        $stockTotal = round(array_sum(array_map(
            fn (array $nodo): float => (float) $nodo['stock_qq'],
            $nodos,
        )), 2);

        return response()->json([
            'nodos' => $nodos,
            'stock_total' => number_format($stockTotal, 2, '.', ''),
            'total_en_transito' => number_format($service->totalEnTransito(), 2, '.', ''),
        ]);
    }

    /**
     * Register a signed stock adjustment with a mandatory reason.
     */
    public function ajuste(AjusteInventarioRequest $request, InventarioService $service): JsonResponse
    {
        $data = $request->validated();

        $movimiento = $service->registrarAjuste(
            (int) $data['nodo_id'],
            (float) $data['qq'],
            $request->user(),
            $data['motivo'],
        );

        return (new MovimientoInventarioResource($movimiento))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }
}
