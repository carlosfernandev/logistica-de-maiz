<?php

namespace App\Http\Controllers;

use App\Http\Requests\NodoRequest;
use App\Http\Resources\NodoResource;
use App\Models\Nodo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class NodoController extends Controller
{
    /**
     * List the tenant's nodes, optionally filtered by territory or type.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $nodos = Nodo::query()
            ->with(['territorio', 'finquero'])
            ->when($request->filled('tipo'), fn ($query) => $query
                ->where('tipo', $request->input('tipo')))
            ->when($request->filled('territorio_id'), fn ($query) => $query
                ->where('territorio_id', $request->integer('territorio_id')))
            ->when($request->filled('finquero_id'), fn ($query) => $query
                ->where('finquero_id', $request->integer('finquero_id')))
            ->when($request->filled('provincia'), fn ($query) => $query
                ->whereHas('territorio', fn ($territorio) => $territorio
                    ->where('provincia', $request->input('provincia'))))
            ->when($request->filled('canton'), fn ($query) => $query
                ->whereHas('territorio', fn ($territorio) => $territorio
                    ->where('canton', $request->input('canton'))))
            ->when($request->filled('parroquia'), fn ($query) => $query
                ->whereHas('territorio', fn ($territorio) => $territorio
                    ->where('parroquia', $request->input('parroquia'))))
            ->orderBy('nombre')
            ->get();

        return NodoResource::collection($nodos);
    }

    /**
     * Register a node (finca, acopio, bodega or punto de venta).
     */
    public function store(NodoRequest $request): JsonResponse
    {
        $nodo = Nodo::create($request->validated());

        return (new NodoResource($nodo->load(['territorio', 'finquero'])))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * Show a node belonging to the active tenant.
     */
    public function show(int $nodo): NodoResource
    {
        return new NodoResource(
            Nodo::with(['territorio', 'finquero'])->findOrFail($nodo),
        );
    }

    /**
     * Update a node belonging to the active tenant.
     */
    public function update(NodoRequest $request, int $nodo): NodoResource
    {
        $model = Nodo::findOrFail($nodo);
        $model->update($request->validated());

        return new NodoResource($model->load(['territorio', 'finquero']));
    }

    /**
     * Delete a node belonging to the active tenant.
     */
    public function destroy(int $nodo): Response
    {
        Nodo::findOrFail($nodo)->delete();

        return response()->noContent();
    }
}
