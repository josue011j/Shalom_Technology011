<?php

namespace Src\Venta\Infrastructure\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Src\Venta\Domain\Enums\MetodoPago;
use Src\Venta\Domain\Enums\TipoComprobante;

class StoreVentaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canDo('manageSales') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'cliente_id' => ['required', 'exists:clientes,id'],
            'orden_servicio_id' => ['nullable', 'exists:ordenes_servicio,id'],
            'tipo_comprobante' => ['required', Rule::enum(TipoComprobante::class)],
            'cliente_nombre' => ['nullable', 'string', 'max:200'],
            'cliente_documento' => ['nullable', 'string', 'max:30'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.producto_id' => ['nullable', 'integer', 'exists:productos,id'],
            'items.*.descripcion' => ['nullable', 'string', 'max:200'],
            'items.*.cantidad' => ['required', 'integer', 'min:1', 'max:9999'],
            'items.*.precio_unitario' => ['required', 'numeric', 'min:0', 'max:999999'],
            'descuento' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'monto_pagado' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'metodo_pago' => ['required', Rule::enum(MetodoPago::class)],
            'fecha' => ['required', 'date', 'before_or_equal:today'],
            'notas' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'cliente_id.required' => 'Selecciona el cliente.',
            'tipo_comprobante.required' => 'Selecciona el tipo de comprobante.',
            'items.required' => 'Agrega al menos un producto o servicio a la venta.',
            'items.min' => 'Agrega al menos un producto o servicio a la venta.',
            'metodo_pago.required' => 'Selecciona el método de pago.',
            'fecha.required' => 'Indica la fecha de la venta.',
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->input('tipo_comprobante') === TipoComprobante::Factura->value && blank($this->input('cliente_documento'))) {
                    $validator->errors()->add('cliente_documento', 'Para emitir una factura debes registrar el NIT o CI del cliente.');
                }

                foreach ((array) $this->input('items', []) as $index => $item) {
                    if (blank($item['producto_id'] ?? null) && blank($item['descripcion'] ?? null)) {
                        $validator->errors()->add(
                            "items.{$index}.descripcion",
                            'Describe el producto o servicio de la línea.',
                        );
                    }
                }
            },
        ];
    }
}
