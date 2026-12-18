<?php

namespace Src\Cliente\Infrastructure\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Src\Cliente\Infrastructure\Models\ClienteEloquentModel;

class UpdateClienteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canDo('editClients') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var ClienteEloquentModel $cliente */
        $cliente = $this->route('cliente');

        return [
            'nombres' => ['required', 'string', 'max:120'],
            'apellidos' => ['required', 'string', 'max:120'],
            'tipo_documento' => ['required', 'in:CI,NIT,Pasaporte'],
            'numero_documento' => [
                'required',
                'string',
                'max:30',
                Rule::unique('clientes', 'numero_documento')->ignore($cliente->id),
            ],
            'telefono' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'string', 'email', 'max:150'],
            'direccion' => ['nullable', 'string', 'max:200'],
            'notas' => ['nullable', 'string', 'max:500'],
            'activo' => ['boolean'],
        ];
    }
}
