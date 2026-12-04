<?php

namespace App\Http\Controllers;

use App\Http\Resources\TerritorioResource;
use App\Models\Territorio;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TerritorioController extends Controller
{
    /**
     * List the shared, read-only territorios catalog.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $territorios = Territorio::query()
            ->when($request->filled('provincia'), fn ($query) => $query
                ->where('provincia', $request->input('provincia')))
            ->when($request->filled('canton'), fn ($query) => $query
                ->where('canton', $request->input('canton')))
            ->when($request->filled('parroquia'), fn ($query) => $query
                ->where('parroquia', $request->input('parroquia')))
            ->orderBy('provincia')
            ->orderBy('canton')
            ->orderBy('parroquia')
            ->get();

        return TerritorioResource::collection($territorios);
    }
}
