<?php

namespace Src\Producto\Infrastructure\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Src\Producto\Infrastructure\Models\ProductoEloquentModel;

/**
 * @mixin ProductoEloquentModel
 */
class ProductoResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'codigo' => $this->codigo,
            'nombre' => $this->nombre,
            'nombre_completo' => $this->nombre_completo,
            'categoria' => $this->categoria,
            'categoria_label' => $this->categoria_label,
            'marca' => $this->marca,
            'modelo' => $this->modelo,
            'descripcion' => $this->descripcion,
            'precio' => (float) $this->precio,
            'stock' => (int) $this->stock,
            'stock_minimo' => (int) $this->stock_minimo,
            'stock_bajo' => $this->stock_bajo,
            'activo' => (bool) $this->activo,
        ];
    }
}
