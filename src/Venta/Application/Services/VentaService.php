<?php

namespace Src\Venta\Application\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Src\Auth\Infrastructure\Models\UserEloquentModel;
use Src\Cliente\Infrastructure\Models\ClienteEloquentModel;
use Src\Producto\Infrastructure\Models\ProductoEloquentModel;
use Src\Venta\Domain\Enums\EstadoVenta;
use Src\Venta\Domain\Enums\TipoComprobante;
use Src\Venta\Infrastructure\Models\VentaEloquentModel;

class VentaService
{
    public const TASA_IVA = 0.15;

    /**
     * @param  array<string, mixed>  $data
     */
    public function registrar(array $data, UserEloquentModel $vendedor): VentaEloquentModel
    {
        return DB::transaction(function () use ($data, $vendedor): VentaEloquentModel {
            $cliente = ClienteEloquentModel::query()->findOrFail($data['cliente_id']);

            $items = [];
            $bruto = 0.0;

            foreach ($data['items'] as $item) {
                $cantidad = (int) $item['cantidad'];
                $precio = round((float) $item['precio_unitario'], 2);
                $producto = null;

                if (! empty($item['producto_id'])) {
                    $producto = ProductoEloquentModel::query()
                        ->lockForUpdate()
                        ->findOrFail($item['producto_id']);

                    if (! $producto->activo) {
                        throw ValidationException::withMessages([
                            'items' => 'Uno de los productos seleccionados ya no está disponible.',
                        ]);
                    }

                    if ($producto->stock < $cantidad) {
                        throw ValidationException::withMessages([
                            'items' => "Solo quedan {$producto->stock} unidades de {$producto->nombre}.",
                        ]);
                    }
                }

                $descripcion = trim((string) ($item['descripcion'] ?? ''))
                    ?: ($producto?->nombre_completo ?? 'Producto');

                $linea = round($precio * $cantidad, 2);
                $bruto += $linea;

                $items[] = [
                    'producto' => $producto,
                    'descripcion' => $descripcion,
                    'cantidad' => $cantidad,
                    'precio_unitario' => $precio,
                    'subtotal' => $linea,
                ];
            }

            $bruto = round($bruto, 2);
            $descuento = round((float) ($data['descuento'] ?? 0), 2);

            if ($descuento > $bruto) {
                throw ValidationException::withMessages([
                    'descuento' => 'El descuento no puede ser mayor que el subtotal de la venta.',
                ]);
            }

            $total = round($bruto - $descuento, 2);
            $subtotalNeto = round($total / (1 + self::TASA_IVA), 2);
            $iva = round($total - $subtotalNeto, 2);

            $tipo = TipoComprobante::from($data['tipo_comprobante']);
            $numero = $this->siguienteNumero($tipo);

            $montoPagado = round((float) ($data['monto_pagado'] ?? 0), 2);

            if ($montoPagado > $total + 0.001) {
                throw ValidationException::withMessages([
                    'monto_pagado' => 'El monto pagado no puede superar el total de la venta.',
                ]);
            }

            $venta = VentaEloquentModel::create([
                'codigo' => null,
                'cliente_id' => $cliente->id,
                'vendedor_id' => $vendedor->id,
                'orden_servicio_id' => $data['orden_servicio_id'] ?? null,
                'tipo_comprobante' => $tipo->value,
                'serie' => $tipo->serie(),
                'numero' => $numero,
                'cliente_nombre' => trim((string) ($data['cliente_nombre'] ?? '')) ?: $cliente->nombre_completo,
                'cliente_documento' => trim((string) ($data['cliente_documento'] ?? '')) ?: $cliente->numero_documento,
                'subtotal' => $subtotalNeto,
                'iva' => $iva,
                'descuento' => $descuento,
                'total' => $total,
                'estado' => EstadoVenta::Pendiente->value,
                'fecha' => $data['fecha'],
                'notas' => $data['notas'] ?? null,
            ]);

            foreach ($items as $item) {
                $venta->items()->create([
                    'producto_id' => $item['producto']?->id,
                    'descripcion' => $item['descripcion'],
                    'cantidad' => $item['cantidad'],
                    'precio_unitario' => $item['precio_unitario'],
                    'subtotal' => $item['subtotal'],
                ]);

                if ($item['producto']) {
                    $item['producto']->decrement('stock', $item['cantidad']);
                }
            }

            if ($montoPagado > 0) {
                $venta->pagos()->create([
                    'user_id' => $vendedor->id,
                    'monto' => $montoPagado,
                    'metodo_pago' => $data['metodo_pago'],
                    'fecha' => $data['fecha'],
                    'referencia' => null,
                    'notas' => 'Pago registrado al momento de la venta',
                ]);
            }

            $venta->update([
                'estado' => $montoPagado + 0.001 >= $total
                    ? EstadoVenta::Pagada->value
                    : EstadoVenta::Pendiente->value,
            ]);

            return $venta->load(['cliente', 'vendedor', 'items.producto', 'pagos.user', 'ordenServicio']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function registrarPago(VentaEloquentModel $venta, array $data, UserEloquentModel $usuario): VentaEloquentModel
    {
        return DB::transaction(function () use ($venta, $data, $usuario): VentaEloquentModel {
            $venta = VentaEloquentModel::query()->lockForUpdate()->findOrFail($venta->id);

            if ($venta->estado === EstadoVenta::Anulada->value) {
                throw ValidationException::withMessages([
                    'monto' => 'No se pueden registrar cobros sobre una venta anulada.',
                ]);
            }

            $pagado = round((float) $venta->pagos()->sum('monto'), 2);
            $saldo = round((float) $venta->total - $pagado, 2);
            $monto = round((float) $data['monto'], 2);

            if ($monto > $saldo + 0.001) {
                throw ValidationException::withMessages([
                    'monto' => 'El monto supera el saldo pendiente de Bs '.number_format($saldo, 2, '.', ',').'.',
                ]);
            }

            $venta->pagos()->create([
                'user_id' => $usuario->id,
                'monto' => $monto,
                'metodo_pago' => $data['metodo_pago'],
                'fecha' => $data['fecha'],
                'referencia' => $data['referencia'] ?? null,
                'notas' => $data['notas'] ?? null,
            ]);

            $nuevoPagado = round($pagado + $monto, 2);

            $venta->update([
                'estado' => $nuevoPagado + 0.001 >= (float) $venta->total
                    ? EstadoVenta::Pagada->value
                    : EstadoVenta::Pendiente->value,
            ]);

            return $venta->load(['cliente', 'vendedor', 'items.producto', 'pagos.user', 'ordenServicio']);
        });
    }

    public function anular(VentaEloquentModel $venta): VentaEloquentModel
    {
        return DB::transaction(function () use ($venta): VentaEloquentModel {
            $venta = VentaEloquentModel::query()->lockForUpdate()->findOrFail($venta->id);

            if ($venta->estado === EstadoVenta::Anulada->value) {
                return $venta;
            }

            $this->restaurarStock($venta);

            $venta->update(['estado' => EstadoVenta::Anulada->value]);

            return $venta;
        });
    }

    public function eliminar(VentaEloquentModel $venta): void
    {
        DB::transaction(function () use ($venta): void {
            $venta = VentaEloquentModel::query()->lockForUpdate()->findOrFail($venta->id);

            if ($venta->estado !== EstadoVenta::Anulada->value) {
                $this->restaurarStock($venta);
            }

            $venta->delete();
        });
    }

    private function siguienteNumero(TipoComprobante $tipo): int
    {
        $ultimo = VentaEloquentModel::query()
            ->where('tipo_comprobante', $tipo->value)
            ->where('serie', $tipo->serie())
            ->lockForUpdate()
            ->orderByDesc('numero')
            ->value('numero');

        return ((int) $ultimo) + 1;
    }

    private function restaurarStock(VentaEloquentModel $venta): void
    {
        $venta->loadMissing('items');

        foreach ($venta->items as $item) {
            if (! $item->producto_id) {
                continue;
            }

            ProductoEloquentModel::query()
                ->whereKey($item->producto_id)
                ->increment('stock', $item->cantidad);
        }
    }
}
