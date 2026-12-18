<?php

namespace Src\Cliente\Application\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Src\Cliente\Infrastructure\Models\ClienteEloquentModel;
use Src\Cliente\Infrastructure\Requests\StoreClienteRequest;
use Src\Cliente\Infrastructure\Requests\UpdateClienteRequest;

class ClienteController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->input('search'));
        $estado = (string) $request->input('estado');

        $clientes = ClienteEloquentModel::query()
            ->withCount(['equipos', 'ordenesServicio', 'ventas'])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->whereLike('nombres', "%{$search}%")
                        ->orWhereLike('apellidos', "%{$search}%")
                        ->orWhereLike('numero_documento', "%{$search}%")
                        ->orWhereLike('telefono', "%{$search}%");
                });
            })
            ->when($estado === 'activo', fn ($query) => $query->where('activo', true))
            ->when($estado === 'inactivo', fn ($query) => $query->where('activo', false))
            ->orderBy('apellidos')
            ->orderBy('nombres')
            ->paginate(12)
            ->withQueryString();

        return Inertia::render('Clientes/Index', [
            'clientes' => $clientes,
            'filters' => [
                'search' => $search,
                'estado' => $estado,
            ],
            'stats' => [
                'total' => ClienteEloquentModel::count(),
                'activos' => ClienteEloquentModel::where('activo', true)->count(),
                'conEquipos' => ClienteEloquentModel::whereHas('equipos')->count(),
                'nuevosMes' => ClienteEloquentModel::where('created_at', '>=', now()->startOfMonth())->count(),
            ],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Clientes/Create');
    }

    public function store(StoreClienteRequest $request): RedirectResponse
    {
        $cliente = ClienteEloquentModel::create($request->validated());

        return redirect()
            ->route('clientes.show', $cliente)
            ->with('success', 'Cliente registrado correctamente.');
    }

    public function show(Request $request, ClienteEloquentModel $cliente): Response
    {
        $user = $request->user();

        $cliente->load([
            'equipos' => fn ($query) => $query->withCount('ordenesServicio')->latest('id'),
        ]);

        if ($user->canDo('viewOrders')) {
            $cliente->load([
                'ordenesServicio' => fn ($query) => $query->with(['equipo', 'tecnico'])->latest('fecha_ingreso')->latest('id')->limit(15),
            ]);
        }

        if ($user->canDo('viewSales')) {
            $cliente->load([
                'ventas' => fn ($query) => $query->latest('fecha')->latest('id')->limit(15),
            ]);
        }

        return Inertia::render('Clientes/Show', [
            'cliente' => $cliente,
            'puedeVerOrdenes' => $user->canDo('viewOrders'),
            'puedeVerVentas' => $user->canDo('viewSales'),
            'puedeGestionarEquipos' => $user->canDo('manageEquipment'),
            'puedeEditar' => $user->canDo('editClients'),
        ]);
    }

    public function edit(ClienteEloquentModel $cliente): Response
    {
        return Inertia::render('Clientes/Edit', [
            'cliente' => $cliente,
        ]);
    }

    public function update(UpdateClienteRequest $request, ClienteEloquentModel $cliente): RedirectResponse
    {
        $cliente->update($request->validated());

        return redirect()
            ->route('clientes.show', $cliente)
            ->with('success', 'Datos del cliente actualizados.');
    }

    public function destroy(ClienteEloquentModel $cliente): RedirectResponse
    {
        if ($cliente->ordenesServicio()->exists() || $cliente->ventas()->exists()) {
            $cliente->update(['activo' => false]);

            return redirect()
                ->route('clientes.index')
                ->with('success', 'El cliente tiene historial registrado, por lo que fue desactivado en lugar de eliminado.');
        }

        $cliente->delete();

        return redirect()
            ->route('clientes.index')
            ->with('success', 'Cliente eliminado del registro.');
    }
}
