<?php

namespace Src\Venta\Application\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Src\Venta\Application\Services\VentaService;
use Src\Venta\Domain\Enums\EstadoVenta;
use Src\Venta\Domain\Enums\TipoComprobante;
use Src\Venta\Infrastructure\Models\VentaEloquentModel;
use Src\Venta\Infrastructure\Requests\StorePagoRequest;
use Src\Venta\Infrastructure\Requests\StoreVentaRequest;
use Src\Venta\Infrastructure\Resources\VentaResource;

class ApiVentaController extends Controller
{
    public function __construct(private readonly VentaService $ventas) {}

    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->canDo('viewSales'), 403, 'No tienes permiso para ver las ventas.');

        $search = trim((string) $request->input('search'));
        $estado = (string) $request->input('estado');
        $soloPendientes = $request->boolean('pendientes');

        $base = $this->filteredQuery($search, $estado, $soloPendientes);

        $ventas = (clone $base)
            ->with(['cliente', 'vendedor'])
            ->withSum('pagos as total_pagado', 'monto')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $pendientes = VentaEloquentModel::query()
            ->where('estado', EstadoVenta::Pendiente->value)
            ->withSum('pagos as total_pagado', 'monto')
            ->get(['id', 'total']);

        return response()->json([
            'data' => VentaResource::collection($ventas)->resolve(),
            'meta' => $this->meta($ventas),
            'stats' => [
                'total' => (clone $base)->count(),
                'pagadas' => (clone $base)->where('estado', EstadoVenta::Pagada->value)->count(),
                'pendientes' => (clone $base)->where('estado', EstadoVenta::Pendiente->value)->count(),
                'anuladas' => (clone $base)->where('estado', EstadoVenta::Anulada->value)->count(),
                'por_cobrar' => round((float) $pendientes->sum(
                    fn (VentaEloquentModel $venta): float => max(0, (float) $venta->total - (float) ($venta->total_pagado ?? 0)),
                ), 2),
            ],
            'estados' => $this->estadoOptions(),
            'tipos_comprobante' => collect(TipoComprobante::options())
                ->map(fn (string $label, string $value): array => ['value' => $value, 'label' => $label])
                ->values()
                ->all(),
        ]);
    }

    public function show(VentaEloquentModel $venta): JsonResponse
    {
        abort_unless(request()->user()->canDo('viewSales'), 403, 'No tienes permiso para ver las ventas.');

        $venta->load(['cliente', 'vendedor', 'items.producto', 'pagos.user', 'ordenServicio']);

        return response()->json([
            'data' => (new VentaResource($venta))->resolve(),
        ]);
    }

    public function store(StoreVentaRequest $request): JsonResponse
    {
        $venta = $this->ventas->registrar($request->validated(), $request->user());

        return response()->json([
            'message' => "Venta {$venta->codigo} registrada correctamente.",
            'data' => (new VentaResource($venta))->resolve(),
        ], 201);
    }

    public function pago(StorePagoRequest $request, VentaEloquentModel $venta): JsonResponse
    {
        $venta = $this->ventas->registrarPago($venta, $request->validated(), $request->user());

        return response()->json([
            'message' => 'Cobro registrado correctamente.',
            'data' => (new VentaResource($venta))->resolve(),
        ]);
    }

    public function anular(Request $request, VentaEloquentModel $venta): JsonResponse
    {
        abort_unless($request->user()->canDo('manageSales'), 403, 'No tienes permiso para anular ventas.');

        $venta = $this->ventas->anular($venta);

        return response()->json([
            'message' => 'La venta fue anulada y el stock fue restaurado.',
            'data' => (new VentaResource($venta->load(['cliente', 'vendedor', 'items.producto', 'pagos.user'])))->resolve(),
        ]);
    }

    private function filteredQuery(string $search, string $estado, bool $soloPendientes): Builder
    {
        return VentaEloquentModel::query()
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->whereLike('codigo', "%{$search}%")
                        ->orWhereLike('cliente_nombre', "%{$search}%")
                        ->orWhereLike('cliente_documento', "%{$search}%");
                });
            })
            ->when($estado !== '', fn (Builder $query) => $query->where('estado', $estado))
            ->when($soloPendientes, fn (Builder $query) => $query->where('estado', EstadoVenta::Pendiente->value));
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function estadoOptions(): array
    {
        return collect(EstadoVenta::options())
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
