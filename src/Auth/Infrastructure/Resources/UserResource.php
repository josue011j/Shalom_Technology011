<?php

namespace Src\Auth\Infrastructure\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Src\Auth\Infrastructure\Models\UserEloquentModel;

/**
 * @mixin UserEloquentModel
 */
class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'telefono' => $this->telefono,
            'role' => $this->role,
            'role_label' => $this->role()->label(),
            'activo' => (bool) $this->activo,
            'permissions' => $this->role()->permissions(),
        ];
    }
}
