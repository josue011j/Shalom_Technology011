<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Src\OrdenServicio\Domain\Enums\EstadoOrden;
use Src\OrdenServicio\Infrastructure\Models\OrdenServicioEloquentModel;
use Src\Producto\Infrastructure\Models\ProductoEloquentModel;
use Src\Venta\Domain\Enums\EstadoVenta;
use Src\Venta\Infrastructure\Models\VentaEloquentModel;

class ApiReportesController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->canDo('viewReports'), 403, 'No tienes permiso para ver reportes.');

        $desde = (string) ($request->input('desde') ?: now()->startOfMonth()->toDateString());
        $hasta = (string) ($request->input('hasta') ?: now()->toDateString());

        if ($desde > $hasta) {
            [$desde, $hasta] = [$hasta, $desde];
        }

        $inicio = Carbon::parse($desde)->startOfDay();
        $fin = Carbon::parse($hasta)->endOfDay();

        $ventasValidas = VentaEloquentModel::query()
            ->where('estado', '!=', EstadoVenta::Anulada->value)
            ->whereDate('fecha', '>=', $inicio->toDateString())
            ->whereDate('fecha', '<=', $fin->toDateString());

        $cantidad = (clone $ventasValidas)->count();
        $ingresos = (float) (clone $ventasValidas)->sum('total');

        $pendientes = VentaEloquentModel::query()
            ->where('estado', EstadoVenta::Pendiente->value)
            ->withSum('pagos as total_pagado', 'monto')
            ->get(['id', 'total']);

        $porCobrar = $pendientes->sum(
            fn (VentaEloquentModel $venta): float => max(0, (float) $venta->total - (float) ($venta->total_pagado ?? 0)),
        );

        return response()->json([
            'filters' => ['desde' => $desde, 'hasta' => $hasta],
            'summary' => [
                'ingresos' => round($ingresos, 2),
                'ventas' => $cantidad,
                'ticket_promedio' => $cantidad > 0 ? round($ingresos / $cantidad, 2) : 0,
                'iva' => round((float) (clone $ventasValidas)->sum('iva'), 2),
                'por_cobrar' => round((float) $porCobrar, 2),
                'ordenes_abiertas' => OrdenServicioEloquentModel::query()->abiertas()->count(),
                'ordenes_entregadas' => OrdenServicioEloquentModel::query()
                    ->where('estado', EstadoOrden::Entregado->value)
                    ->whereDate('fecha_ingreso', '>=', $inicio->toDateString())
                    ->whereDate('fecha_ingreso', '<=', $fin->toDateString())
                    ->count(),
                'anuladas' => VentaEloquentModel::query()
                    ->where('estado', EstadoVenta::Anulada->value)
                    ->whereDate('fecha', '>=', $inicio->toDateString())
                    ->whereDate('fecha', '<=', $fin->toDateString())
                    ->count(),
            ],
            'chart' => $this->chartData($inicio, $fin),
            'top_productos' => DB::table('venta_items as vi')
                ->join('ventas as v', 'v.id', '=', 'vi.venta_id')
                ->join('productos as p', 'p.id', '=', 'vi.producto_id')
                ->where('v.estado', '!=', EstadoVenta::Anulada->value)
                ->whereDate('v.fecha', '>=', $inicio->toDateString())
                ->whereDate('v.fecha', '<=', $fin->toDateString())
                ->select('p.nombre', DB::raw('SUM(vi.cantidad) as cantidad'), DB::raw('SUM(vi.subtotal) as ingresos'))
                ->groupBy('p.id', 'p.nombre')
                ->orderByDesc('cantidad')
                ->limit(5)
                ->get()
                ->map(fn ($row): array => [
                    'nombre' => $row->nombre,
                    'cantidad' => (int) $row->cantidad,
                    'ingresos' => round((float) $row->ingresos, 2),
                ]),
            'vendedores' => DB::table('ventas as v')
                ->join('users as u', 'u.id', '=', 'v.vendedor_id')
                ->where('v.estado', '!=', EstadoVenta::Anulada->value)
                ->whereDate('v.fecha', '>=', $inicio->toDateString())
                ->whereDate('v.fecha', '<=', $fin->toDateString())
                ->select('u.name', DB::raw('COUNT(*) as ventas'), DB::raw('SUM(v.total) as ingresos'))
                ->groupBy('u.id', 'u.name')
                ->orderByDesc('ingresos')
                ->get()
                ->map(fn ($row): array => [
                    'nombre' => $row->name,
                    'ventas' => (int) $row->ventas,
                    'ingresos' => round((float) $row->ingresos, 2),
                ]),
            'ordenes_por_estado' => OrdenServicioEloquentModel::query()
                ->select('estado', DB::raw('COUNT(*) as total'))
                ->groupBy('estado')
                ->get()
                ->map(fn ($row): array => [
                    'estado' => $row->estado,
                    'label' => (EstadoOrden::tryFrom((string) $row->estado) ?? EstadoOrden::Recibido)->label(),
                    'color' => (EstadoOrden::tryFrom((string) $row->estado) ?? EstadoOrden::Recibido)->color(),
                    'total' => (int) $row->total,
                ])
                ->sortByDesc('total')
                ->values(),
            'low_stock' => ProductoEloquentModel::query()
                ->whereColumn('stock', '<=', 'stock_minimo')
                ->where('activo', true)
                ->orderBy('stock')
                ->limit(8)
                ->get(['id', 'codigo', 'nombre', 'marca', 'stock', 'stock_minimo'])
                ->map(fn (ProductoEloquentModel $producto): array => [
                    'id' => $producto->id,
                    'codigo' => $producto->codigo,
                    'nombre' => $producto->nombre_completo,
                    'stock' => $producto->stock,
                    'stock_minimo' => $producto->stock_minimo,
                ]),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function chartData(Carbon $inicio, Carbon $fin): array
    {
        $ventas = VentaEloquentModel::query()
            ->where('estado', '!=', EstadoVenta::Anulada->value)
            ->whereDate('fecha', '>=', $inicio->toDateString())
            ->whereDate('fecha', '<=', $fin->toDateString())
            ->get(['fecha', 'total']);

        $porDia = $ventas->groupBy(fn (VentaEloquentModel $venta): string => $venta->fecha->toDateString())
            ->map(fn ($grupo): float => round((float) $grupo->sum('total'), 2));

        $labels = [];
        $values = [];

        for ($dia = $inicio->copy(); $dia->lte($fin) && count($labels) < 31; $dia->addDay()) {
            $labels[] = $dia->locale('es')->translatedFormat('d M');
            $values[] = (float) ($porDia[$dia->toDateString()] ?? 0);
        }

        return [
            'title' => 'Ingresos por día',
            'labels' => $labels,
            'values' => $values,
        ];
    }
}
