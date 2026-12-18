<?php

namespace Src\Cliente\Infrastructure\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Src\Cliente\Infrastructure\Models\ClienteEloquentModel;
use Src\Equipo\Infrastructure\Resources\EquipoResource;
use Src\OrdenServicio\Infrastructure\Resources\OrdenServicioResource;
use Src\Venta\Infrastructure\Resources\VentaResource;

/**
 * @mixin ClienteEloquentModel
 */
class ClienteResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nombres' => $this->nombres,
            'apellidos' => $this->apellidos,
            'nombre_completo' => $this->nombre_completo,
            'tipo_documento' => $this->tipo_documento,
            'numero_documento' => $this->numero_documento,
            'telefono' => $this->telefono,
            'email' => $this->email,
            'direccion' => $this->direccion,
            'notas' => $this->notas,
            'activo' => (bool) $this->activo,
            'equipos_count' => $this->whenCounted('equipos'),
            'ordenes_count' => $this->whenCounted('ordenesServicio'),
            'equipos' => EquipoResource::collection($this->whenLoaded('equipos')),
            'ordenes' => OrdenServicioResource::collection($this->whenLoaded('ordenesServicio')),
            'ventas' => VentaResource::collection($this->whenLoaded('ventas')),
        ];
    }
}
