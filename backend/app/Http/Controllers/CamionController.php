<?php

namespace App\Http\Controllers;

use App\Http\Requests\CamionRequest;
use App\Http\Resources\CamionResource;
use App\Models\Camion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class CamionController extends Controller
{
    /**
     * List the tenant's trucks.
     */
    public function index(): AnonymousResourceCollection
    {
        $camiones = Camion::query()
            ->orderBy('placa')
            ->get();

        return CamionResource::collection($camiones);
    }

    /**
     * Register a truck with plate and capacity in quintales.
     */
    public function store(CamionRequest $request): JsonResponse
    {
        $camion = Camion::create($request->validated());

        return (new CamionResource($camion))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * Show a truck belonging to the active tenant.
     */
    public function show(int $camion): CamionResource
    {
        return new CamionResource(Camion::findOrFail($camion));
    }

    /**
     * Update a truck belonging to the active tenant.
     */
    public function update(CamionRequest $request, int $camion): CamionResource
    {
        $model = Camion::findOrFail($camion);
        $model->update($request->validated());

        return new CamionResource($model);
    }

    /**
     * Delete a truck belonging to the active tenant.
     */
    public function destroy(int $camion): Response
    {
        Camion::findOrFail($camion)->delete();

        return response()->noContent();
    }
}
