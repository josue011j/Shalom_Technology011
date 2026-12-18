<?php

namespace Src\Cliente\Application\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Src\Cliente\Infrastructure\Models\ClienteEloquentModel;
use Src\Cliente\Infrastructure\Requests\StoreClienteRequest;
use Src\Cliente\Infrastructure\Resources\ClienteResource;

class ApiClienteController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $search = trim((string) $request->input('search'));

        $clientes = ClienteEloquentModel::query()
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->whereLike('nombres', "%{$search}%")
                        ->orWhereLike('apellidos', "%{$search}%")
                        ->orWhereLike('numero_documento', "%{$search}%")
                        ->orWhereLike('telefono', "%{$search}%");
                });
            })
            ->withCount(['equipos', 'ordenesServicio'])
            ->orderBy('apellidos')
            ->orderBy('nombres')
            ->paginate(20)
            ->withQueryString();

        return ClienteResource::collection($clientes);
    }

    public function show(ClienteEloquentModel $cliente): ClienteResource
    {
        $cliente->load([
            'equipos' => fn ($query) => $query->latest('id'),
            'ordenesServicio' => fn ($query) => $query->latest('id')->limit(15),
            'ventas' => fn ($query) => $query->latest('id')->limit(15),
        ]);

        return new ClienteResource($cliente);
    }

    public function store(StoreClienteRequest $request): JsonResponse
    {
        $cliente = ClienteEloquentModel::create($request->validated() + ['activo' => true]);

        return response()->json([
            'message' => 'Cliente registrado correctamente.',
            'data' => new ClienteResource($cliente),
        ], 201);
    }
}
