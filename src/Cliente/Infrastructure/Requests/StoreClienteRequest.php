<?php

namespace Src\Cliente\Infrastructure\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreClienteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canDo('createClients') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nombres' => ['required', 'string', 'max:120'],
            'apellidos' => ['required', 'string', 'max:120'],
            'tipo_documento' => ['required', 'in:CI,NIT,Pasaporte'],
            'numero_documento' => ['required', 'string', 'max:30', 'unique:clientes,numero_documento'],
            'telefono' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'string', 'email', 'max:150'],
            'direccion' => ['nullable', 'string', 'max:200'],
            'notas' => ['nullable', 'string', 'max:500'],
            'activo' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nombres.required' => 'Ingresa los nombres del cliente.',
            'apellidos.required' => 'Ingresa los apellidos del cliente.',
            'numero_documento.required' => 'Ingresa el CI, NIT o pasaporte.',
            'numero_documento.unique' => 'Ya existe un cliente con ese documento.',
        ];
    }
}
