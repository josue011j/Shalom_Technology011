<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Src\Auth\Domain\Enums\Role;
use Src\Auth\Infrastructure\Models\UserEloquentModel;
use Src\Cliente\Infrastructure\Models\ClienteEloquentModel;
use Src\OrdenServicio\Domain\Enums\EstadoOrden;
use Src\OrdenServicio\Infrastructure\Models\OrdenServicioEloquentModel;
use Src\Producto\Infrastructure\Models\ProductoEloquentModel;
use Src\Venta\Domain\Enums\EstadoVenta;
use Src\Venta\Infrastructure\Models\VentaEloquentModel;

class ApiDashboardController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        /** @var UserEloquentModel $user */
        $user = $request->user();
        $role = $user->role();
        $hoy = now()->toDateString();
        $inicioMes = now()->startOfMonth();

        $stats = match (true) {
            $role->isAdmin() => [
                $this->stat('Ingresos del mes', $this->ingresos($inicioMes->toDateString()), 'money'),
                $this->stat('Ventas de hoy', VentaEloquentModel::query()->whereDate('fecha', $hoy)->count(), 'number'),
                $this->stat('Órdenes abiertas', OrdenServicioEloquentModel::query()->abiertas()->count(), 'number'),
                $this->stat('Equipos en taller', OrdenServicioEloquentModel::query()->abiertas()->distinct('equipo_id')->count('equipo_id'), 'number'),
            ],
            $role === Role::Vendedor => [
                $this->stat('Mis ventas de hoy', VentaEloquentModel::query()->where('vendedor_id', $user->id)->whereDate('fecha', $hoy)->count(), 'number'),
                $this->stat('Mis ingresos de hoy', (float) VentaEloquentModel::query()
                    ->where('vendedor_id', $user->id)
                    ->where('estado', '!=', EstadoVenta::Anulada->value)
                    ->whereDate('fecha', $hoy)
                    ->sum('total'), 'money'),
                $this->stat('Ventas por cobrar', VentaEloquentModel::query()
                    ->where('vendedor_id', $user->id)
                    ->where('estado', EstadoVenta::Pendiente->value)
                    ->count(), 'number'),
                $this->stat('Clientes registrados', ClienteEloquentModel::query()->count(), 'number'),
            ],
            default => [
                $this->stat('Órdenes asignadas hoy', OrdenServicioEloquentModel::query()->where('tecnico_id', $user->id)->whereDate('fecha_ingreso', $hoy)->count(), 'number'),
                $this->stat('Órdenes abiertas', OrdenServicioEloquentModel::query()->where('tecnico_id', $user->id)->abiertas()->count(), 'number'),
                $this->stat('Reparadas este mes', OrdenServicioEloquentModel::query()
                    ->where('tecnico_id', $user->id)
                    ->where('estado', EstadoOrden::Reparado->value)
                    ->where('fecha_ingreso', '>=', $inicioMes)
                    ->count(), 'number'),
                $this->stat('Clientes registrados', ClienteEloquentModel::query()->count(), 'number'),
            ],
        };

        $dias = collect(range(6, 0))->map(fn (int $daysAgo): Carbon => now()->subDays($daysAgo)->startOfDay());

        $values = $dias->map(fn (Carbon $dia): float|int => match (true) {
            $role->isAdmin() => $this->ingresos($dia->toDateString()),
            $role === Role::Vendedor => (float) VentaEloquentModel::query()
                ->where('vendedor_id', $user->id)
                ->where('estado', '!=', EstadoVenta::Anulada->value)
                ->whereDate('fecha', $dia->toDateString())
                ->sum('total'),
            default => OrdenServicioEloquentModel::query()
                ->where('tecnico_id', $user->id)
                ->whereDate('fecha_ingreso', $dia->toDateString())
                ->count(),
        })->all();

        return response()->json([
            'role' => $role->value,
            'role_label' => $role->label(),
            'stats' => $stats,
            'chart' => [
                'title' => $role === Role::Tecnico ? 'Órdenes recibidas (7 días)' : 'Ingresos (7 días)',
                'labels' => $dias->map(fn (Carbon $dia): string => $dia->locale('es')->translatedFormat('D d'))->all(),
                'values' => $values,
                'format' => $role === Role::Tecnico ? 'number' : 'money',
            ],
            'recent_orders' => $this->recentOrders($role === Role::Tecnico ? $user->id : null),
            'recent_sales' => $role === Role::Tecnico ? [] : $this->recentSales($role === Role::Vendedor ? $user->id : null),
            'pending_cobros' => $role === Role::Tecnico ? null : $this->pendingCobros($role === Role::Vendedor ? $user->id : null),
            'low_stock' => $role === Role::Tecnico ? [] : $this->lowStock(),
        ]);
    }

    private function ingresos(string $desde): float
    {
        return round((float) VentaEloquentModel::query()
            ->where('estado', '!=', EstadoVenta::Anulada->value)
            ->where('fecha', '>=', $desde)
            ->sum('total'), 2);
    }

    /**
     * @return array<string, mixed>
     */
    private function stat(string $label, float|int $value, string $format): array
    {
        return [
            'label' => $label,
            'value' => $value,
            'format' => $format,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function recentOrders(?int $tecnicoId): array
    {
        return OrdenServicioEloquentModel::query()
            ->with(['cliente', 'equipo', 'tecnico'])
            ->when($tecnicoId, fn ($query) => $query->where('tecnico_id', $tecnicoId))
            ->latest('id')
            ->limit(6)
            ->get()
            ->map(fn (OrdenServicioEloquentModel $orden): array => [
                'id' => $orden->id,
                'codigo' => $orden->codigo,
                'cliente' => $orden->cliente?->nombre_completo,
                'equipo' => $orden->equipo?->descripcion,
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
    private function recentSales(?int $vendedorId): array
    {
        return VentaEloquentModel::query()
            ->when($vendedorId, fn ($query) => $query->where('vendedor_id', $vendedorId))
            ->withSum('pagos as total_pagado', 'monto')
            ->latest('id')
            ->limit(6)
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
     * @return array<string, float|int>
     */
    private function pendingCobros(?int $vendedorId): array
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
}
