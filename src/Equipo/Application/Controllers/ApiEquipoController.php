<?php

namespace Src\Equipo\Application\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Src\Equipo\Infrastructure\Models\EquipoEloquentModel;
use Src\Equipo\Infrastructure\Requests\StoreEquipoRequest;
use Src\Equipo\Infrastructure\Resources\EquipoResource;

class ApiEquipoController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $search = trim((string) $request->input('search'));
        $clienteId = $request->integer('cliente_id');

        $equipos = EquipoEloquentModel::query()
            ->with('cliente')
            ->when($clienteId > 0, fn ($query) => $query->where('cliente_id', $clienteId))
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->whereLike('marca', "%{$search}%")
                        ->orWhereLike('modelo', "%{$search}%")
                        ->orWhereLike('numero_serie', "%{$search}%");
                });
            })
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        return EquipoResource::collection($equipos);
    }

    public function show(EquipoEloquentModel $equipo): EquipoResource
    {
        $equipo->load(['cliente', 'ordenesServicio']);

        return new EquipoResource($equipo);
    }

    public function store(StoreEquipoRequest $request): JsonResponse
    {
        $equipo = EquipoEloquentModel::create($request->validated() + ['activo' => true]);
        $equipo->load('cliente');

        return response()->json([
            'message' => 'Equipo registrado correctamente.',
            'data' => new EquipoResource($equipo),
        ], 201);
    }
}
