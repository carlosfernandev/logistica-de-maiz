<?php

namespace App\Http\Controllers;

use App\Http\Requests\CompradorRequest;
use App\Http\Resources\CompradorResource;
use App\Models\Comprador;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class CompradorController extends Controller
{
    /**
     * List the tenant's compradores.
     */
    public function index(): AnonymousResourceCollection
    {
        $compradores = Comprador::query()
            ->orderBy('nombre')
            ->get();

        return CompradorResource::collection($compradores);
    }

    /**
     * Register a comprador with name, phone and delivery point.
     */
    public function store(CompradorRequest $request): JsonResponse
    {
        $comprador = Comprador::create($request->validated());

        return (new CompradorResource($comprador))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * Show a comprador belonging to the active tenant.
     */
    public function show(int $comprador): CompradorResource
    {
        return new CompradorResource(Comprador::findOrFail($comprador));
    }

    /**
     * Update a comprador belonging to the active tenant.
     */
    public function update(CompradorRequest $request, int $comprador): CompradorResource
    {
        $model = Comprador::findOrFail($comprador);
        $model->update($request->validated());

        return new CompradorResource($model);
    }

    /**
     * Delete a comprador belonging to the active tenant.
     */
    public function destroy(int $comprador): Response
    {
        Comprador::findOrFail($comprador)->delete();

        return response()->noContent();
    }
}
