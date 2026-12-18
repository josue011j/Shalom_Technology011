<?php

namespace Src\Equipo\Infrastructure\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Src\Equipo\Domain\Enums\TipoEquipo;

class StoreEquipoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canDo('manageEquipment') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'cliente_id' => ['required', 'exists:clientes,id'],
            'tipo' => ['required', Rule::enum(TipoEquipo::class)],
            'marca' => ['required', 'string', 'max:80'],
            'modelo' => ['required', 'string', 'max:120'],
            'numero_serie' => ['nullable', 'string', 'max:80'],
            'color' => ['nullable', 'string', 'max:50'],
            'accesorios' => ['nullable', 'string', 'max:300'],
            'observaciones' => ['nullable', 'string', 'max:500'],
            'activo' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'cliente_id.required' => 'Selecciona el cliente dueño del equipo.',
            'marca.required' => 'Ingresa la marca del equipo.',
            'modelo.required' => 'Ingresa el modelo del equipo.',
        ];
    }
}
