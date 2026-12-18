<?php

namespace Src\Equipo\Infrastructure\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Src\Cliente\Infrastructure\Resources\ClienteResource;
use Src\Equipo\Infrastructure\Models\EquipoEloquentModel;

/**
 * @mixin EquipoEloquentModel
 */
class EquipoResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'cliente_id' => $this->cliente_id,
            'tipo' => $this->tipo,
            'tipo_label' => $this->tipo_label,
            'marca' => $this->marca,
            'modelo' => $this->modelo,
            'numero_serie' => $this->numero_serie,
            'color' => $this->color,
            'accesorios' => $this->accesorios,
            'observaciones' => $this->observaciones,
            'descripcion' => $this->descripcion,
            'activo' => (bool) $this->activo,
            'ordenes_count' => $this->whenCounted('ordenesServicio'),
            'cliente' => new ClienteResource($this->whenLoaded('cliente')),
        ];
    }
}
