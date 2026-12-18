<?php

namespace Src\Cliente\Infrastructure\Models;

use Database\Factories\ClienteFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Src\Equipo\Infrastructure\Models\EquipoEloquentModel;
use Src\OrdenServicio\Infrastructure\Models\OrdenServicioEloquentModel;
use Src\Venta\Infrastructure\Models\VentaEloquentModel;

#[UseFactory(ClienteFactory::class)]
class ClienteEloquentModel extends Model
{
    /** @use HasFactory<ClienteFactory> */
    use HasFactory, SoftDeletes;

    protected $table = 'clientes';

    protected $fillable = [
        'nombres',
        'apellidos',
        'tipo_documento',
        'numero_documento',
        'telefono',
        'email',
        'direccion',
        'notas',
        'activo',
    ];

    protected $appends = [
        'nombre_completo',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
        ];
    }

    public function getNombreCompletoAttribute(): string
    {
        return trim("{$this->nombres} {$this->apellidos}");
    }

    public function equipos(): HasMany
    {
        return $this->hasMany(EquipoEloquentModel::class, 'cliente_id');
    }

    public function ordenesServicio(): HasMany
    {
        return $this->hasMany(OrdenServicioEloquentModel::class, 'cliente_id');
    }

    public function ventas(): HasMany
    {
        return $this->hasMany(VentaEloquentModel::class, 'cliente_id');
    }
}
