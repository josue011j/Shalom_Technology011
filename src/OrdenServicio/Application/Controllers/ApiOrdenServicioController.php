<?php

namespace Src\OrdenServicio\Application\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Src\OrdenServicio\Application\Services\OrdenServicioService;
use Src\OrdenServicio\Domain\Enums\EstadoOrden;
use Src\OrdenServicio\Infrastructure\Models\OrdenServicioEloquentModel;
use Src\OrdenServicio\Infrastructure\Requests\StoreOrdenServicioRequest;
use Src\OrdenServicio\Infrastructure\Resources\OrdenServicioResource;

class ApiOrdenServicioController extends Controller
{
    public function __construct(private readonly OrdenServicioService $ordenes) {}

    public function index(Request $request): JsonResponse
    {
        $search = trim((string) $request->input('search'));
        $estado = (string) $request->input('estado');
        $mine = $request->boolean('mine');
        $tecnicoId = $request->integer('tecnico');

        $base = $this->filteredQuery($search, $estado, $mine ? $request->user()->id : null, $tecnicoId);

        $ordenes = (clone $base)
            ->with(['cliente', 'equipo', 'tecnico'])
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return response()->json([
            'data' => OrdenServicioResource::collection($ordenes)->resolve(),
            'meta' => $this->meta($ordenes),
            'stats' => [
                'total' => (clone $base)->count(),
                'abiertas' => (clone $base)->whereNotIn('estado', [EstadoOrden::Entregado->value, EstadoOrden::Cancelado->value])->count(),
                'en_diagnostico' => (clone $base)->where('estado', EstadoOrden::EnDiagnostico->value)->count(),
                'listas' => (clone $base)->where('estado', EstadoOrden::Reparado->value)->count(),
            ],
            'estados' => $this->estadoOptions(),
        ]);
    }

    public function show(Request $request, OrdenServicioEloquentModel $orden): JsonResponse
    {
        $orden->load(['cliente', 'equipo', 'tecnico', 'ventas']);

        return response()->json([
            'data' => (new OrdenServicioResource($orden))->resolve(),
            'estados' => $this->estadoOptions(),
            'puede_gestionar' => $request->user()->canDo('manageOrders'),
        ]);
    }

    public function store(StoreOrdenServicioRequest $request): JsonResponse
    {
        $orden = $this->ordenes->registrar($request->validated(), $request->user());
        $orden->load(['cliente', 'equipo', 'tecnico']);

        return response()->json([
            'message' => "Orden {$orden->codigo} registrada correctamente.",
            'data' => (new OrdenServicioResource($orden))->resolve(),
        ], 201);
    }

    public function updateEstado(Request $request, OrdenServicioEloquentModel $orden): JsonResponse
    {
        abort_unless($request->user()->canDo('manageOrders'), 403, 'No tienes permiso para actualizar órdenes.');

        $data = $request->validate([
            'estado' => ['required', Rule::enum(EstadoOrden::class)],
        ]);

        $estado = EstadoOrden::from($data['estado']);

        $this->ordenes->cambiarEstado($orden, $estado);

        return response()->json([
            'message' => "La orden pasó al estado \"{$estado->label()}\".",
            'data' => (new OrdenServicioResource($orden->fresh()->load(['cliente', 'equipo', 'tecnico'])))->resolve(),
        ]);
    }

    public function updateDiagnostico(Request $request, OrdenServicioEloquentModel $orden): JsonResponse
    {
        abort_unless($request->user()->canDo('manageOrders'), 403, 'No tienes permiso para actualizar órdenes.');

        $data = $request->validate([
            'diagnostico' => ['nullable', 'string', 'max:2000'],
            'solucion' => ['nullable', 'string', 'max:2000'],
            'costo_estimado' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'costo_final' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'observaciones' => ['nullable', 'string', 'max:2000'],
        ]);

        $orden->update($data);

        return response()->json([
            'message' => 'Diagnóstico actualizado correctamente.',
            'data' => (new OrdenServicioResource($orden->fresh()->load(['cliente', 'equipo', 'tecnico'])))->resolve(),
        ]);
    }

    private function filteredQuery(string $search, string $estado, ?int $tecnicoId, int $tecnicoFiltro): Builder
    {
        return OrdenServicioEloquentModel::query()
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->whereLike('codigo', "%{$search}%")
                        ->orWhereLike('falla_reportada', "%{$search}%")
                        ->orWhereHas('cliente', function (Builder $query) use ($search): void {
                            $query->whereLike('nombres', "%{$search}%")
                                ->orWhereLike('apellidos', "%{$search}%")
                                ->orWhereLike('numero_documento', "%{$search}%");
                        })
                        ->orWhereHas('equipo', function (Builder $query) use ($search): void {
                            $query->whereLike('marca', "%{$search}%")
                                ->orWhereLike('modelo', "%{$search}%")
                                ->orWhereLike('numero_serie', "%{$search}%");
                        });
                });
            })
            ->when($estado !== '', fn (Builder $query) => $query->where('estado', $estado))
            ->when($tecnicoId !== null, fn (Builder $query) => $query->where('tecnico_id', $tecnicoId))
            ->when($tecnicoFiltro > 0, fn (Builder $query) => $query->where('tecnico_id', $tecnicoFiltro));
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function estadoOptions(): array
    {
        return collect(EstadoOrden::options())
            ->map(fn (string $label, string $value): array => ['value' => $value, 'label' => $label])
            ->values()
            ->all();
    }

    /**
     * @return array<string, int>
     */
    private function meta(LengthAwarePaginator $paginator): array
    {
        return [
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
        ];
    }
}
