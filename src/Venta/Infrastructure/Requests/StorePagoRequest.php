<?php

namespace Src\Venta\Infrastructure\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Src\Venta\Domain\Enums\MetodoPago;

class StorePagoRequest extends FormRequest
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
            'monto' => ['required', 'numeric', 'min:0.01', 'max:999999'],
            'metodo_pago' => ['required', Rule::enum(MetodoPago::class)],
            'fecha' => ['required', 'date', 'before_or_equal:today'],
            'referencia' => ['nullable', 'string', 'max:100'],
            'notas' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'monto.required' => 'Ingresa el monto del cobro.',
            'monto.min' => 'El monto debe ser mayor a cero.',
            'metodo_pago.required' => 'Selecciona el método de pago.',
            'fecha.required' => 'Indica la fecha del cobro.',
        ];
    }
}
