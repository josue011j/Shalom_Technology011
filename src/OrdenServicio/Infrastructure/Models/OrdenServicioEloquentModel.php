<?php

namespace Src\OrdenServicio\Infrastructure\Models;

use Database\Factories\OrdenServicioFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Src\Auth\Infrastructure\Models\UserEloquentModel;
use Src\Cliente\Infrastructure\Models\ClienteEloquentModel;
use Src\Equipo\Infrastructure\Models\EquipoEloquentModel;
use Src\OrdenServicio\Domain\Enums\EstadoOrden;
use Src\Venta\Infrastructure\Models\VentaEloquentModel;

#[UseFactory(OrdenServicioFactory::class)]
class OrdenServicioEloquentModel extends Model
{
    /** @use HasFactory<OrdenServicioFactory> */
    use HasFactory;

    protected $table = 'ordenes_servicio';

    protected $fillable = [
        'codigo',
        'cliente_id',
        'equipo_id',
        'tecnico_id',
        'fecha_ingreso',
        'fecha_estimada',
        'falla_reportada',
        'diagnostico',
        'solucion',
        'costo_estimado',
        'costo_final',
        'estado',
        'observaciones',
    ];

    protected $appends = [
        'estado_label',
        'estado_color',
        'fecha_ingreso_label',
        'fecha_estimada_label',
        'equipo_descripcion',
        'costo_final_label',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fecha_ingreso' => 'date',
            'fecha_estimada' => 'date',
            'costo_estimado' => 'decimal:2',
            'costo_final' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::created(function (self $orden): void {
            if (blank($orden->codigo)) {
                $orden->forceFill([
                    'codigo' => 'OS-'.str_pad((string) $orden->getKey(), 6, '0', STR_PAD_LEFT),
                ])->saveQuietly();
            }
        });
    }

    public function getEstadoLabelAttribute(): string
    {
        return (EstadoOrden::tryFrom((string) $this->estado) ?? EstadoOrden::Recibido)->label();
    }

    public function getEstadoColorAttribute(): string
    {
        return (EstadoOrden::tryFrom((string) $this->estado) ?? EstadoOrden::Recibido)->color();
    }

    public function getFechaIngresoLabelAttribute(): string
    {
        return $this->fecha_ingreso?->format('d/m/Y') ?? '';
    }

    public function getFechaEstimadaLabelAttribute(): ?string
    {
        return $this->fecha_estimada?->format('d/m/Y');
    }

    public function getEquipoDescripcionAttribute(): string
    {
        return $this->equipo?->descripcion ?? '';
    }

    public function getCostoFinalLabelAttribute(): string
    {
        return $this->costo_final !== null ? 'Bs '.number_format((float) $this->costo_final, 2, '.', ',') : 'Sin definir';
    }

    public function scopeAbiertas(Builder $query): Builder
    {
        return $query->whereNotIn('estado', [EstadoOrden::Entregado->value, EstadoOrden::Cancelado->value]);
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(ClienteEloquentModel::class, 'cliente_id');
    }

    public function equipo(): BelongsTo
    {
        return $this->belongsTo(EquipoEloquentModel::class, 'equipo_id');
    }

    public function tecnico(): BelongsTo
    {
        return $this->belongsTo(UserEloquentModel::class, 'tecnico_id');
    }

    public function ventas(): HasMany
    {
        return $this->hasMany(VentaEloquentModel::class, 'orden_servicio_id');
    }
}
