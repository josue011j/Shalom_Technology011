<?php

namespace Src\OrdenServicio\Application\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Src\Auth\Domain\Enums\Role;
use Src\Auth\Infrastructure\Models\UserEloquentModel;
use Src\Cliente\Infrastructure\Models\ClienteEloquentModel;
use Src\Equipo\Infrastructure\Models\EquipoEloquentModel;
use Src\OrdenServicio\Application\Services\OrdenServicioService;
use Src\OrdenServicio\Domain\Enums\EstadoOrden;
use Src\OrdenServicio\Infrastructure\Models\OrdenServicioEloquentModel;
use Src\OrdenServicio\Infrastructure\Requests\StoreOrdenServicioRequest;
use Src\OrdenServicio\Infrastructure\Requests\UpdateOrdenServicioRequest;

class OrdenServicioController extends Controller
{
    public function __construct(private readonly OrdenServicioService $ordenes) {}

    public function index(Request $request): Response
    {
        $search = trim((string) $request->input('search'));
        $estado = (string) $request->input('estado');
        $tecnicoId = (string) $request->input('tecnico');
        $desde = (string) ($request->input('desde') ?: now()->startOfMonth()->toDateString());
        $hasta = (string) ($request->input('hasta') ?: now()->toDateString());

        $base = $this->filteredQuery($search, $estado, $tecnicoId, $desde, $hasta);

        $ordenes = (clone $base)
            ->with(['cliente', 'equipo', 'tecnico'])
            ->latest('fecha_ingreso')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        $stats = [
            'total' => (clone $base)->count(),
            'abiertas' => (clone $base)->whereNotIn('estado', [EstadoOrden::Entregado->value, EstadoOrden::Cancelado->value])->count(),
            'enDiagnostico' => (clone $base)->where('estado', EstadoOrden::EnDiagnostico->value)->count(),
            'listas' => (clone $base)->where('estado', EstadoOrden::Reparado->value)->count(),
            'entregadasMes' => OrdenServicioEloquentModel::query()
                ->where('estado', EstadoOrden::Entregado->value)
                ->where('fecha_ingreso', '>=', now()->startOfMonth())
                ->count(),
        ];

        return Inertia::render('Ordenes/Index', [
            'ordenes' => $ordenes,
            'filters' => [
                'search' => $search,
                'estado' => $estado,
                'tecnico' => $tecnicoId,
                'desde' => $desde,
                'hasta' => $hasta,
            ],
            'estados' => EstadoOrden::options(),
            'tecnicos' => $this->tecnicosOptions(),
            'stats' => $stats,
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('Ordenes/Create', [
            'clientes' => $this->clientesOptions(),
            'equipos' => $this->equiposOptions(),
            'tecnicos' => $this->tecnicosOptions(),
            'estados' => EstadoOrden::options(),
            'fechaHoy' => now()->toDateString(),
            'clienteSeleccionado' => $request->integer('cliente') ?: null,
            'equipoSeleccionado' => $request->integer('equipo') ?: null,
        ]);
    }

    public function store(StoreOrdenServicioRequest $request): RedirectResponse
    {
        $orden = $this->ordenes->registrar($request->validated(), $request->user());

        return redirect()
            ->route('ordenes.show', $orden)
            ->with('success', "Orden {$orden->codigo} registrada correctamente.");
    }

    public function show(Request $request, OrdenServicioEloquentModel $orden): Response
    {
        $orden->load(['cliente', 'equipo', 'tecnico', 'ventas']);

        $user = $request->user();

        return Inertia::render('Ordenes/Show', [
            'orden' => $orden,
            'estados' => EstadoOrden::options(),
            'puedeGestionar' => $user->canDo('manageOrders'),
            'puedeCobrar' => $user->canDo('manageSales') && $orden->ventas->isEmpty() && $orden->estado !== EstadoOrden::Cancelado->value,
            'puedeEliminar' => $user->canDo('manageUsers'),
        ]);
    }

    public function edit(OrdenServicioEloquentModel $orden): Response
    {
        return Inertia::render('Ordenes/Edit', [
            'orden' => $orden,
            'clientes' => $this->clientesOptions(),
            'equipos' => $this->equiposOptions(),
            'tecnicos' => $this->tecnicosOptions(),
            'estados' => EstadoOrden::options(),
            'fechaHoy' => now()->toDateString(),
        ]);
    }

    public function update(UpdateOrdenServicioRequest $request, OrdenServicioEloquentModel $orden): RedirectResponse
    {
        $this->ordenes->actualizar($orden, $request->validated());

        return redirect()
            ->route('ordenes.show', $orden)
            ->with('success', 'Orden actualizada correctamente.');
    }

    public function updateEstado(Request $request, OrdenServicioEloquentModel $orden): RedirectResponse
    {
        $data = $request->validate([
            'estado' => ['required', Rule::enum(EstadoOrden::class)],
        ]);

        $estado = EstadoOrden::from($data['estado']);

        $this->ordenes->cambiarEstado($orden, $estado);

        return redirect()
            ->route('ordenes.show', $orden)
            ->with('success', "La orden pasó al estado \"{$estado->label()}\".");
    }

    public function destroy(OrdenServicioEloquentModel $orden): RedirectResponse
    {
        if ($orden->ventas()->exists()) {
            return back()->with('error', 'La orden tiene una venta asociada y no puede eliminarse.');
        }

        $codigo = $orden->codigo;
        $orden->delete();

        return redirect()
            ->route('ordenes.index')
            ->with('success', "La orden {$codigo} fue eliminada.");
    }

    private function filteredQuery(string $search, string $estado, string $tecnicoId, string $desde, string $hasta): Builder
    {
        return OrdenServicioEloquentModel::query()
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->whereLike('codigo', "%{$search}%")
                        ->orWhereLike('falla_reportada', "%{$search}%")
                        ->orWhereHas('cliente', function ($query) use ($search): void {
                            $query->whereLike('nombres', "%{$search}%")
                                ->orWhereLike('apellidos', "%{$search}%")
                                ->orWhereLike('numero_documento', "%{$search}%");
                        })
                        ->orWhereHas('equipo', function ($query) use ($search): void {
                            $query->whereLike('marca', "%{$search}%")
                                ->orWhereLike('modelo', "%{$search}%")
                                ->orWhereLike('numero_serie', "%{$search}%");
                        });
                });
            })
            ->when($estado !== '', fn ($query) => $query->where('estado', $estado))
            ->when($tecnicoId !== '', fn ($query) => $query->where('tecnico_id', $tecnicoId))
            ->when($desde !== '', fn ($query) => $query->whereDate('fecha_ingreso', '>=', $desde))
            ->when($hasta !== '', fn ($query) => $query->whereDate('fecha_ingreso', '<=', $hasta));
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

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function equiposOptions()
    {
        return EquipoEloquentModel::query()
            ->with('cliente')
            ->where('activo', true)
            ->latest('id')
            ->get()
            ->map(fn (EquipoEloquentModel $equipo): array => [
                'id' => $equipo->id,
                'cliente_id' => $equipo->cliente_id,
                'cliente' => $equipo->cliente?->nombre_completo,
                'descripcion' => $equipo->descripcion,
                'numero_serie' => $equipo->numero_serie,
            ]);
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function tecnicosOptions()
    {
        return UserEloquentModel::query()
            ->where('activo', true)
            ->where('role', Role::Tecnico->value)
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (UserEloquentModel $tecnico): array => [
                'id' => $tecnico->id,
                'name' => $tecnico->name,
            ]);
    }
}
