<?php

namespace Src\Producto\Infrastructure\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Src\Producto\Domain\Enums\CategoriaProducto;

class StoreProductoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canDo('manageCatalog') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'codigo' => ['nullable', 'string', 'max:30', 'unique:productos,codigo'],
            'nombre' => ['required', 'string', 'max:150'],
            'categoria' => ['required', Rule::enum(CategoriaProducto::class)],
            'marca' => ['nullable', 'string', 'max:80'],
            'modelo' => ['nullable', 'string', 'max:120'],
            'descripcion' => ['nullable', 'string', 'max:500'],
            'precio' => ['required', 'numeric', 'min:0', 'max:999999'],
            'stock' => ['required', 'integer', 'min:0', 'max:99999'],
            'stock_minimo' => ['required', 'integer', 'min:0', 'max:99999'],
            'activo' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nombre.required' => 'Ingresa el nombre del producto.',
            'precio.required' => 'Ingresa el precio de venta.',
            'stock.required' => 'Indica el stock disponible.',
        ];
    }
}
