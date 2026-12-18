<?php

namespace Src\OrdenServicio\Infrastructure\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Src\OrdenServicio\Domain\Enums\EstadoOrden;

class StoreOrdenServicioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canDo('manageOrders') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'cliente_id' => ['required', 'exists:clientes,id'],
            'equipo_id' => ['required', 'exists:equipos,id'],
            'tecnico_id' => ['nullable', 'exists:users,id'],
            'fecha_ingreso' => ['required', 'date', 'before_or_equal:today'],
            'fecha_estimada' => ['nullable', 'date', 'after_or_equal:fecha_ingreso'],
            'falla_reportada' => ['required', 'string', 'max:2000'],
            'diagnostico' => ['nullable', 'string', 'max:2000'],
            'solucion' => ['nullable', 'string', 'max:2000'],
            'costo_estimado' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'costo_final' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'estado' => ['nullable', Rule::enum(EstadoOrden::class)],
            'observaciones' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'cliente_id.required' => 'Selecciona el cliente.',
            'equipo_id.required' => 'Selecciona el equipo a reparar.',
            'falla_reportada.required' => 'Describe la falla reportada por el cliente.',
            'fecha_ingreso.required' => 'Indica la fecha de ingreso.',
        ];
    }
}
