<?php

namespace Src\Venta\Infrastructure\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Src\Cliente\Infrastructure\Resources\ClienteResource;
use Src\Venta\Infrastructure\Models\VentaEloquentModel;

/**
 * @mixin VentaEloquentModel
 */
class VentaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'codigo' => $this->codigo,
            'cliente_id' => $this->cliente_id,
            'vendedor_id' => $this->vendedor_id,
            'orden_servicio_id' => $this->orden_servicio_id,
            'tipo_comprobante' => $this->tipo_comprobante,
            'tipo_comprobante_label' => $this->tipo_comprobante_label,
            'serie' => $this->serie,
            'numero' => (int) $this->numero,
            'numero_comprobante' => $this->numero_comprobante,
            'cliente_nombre' => $this->cliente_nombre,
            'cliente_documento' => $this->cliente_documento,
            'subtotal' => (float) $this->subtotal,
            'iva' => (float) $this->iva,
            'descuento' => (float) $this->descuento,
            'total' => (float) $this->total,
            'pagado' => $this->pagado,
            'saldo' => $this->saldo,
            'estado' => $this->estado,
            'estado_label' => $this->estado_label,
            'estado_color' => $this->estado_color,
            'fecha' => $this->fecha?->toDateString(),
            'fecha_label' => $this->fecha_label,
            'notas' => $this->notas,
            'cliente' => new ClienteResource($this->whenLoaded('cliente')),
            'vendedor' => $this->whenLoaded('vendedor', fn () => $this->vendedor ? [
                'id' => $this->vendedor->id,
                'name' => $this->vendedor->name,
            ] : null),
            'items' => $this->whenLoaded('items', fn () => $this->items->map(fn ($item): array => [
                'id' => $item->id,
                'producto_id' => $item->producto_id,
                'descripcion' => $item->descripcion,
                'cantidad' => (int) $item->cantidad,
                'precio_unitario' => (float) $item->precio_unitario,
                'subtotal' => (float) $item->subtotal,
            ])->all()),
            'pagos' => $this->whenLoaded('pagos', fn () => $this->pagos->map(fn ($pago): array => [
                'id' => $pago->id,
                'monto' => (float) $pago->monto,
                'metodo_pago' => $pago->metodo_pago,
                'metodo_pago_label' => $pago->metodo_pago_label ?? $pago->metodo_pago,
                'fecha' => $pago->fecha?->toDateString(),
                'referencia' => $pago->referencia,
                'notas' => $pago->notas,
                'usuario' => $pago->relationLoaded('user') ? $pago->user?->name : null,
            ])->all()),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
