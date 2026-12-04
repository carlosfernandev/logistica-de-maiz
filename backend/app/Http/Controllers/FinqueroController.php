<?php

namespace App\Http\Controllers;

use App\Http\Requests\FinqueroRequest;
use App\Http\Resources\FinqueroResource;
use App\Models\Finquero;
use App\Services\FinqueroService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class FinqueroController extends Controller
{
    /**
     * List the tenant's finqueros with their finca nodes.
     */
    public function index(): AnonymousResourceCollection
    {
        $finqueros = Finquero::query()
            ->with('nodos')
            ->orderBy('nombre')
            ->get();

        return FinqueroResource::collection($finqueros);
    }

    /**
     * Register a finquero, optionally linking one or more finca nodes.
     */
    public function store(FinqueroRequest $request, FinqueroService $service): JsonResponse
    {
        $finquero = $service->create($request->validated());

        return (new FinqueroResource($finquero))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * Show a finquero belonging to the active tenant.
     */
    public function show(int $finquero): FinqueroResource
    {
        return new FinqueroResource(
            Finquero::with('nodos')->findOrFail($finquero),
        );
    }

    /**
     * Update a finquero and synchronize its finca nodes when provided.
     */
    public function update(
        FinqueroRequest $request,
        FinqueroService $service,
        int $finquero,
    ): FinqueroResource {
        $model = Finquero::findOrFail($finquero);

        return new FinqueroResource($service->update($model, $request->validated()));
    }

    /**
     * Delete a finquero belonging to the active tenant.
     */
    public function destroy(int $finquero): Response
    {
        Finquero::findOrFail($finquero)->delete();

        return response()->noContent();
    }
}
