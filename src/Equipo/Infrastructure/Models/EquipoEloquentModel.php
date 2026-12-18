<?php

namespace Src\Equipo\Infrastructure\Models;

use Database\Factories\EquipoFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Src\Cliente\Infrastructure\Models\ClienteEloquentModel;
use Src\Equipo\Domain\Enums\TipoEquipo;
use Src\OrdenServicio\Infrastructure\Models\OrdenServicioEloquentModel;

#[UseFactory(EquipoFactory::class)]
class EquipoEloquentModel extends Model
{
    /** @use HasFactory<EquipoFactory> */
    use HasFactory;

    protected $table = 'equipos';

    protected $fillable = [
        'cliente_id',
        'tipo',
        'marca',
        'modelo',
        'numero_serie',
        'color',
        'accesorios',
        'observaciones',
        'activo',
    ];

    protected $appends = [
        'tipo_label',
        'descripcion',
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

    public function getTipoLabelAttribute(): string
    {
        return (TipoEquipo::tryFrom((string) $this->tipo) ?? TipoEquipo::Otro)->label();
    }

    public function getDescripcionAttribute(): string
    {
        return trim("{$this->tipo_label} {$this->marca} {$this->modelo}");
    }

    public function scopeActivos(Builder $query): Builder
    {
        return $query->where('activo', true);
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(ClienteEloquentModel::class, 'cliente_id');
    }

    public function ordenesServicio(): HasMany
    {
        return $this->hasMany(OrdenServicioEloquentModel::class, 'equipo_id');
    }
}
