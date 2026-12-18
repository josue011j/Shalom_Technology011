<?php

namespace Src\OrdenServicio\Infrastructure\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Src\Cliente\Infrastructure\Resources\ClienteResource;
use Src\Equipo\Infrastructure\Resources\EquipoResource;
use Src\OrdenServicio\Infrastructure\Models\OrdenServicioEloquentModel;
use Src\Venta\Infrastructure\Resources\VentaResource;

/**
 * @mixin OrdenServicioEloquentModel
 */
class OrdenServicioResource extends JsonResource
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
            'equipo_id' => $this->equipo_id,
            'tecnico_id' => $this->tecnico_id,
            'fecha_ingreso' => $this->fecha_ingreso?->toDateString(),
            'fecha_estimada' => $this->fecha_estimada?->toDateString(),
            'fecha_ingreso_label' => $this->fecha_ingreso_label,
            'fecha_estimada_label' => $this->fecha_estimada_label,
            'falla_reportada' => $this->falla_reportada,
            'diagnostico' => $this->diagnostico,
            'solucion' => $this->solucion,
            'costo_estimado' => $this->costo_estimado !== null ? (float) $this->costo_estimado : null,
            'costo_final' => $this->costo_final !== null ? (float) $this->costo_final : null,
            'costo_final_label' => $this->costo_final_label,
            'estado' => $this->estado,
            'estado_label' => $this->estado_label,
            'estado_color' => $this->estado_color,
            'observaciones' => $this->observaciones,
            'cliente' => new ClienteResource($this->whenLoaded('cliente')),
            'equipo' => new EquipoResource($this->whenLoaded('equipo')),
            'tecnico' => $this->whenLoaded('tecnico', fn () => $this->tecnico ? [
                'id' => $this->tecnico->id,
                'name' => $this->tecnico->name,
            ] : null),
            'ventas' => VentaResource::collection($this->whenLoaded('ventas')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
