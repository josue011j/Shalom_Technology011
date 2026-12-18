<?php

namespace Src\Venta\Application\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;
use Src\Cliente\Infrastructure\Models\ClienteEloquentModel;
use Src\OrdenServicio\Infrastructure\Models\OrdenServicioEloquentModel;
use Src\Producto\Infrastructure\Models\ProductoEloquentModel;
use Src\Venta\Application\Services\VentaService;
use Src\Venta\Domain\Enums\EstadoVenta;
use Src\Venta\Domain\Enums\MetodoPago;
use Src\Venta\Domain\Enums\TipoComprobante;
use Src\Venta\Infrastructure\Models\VentaEloquentModel;
use Src\Venta\Infrastructure\Requests\StorePagoRequest;
use Src\Venta\Infrastructure\Requests\StoreVentaRequest;

class VentaController extends Controller
{
    public function __construct(private readonly VentaService $ventas) {}

    public function index(Request $request): Response
    {
        $search = trim((string) $request->input('search'));
        $estado = (string) $request->input('estado');
        $tipo = (string) $request->input('tipo');
        $desde = (string) ($request->input('desde') ?: now()->startOfMonth()->toDateString());
        $hasta = (string) ($request->input('hasta') ?: now()->toDateString());

        $base = $this->filteredQuery($search, $estado, $tipo, $desde, $hasta);

        $ventas = (clone $base)
            ->with(['cliente', 'vendedor'])
            ->withCount('items')
            ->withSum('pagos as total_pagado', 'monto')
            ->latest('fecha')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        $porCobrar = (clone $base)
            ->where('estado', '!=', EstadoVenta::Anulada->value)
            ->withSum('pagos as total_pagado', 'monto')
            ->get(['id', 'total'])
            ->sum(fn (VentaEloquentModel $venta): float => max(0, round((float) $venta->total - (float) ($venta->total_pagado ?? 0), 2)));

        $stats = [
            'total' => (clone $base)->count(),
            'ingresos' => round((float) (clone $base)
                ->where('estado', '!=', EstadoVenta::Anulada->value)
                ->sum('total'), 2),
            'pendientes' => (clone $base)->where('estado', EstadoVenta::Pendiente->value)->count(),
            'porCobrar' => round((float) $porCobrar, 2),
        ];

        return Inertia::render('Ventas/Index', [
            'ventas' => $ventas,
            'filters' => [
                'search' => $search,
                'estado' => $estado,
                'tipo' => $tipo,
                'desde' => $desde,
                'hasta' => $hasta,
            ],
            'estados' => EstadoVenta::options(),
            'tiposComprobante' => TipoComprobante::options(),
            'stats' => $stats,
        ]);
    }

    public function create(Request $request): Response
    {
        $orden = null;

        if ($request->integer('orden')) {
            $ordenModel = OrdenServicioEloquentModel::query()
                ->with(['cliente', 'equipo'])
                ->find($request->integer('orden'));

            if ($ordenModel) {
                $orden = [
                    'id' => $ordenModel->id,
                    'codigo' => $ordenModel->codigo,
                    'cliente_id' => $ordenModel->cliente_id,
                    'cliente_nombre' => $ordenModel->cliente?->nombre_completo,
                    'cliente_documento' => $ordenModel->cliente?->numero_documento,
                    'equipo' => $ordenModel->equipo?->descripcion,
                    'costo' => (float) ($ordenModel->costo_final ?? $ordenModel->costo_estimado ?? 0),
                    'diagnostico' => $ordenModel->diagnostico,
                ];
            }
        }

        return Inertia::render('Ventas/Create', [
            'clientes' => $this->clientesOptions(),
            'productos' => ProductoEloquentModel::query()
                ->activos()
                ->conStock()
                ->orderBy('nombre')
                ->get(['id', 'codigo', 'nombre', 'categoria', 'marca', 'precio', 'stock'])
                ->map(fn (ProductoEloquentModel $producto): array => [
                    'id' => $producto->id,
                    'codigo' => $producto->codigo,
                    'nombre' => $producto->nombre_completo,
                    'categoria' => $producto->categoria_label,
                    'precio' => (float) $producto->precio,
                    'stock' => $producto->stock,
                ]),
            'metodosPago' => MetodoPago::options(),
            'tiposComprobante' => TipoComprobante::options(),
            'fechaHoy' => now()->toDateString(),
            'clienteSeleccionado' => $request->integer('cliente') ?: $orden['cliente_id'] ?? null,
            'orden' => $orden,
        ]);
    }

    public function store(StoreVentaRequest $request): RedirectResponse
    {
        $venta = $this->ventas->registrar($request->validated(), $request->user());

        return redirect()
            ->route('ventas.show', $venta)
            ->with('success', "Venta {$venta->codigo} registrada con {$venta->tipo_comprobante_label} {$venta->numero_comprobante}.");
    }

    public function show(Request $request, VentaEloquentModel $venta): Response
    {
        $venta->load(['cliente', 'vendedor', 'items.producto', 'pagos.user', 'ordenServicio.equipo']);

        $user = $request->user();

        return Inertia::render('Ventas/Show', [
            'venta' => $venta,
            'metodosPago' => MetodoPago::options(),
            'puedeCobrar' => $user->canDo('manageSales') && $venta->estado !== EstadoVenta::Anulada->value && $venta->saldo > 0,
            'puedeAnular' => $user->canDo('manageSales') && $venta->estado !== EstadoVenta::Anulada->value,
            'puedeEliminar' => $user->isAdmin(),
        ]);
    }

    public function comprobante(VentaEloquentModel $venta)
    {
        $venta->load(['cliente', 'vendedor', 'items.producto', 'pagos.user', 'ordenServicio.equipo']);

        return view('comprobantes.venta', [
            'venta' => $venta,
            'empresa' => config('empresa'),
        ]);
    }

    public function pago(StorePagoRequest $request, VentaEloquentModel $venta): RedirectResponse
    {
        $venta = $this->ventas->registrarPago($venta, $request->validated(), $request->user());

        return redirect()
            ->route('ventas.show', $venta)
            ->with('success', $venta->estado === EstadoVenta::Pagada->value
                ? 'Cobro registrado. La venta quedó totalmente pagada.'
                : 'Cobro parcial registrado correctamente.');
    }

    public function anular(VentaEloquentModel $venta): RedirectResponse
    {
        $this->ventas->anular($venta);

        return redirect()
            ->route('ventas.show', $venta)
            ->with('success', 'La venta fue anulada y el stock de productos fue restaurado.');
    }

    public function destroy(VentaEloquentModel $venta): RedirectResponse
    {
        $codigo = $venta->codigo;

        $this->ventas->eliminar($venta);

        return redirect()
            ->route('ventas.index')
            ->with('success', "La venta {$codigo} fue eliminada.");
    }

    private function filteredQuery(string $search, string $estado, string $tipo, string $desde, string $hasta): Builder
    {
        return VentaEloquentModel::query()
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->whereLike('codigo', "%{$search}%")
                        ->orWhereLike('cliente_nombre', "%{$search}%")
                        ->orWhereLike('cliente_documento', "%{$search}%")
                        ->orWhereHas('cliente', function (Builder $query) use ($search): void {
                            $query->whereLike('nombres', "%{$search}%")
                                ->orWhereLike('apellidos', "%{$search}%")
                                ->orWhereLike('numero_documento', "%{$search}%");
                        });
                });
            })
            ->when($estado !== '', fn (Builder $query) => $query->where('estado', $estado))
            ->when($tipo !== '', fn (Builder $query) => $query->where('tipo_comprobante', $tipo))
            ->when($desde !== '', fn (Builder $query) => $query->whereDate('fecha', '>=', $desde))
            ->when($hasta !== '', fn (Builder $query) => $query->whereDate('fecha', '<=', $hasta));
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
            ->get(['id', 'nombres', 'apellidos', 'tipo_documento', 'numero_documento', 'telefono'])
            ->map(fn (ClienteEloquentModel $cliente): array => [
                'id' => $cliente->id,
                'nombre_completo' => $cliente->nombre_completo,
                'tipo_documento' => $cliente->tipo_documento,
                'numero_documento' => $cliente->numero_documento,
                'telefono' => $cliente->telefono,
            ]);
    }
}
