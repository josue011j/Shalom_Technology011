<?php

namespace Src\Equipo\Application\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;
use Src\Cliente\Infrastructure\Models\ClienteEloquentModel;
use Src\Equipo\Domain\Enums\TipoEquipo;
use Src\Equipo\Infrastructure\Models\EquipoEloquentModel;
use Src\Equipo\Infrastructure\Requests\StoreEquipoRequest;
use Src\Equipo\Infrastructure\Requests\UpdateEquipoRequest;
use Src\OrdenServicio\Domain\Enums\EstadoOrden;

class EquipoController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->input('search'));
        $tipo = (string) $request->input('tipo');

        $equipos = EquipoEloquentModel::query()
            ->with(['cliente', 'ordenesServicio' => fn ($query) => $query->latest('fecha_ingreso')->limit(1)])
            ->withCount('ordenesServicio')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->whereLike('marca', "%{$search}%")
                        ->orWhereLike('modelo', "%{$search}%")
                        ->orWhereLike('numero_serie', "%{$search}%")
                        ->orWhereHas('cliente', function ($query) use ($search): void {
                            $query->whereLike('nombres', "%{$search}%")
                                ->orWhereLike('apellidos', "%{$search}%")
                                ->orWhereLike('numero_documento', "%{$search}%");
                        });
                });
            })
            ->when($tipo !== '', fn ($query) => $query->where('tipo', $tipo))
            ->latest('id')
            ->paginate(12)
            ->withQueryString();

        return Inertia::render('Equipos/Index', [
            'equipos' => $equipos,
            'filters' => [
                'search' => $search,
                'tipo' => $tipo,
            ],
            'tipos' => TipoEquipo::options(),
            'stats' => [
                'total' => EquipoEloquentModel::count(),
                'celulares' => EquipoEloquentModel::where('tipo', TipoEquipo::Celular->value)->count(),
                'computadoras' => EquipoEloquentModel::where('tipo', TipoEquipo::Computadora->value)->count(),
                'enTaller' => EquipoEloquentModel::whereHas('ordenesServicio', fn ($query) => $query->whereNotIn('estado', [
                    EstadoOrden::Entregado->value,
                    EstadoOrden::Cancelado->value,
                ]))->count(),
            ],
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('Equipos/Create', [
            'clientes' => $this->clientesOptions(),
            'tipos' => TipoEquipo::options(),
            'clienteSeleccionado' => $request->integer('cliente') ?: null,
        ]);
    }

    public function store(StoreEquipoRequest $request): RedirectResponse
    {
        $equipo = EquipoEloquentModel::create($request->validated());

        return redirect()
            ->route('clientes.show', $equipo->cliente_id)
            ->with('success', 'Equipo registrado correctamente.');
    }

    public function edit(EquipoEloquentModel $equipo): Response
    {
        return Inertia::render('Equipos/Edit', [
            'equipo' => $equipo,
            'clientes' => $this->clientesOptions(),
            'tipos' => TipoEquipo::options(),
        ]);
    }

    public function update(UpdateEquipoRequest $request, EquipoEloquentModel $equipo): RedirectResponse
    {
        $equipo->update($request->validated());

        return redirect()
            ->route('clientes.show', $equipo->cliente_id)
            ->with('success', 'Equipo actualizado correctamente.');
    }

    public function destroy(EquipoEloquentModel $equipo): RedirectResponse
    {
        $clienteId = $equipo->cliente_id;

        if ($equipo->ordenesServicio()->exists()) {
            $equipo->update(['activo' => false]);

            return redirect()
                ->route('clientes.show', $clienteId)
                ->with('success', 'El equipo tiene órdenes registradas, por lo que fue desactivado.');
        }

        $equipo->delete();

        return redirect()
            ->route('clientes.show', $clienteId)
            ->with('success', 'Equipo eliminado.');
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function clientesOptions()
    {
        return ClienteEloquentModel::query()
            ->where('activo', true)
            ->orderBy('apellidos')
            ->orderBy('nombres')
            ->get(['id', 'nombres', 'apellidos', 'numero_documento', 'telefono'])
            ->map(fn (ClienteEloquentModel $cliente): array => [
                'id' => $cliente->id,
                'nombre_completo' => $cliente->nombre_completo,
                'numero_documento' => $cliente->numero_documento,
                'telefono' => $cliente->telefono,
            ]);
    }
}
