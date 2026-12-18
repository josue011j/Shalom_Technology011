<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Src\Auth\Domain\Enums\Role;
use Src\Cliente\Infrastructure\Models\ClienteEloquentModel;
use Src\OrdenServicio\Domain\Enums\EstadoOrden;
use Src\OrdenServicio\Infrastructure\Models\OrdenServicioEloquentModel;
use Src\Producto\Infrastructure\Models\ProductoEloquentModel;
use Src\Venta\Domain\Enums\EstadoVenta;
use Src\Venta\Infrastructure\Models\VentaEloquentModel;

class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $role = $user->role();

        return match (true) {
            $role->isAdmin() => $this->adminDashboard(),
            $role === Role::Vendedor => $this->vendedorDashboard($user->id),
            default => $this->tecnicoDashboard($user->id),
        };
    }

    private function adminDashboard(): Response
    {
        $hoy = now()->toDateString();
        $inicioMes = now()->startOfMonth();

        $stats = [
            $this->stat('Ingresos del mes', (float) VentaEloquentModel::query()
                ->where('estado', '!=', EstadoVenta::Anulada->value)
                ->where('fecha', '>=', $inicioMes)
                ->sum('total'), 'wallet', 'teal', 'money'),
            $this->stat('Ventas de hoy', VentaEloquentModel::whereDate('fecha', $hoy)->count(), 'receipt', 'sky'),
            $this->stat('Órdenes abiertas', OrdenServicioEloquentModel::abiertas()->count(), 'wrench', 'amber'),
            $this->stat('Equipos en taller', OrdenServicioEloquentModel::abiertas()->distinct('equipo_id')->count('equipo_id'), 'smartphone', 'violet'),
        ];

        $dias = $this->lastSevenDays();

        $values = $dias->map(fn (Carbon $dia): float => (float) VentaEloquentModel::query()
            ->where('estado', '!=', EstadoVenta::Anulada->value)
            ->whereDate('fecha', $dia->toDateString())
            ->sum('total'))->all();

        return Inertia::render('Dashboard', [
            'role' => Role::Dueno->value,
            'stats' => $stats,
            'chart' => [
                'title' => 'Ingresos de los últimos 7 días',
                'labels' => $dias->map(fn (Carbon $dia): string => $dia->locale('es')->translatedFormat('D d'))->all(),
                'values' => $values,
                'format' => 'money',
            ],
            'recentSales' => $this->recentSales(),
            'recentOrders' => $this->recentOrders(),
            'lowStock' => $this->lowStock(),
            'topProductos' => $this->topProductos($inicioMes),
            'pendingCobros' => $this->pendingCobros(),
        ]);
    }

    private function vendedorDashboard(int $userId): Response
    {
        $hoy = now()->toDateString();
        $inicioMes = now()->startOfMonth();

        $stats = [
            $this->stat('Mis ventas de hoy', VentaEloquentModel::where('vendedor_id', $userId)->whereDate('fecha', $hoy)->count(), 'receipt', 'sky'),
            $this->stat('Mis ingresos de hoy', (float) VentaEloquentModel::query()
                ->where('vendedor_id', $userId)
                ->where('estado', '!=', EstadoVenta::Anulada->value)
                ->whereDate('fecha', $hoy)
                ->sum('total'), 'wallet', 'teal', 'money'),
            $this->stat('Ventas por cobrar', VentaEloquentModel::where('vendedor_id', $userId)
                ->where('estado', EstadoVenta::Pendiente->value)
                ->count(), 'clock', 'amber'),
            $this->stat('Clientes registrados', ClienteEloquentModel::count(), 'users', 'violet'),
        ];

        $dias = $this->lastSevenDays();

        $values = $dias->map(fn (Carbon $dia): float => (float) VentaEloquentModel::query()
            ->where('vendedor_id', $userId)
            ->where('estado', '!=', EstadoVenta::Anulada->value)
            ->whereDate('fecha', $dia->toDateString())
            ->sum('total'))->all();

        return Inertia::render('Dashboard', [
            'role' => Role::Vendedor->value,
            'stats' => $stats,
            'chart' => [
                'title' => 'Mis ventas de los últimos 7 días',
                'labels' => $dias->map(fn (Carbon $dia): string => $dia->locale('es')->translatedFormat('D d'))->all(),
                'values' => $values,
                'format' => 'money',
            ],
            'recentSales' => $this->recentSales($userId),
            'recentOrders' => $this->recentOrders(null, 5),
            'lowStock' => $this->lowStock(),
            'topProductos' => $this->topProductos($inicioMes, $userId),
            'pendingCobros' => $this->pendingCobros($userId),
        ]);
    }

    private function tecnicoDashboard(int $userId): Response
    {
        $hoy = now()->toDateString();
        $inicioMes = now()->startOfMonth();

        $stats = [
            $this->stat('Órdenes asignadas hoy', OrdenServicioEloquentModel::where('tecnico_id', $userId)->whereDate('fecha_ingreso', $hoy)->count(), 'clipboard', 'sky'),
            $this->stat('Órdenes abiertas', OrdenServicioEloquentModel::where('tecnico_id', $userId)->abiertas()->count(), 'wrench', 'amber'),
            $this->stat('Reparadas este mes', OrdenServicioEloquentModel::where('tecnico_id', $userId)
                ->where('estado', EstadoOrden::Reparado->value)
                ->where('fecha_ingreso', '>=', $inicioMes)
                ->count(), 'check', 'emerald'),
            $this->stat('Clientes registrados', ClienteEloquentModel::count(), 'users', 'violet'),
        ];

        $dias = $this->lastSevenDays();

        $values = $dias->map(fn (Carbon $dia): int => OrdenServicioEloquentModel::where('tecnico_id', $userId)
            ->whereDate('fecha_ingreso', $dia->toDateString())
            ->count())->all();

        return Inertia::render('Dashboard', [
            'role' => Role::Tecnico->value,
            'stats' => $stats,
            'chart' => [
                'title' => 'Órdenes recibidas en los últimos 7 días',
                'labels' => $dias->map(fn (Carbon $dia): string => $dia->locale('es')->translatedFormat('D d'))->all(),
                'values' => $values,
                'format' => 'number',
            ],
            'recentSales' => [],
            'recentOrders' => $this->recentOrders($userId),
            'lowStock' => [],
            'topProductos' => [],
            'pendingCobros' => null,
        ]);
    }

    /**
     * @return Collection<int, Carbon>
     */
    private function lastSevenDays(): Collection
    {
        return collect(range(6, 0))->map(fn (int $daysAgo): Carbon => now()->subDays($daysAgo)->startOfDay());
    }

    /**
     * @return array<string, mixed>
     */
    private function stat(string $label, int|float $value, string $icon, string $tone, string $format = 'number'): array
    {
        return [
            'label' => $label,
            'value' => $value,
            'icon' => $icon,
            'tone' => $tone,
            'format' => $format,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function recentSales(?int $vendedorId = null, int $limit = 6): array
    {
        return VentaEloquentModel::query()
            ->with('cliente')
            ->when($vendedorId, fn ($query) => $query->where('vendedor_id', $vendedorId))
            ->withSum('pagos as total_pagado', 'monto')
            ->latest('fecha')
            ->latest('id')
            ->limit($limit)
            ->get()
            ->map(fn (VentaEloquentModel $venta): array => [
                'id' => $venta->id,
                'codigo' => $venta->codigo,
                'comprobante' => $venta->numero_comprobante,
                'cliente' => $venta->cliente_nombre,
                'total' => (float) $venta->total,
                'saldo' => $venta->saldo,
                'estado' => $venta->estado_label,
                'estado_color' => $venta->estado_color,
                'fecha' => $venta->fecha_label,
            ])
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function recentOrders(?int $tecnicoId = null, int $limit = 6): array
    {
        return OrdenServicioEloquentModel::query()
            ->with(['cliente', 'equipo', 'tecnico'])
            ->when($tecnicoId, fn ($query) => $query->where('tecnico_id', $tecnicoId))
            ->latest('fecha_ingreso')
            ->latest('id')
            ->limit($limit)
            ->get()
            ->map(fn (OrdenServicioEloquentModel $orden): array => [
                'id' => $orden->id,
                'codigo' => $orden->codigo,
                'cliente' => $orden->cliente?->nombre_completo,
                'equipo' => $orden->equipo?->descripcion,
                'tecnico' => $orden->tecnico?->name,
                'estado' => $orden->estado_label,
                'estado_color' => $orden->estado_color,
                'fecha' => $orden->fecha_ingreso_label,
                'costo' => (float) ($orden->costo_final ?? $orden->costo_estimado ?? 0),
            ])
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function lowStock(): array
    {
        return ProductoEloquentModel::query()
            ->whereColumn('stock', '<=', 'stock_minimo')
            ->where('activo', true)
            ->orderBy('stock')
            ->limit(5)
            ->get(['id', 'codigo', 'nombre', 'marca', 'stock', 'stock_minimo'])
            ->map(fn (ProductoEloquentModel $producto): array => [
                'id' => $producto->id,
                'codigo' => $producto->codigo,
                'nombre' => $producto->nombre_completo,
                'stock' => $producto->stock,
                'stock_minimo' => $producto->stock_minimo,
            ])
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function topProductos(Carbon $desde, ?int $vendedorId = null): array
    {
        return DB::table('venta_items as vi')
            ->join('ventas as v', 'v.id', '=', 'vi.venta_id')
            ->join('productos as p', 'p.id', '=', 'vi.producto_id')
            ->where('v.estado', '!=', EstadoVenta::Anulada->value)
            ->where('v.fecha', '>=', $desde->toDateString())
            ->when($vendedorId, fn ($query) => $query->where('v.vendedor_id', $vendedorId))
            ->select('p.nombre', DB::raw('SUM(vi.cantidad) as cantidad'), DB::raw('SUM(vi.subtotal) as ingresos'))
            ->groupBy('p.id', 'p.nombre')
            ->orderByDesc('cantidad')
            ->limit(5)
            ->get()
            ->map(fn ($row): array => [
                'nombre' => $row->nombre,
                'cantidad' => (int) $row->cantidad,
                'ingresos' => round((float) $row->ingresos, 2),
            ])
            ->all();
    }

    /**
     * @return array<string, float|int>|null
     */
    private function pendingCobros(?int $vendedorId = null): ?array
    {
        $ventas = VentaEloquentModel::query()
            ->where('estado', EstadoVenta::Pendiente->value)
            ->when($vendedorId, fn ($query) => $query->where('vendedor_id', $vendedorId))
            ->withSum('pagos as total_pagado', 'monto')
            ->get(['id', 'total']);

        return [
            'cantidad' => $ventas->count(),
            'monto' => round((float) $ventas->sum(
                fn (VentaEloquentModel $venta): float => max(0, (float) $venta->total - (float) ($venta->total_pagado ?? 0)),
            ), 2),
        ];
    }
}
