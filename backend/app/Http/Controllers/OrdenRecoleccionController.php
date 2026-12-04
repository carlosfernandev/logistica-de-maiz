<?php

namespace App\Http\Controllers;

use App\Http\Requests\CancelarOrdenRequest;
use App\Http\Requests\StoreOrdenRequest;
use App\Http\Resources\OrdenRecoleccionResource;
use App\Models\OrdenRecoleccion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class OrdenRecoleccionController extends Controller
{
    /**
     * List the tenant's collection orders, optionally grouped by canton.
     */
    public function index(Request $request): JsonResponse
    {
        $ordenes = OrdenRecoleccion::query()
            ->with(['nodo.territorio', 'nodo.finquero', 'recepcion'])
            ->when($request->filled('estado'), fn ($query) => $query
                ->where('estado', $request->input('estado')))
            ->orderBy('fecha_prevista')
            ->orderBy('id')
            ->get();

        if ($request->input('agrupar') === 'canton') {
            $grupos = $ordenes
                ->groupBy(fn (OrdenRecoleccion $orden): string => $orden->nodo?->territorio?->canton ?? 'Sin cantón')
                ->map(fn ($items, $canton): array => [
                    'canton' => $canton,
                    'ordenes' => OrdenRecoleccionResource::collection($items)->resolve(),
                ])
                ->values();

            return response()->json(['grupos' => $grupos]);
        }

        return response()->json(OrdenRecoleccionResource::collection($ordenes)->resolve());
    }

    /**
     * Create a collection order for a finca owned by a finquero.
     */
    public function store(StoreOrdenRequest $request): JsonResponse
    {
        $orden = OrdenRecoleccion::create([
            ...$request->validated(),
            'estado' => 'pendiente',
        ]);

        return (new OrdenRecoleccionResource(
            $orden->load(['nodo.territorio', 'nodo.finquero', 'recepcion']),
        ))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * Show a collection order belonging to the active tenant.
     */
    public function show(int $orden): OrdenRecoleccionResource
    {
        return new OrdenRecoleccionResource(
            OrdenRecoleccion::with(['nodo.territorio', 'nodo.finquero', 'recepcion'])
                ->findOrFail($orden),
        );
    }

    /**
     * Cancel a pending order that has no reception yet.
     */
    public function cancelar(CancelarOrdenRequest $request, int $orden): OrdenRecoleccionResource
    {
        $model = OrdenRecoleccion::with(['nodo.territorio', 'nodo.finquero', 'recepcion'])
            ->findOrFail($orden);

        if ($model->recepcion !== null) {
            throw ValidationException::withMessages([
                'orden' => 'No se puede cancelar una orden con una recepción registrada.',
            ]);
        }

        if ($model->estado !== 'pendiente') {
            throw ValidationException::withMessages([
                'orden' => 'Solo se pueden cancelar órdenes pendientes.',
            ]);
        }

        $model->update([
            'estado' => 'cancelada',
            'motivo_cancelacion' => $request->validated()['motivo'],
        ]);

        return new OrdenRecoleccionResource($model->refresh()->load([
            'nodo.territorio',
            'nodo.finquero',
            'recepcion',
        ]));
    }
}
