<?php

namespace Src\Venta\Infrastructure\Models;

use Database\Factories\VentaFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Src\Auth\Infrastructure\Models\UserEloquentModel;
use Src\Cliente\Infrastructure\Models\ClienteEloquentModel;
use Src\OrdenServicio\Infrastructure\Models\OrdenServicioEloquentModel;
use Src\Venta\Domain\Enums\EstadoVenta;
use Src\Venta\Domain\Enums\TipoComprobante;

#[UseFactory(VentaFactory::class)]
class VentaEloquentModel extends Model
{
    /** @use HasFactory<VentaFactory> */
    use HasFactory;

    protected $table = 'ventas';

    protected $fillable = [
        'codigo',
        'cliente_id',
        'vendedor_id',
        'orden_servicio_id',
        'tipo_comprobante',
        'serie',
        'numero',
        'cliente_nombre',
        'cliente_documento',
        'subtotal',
        'iva',
        'descuento',
        'total',
        'estado',
        'fecha',
        'notas',
    ];

    protected $appends = [
        'estado_label',
        'estado_color',
        'tipo_comprobante_label',
        'numero_comprobante',
        'fecha_label',
        'pagado',
        'saldo',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'numero' => 'integer',
            'subtotal' => 'decimal:2',
            'iva' => 'decimal:2',
            'descuento' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::created(function (self $venta): void {
            if (blank($venta->codigo)) {
                $venta->forceFill([
                    'codigo' => 'V-'.str_pad((string) $venta->getKey(), 6, '0', STR_PAD_LEFT),
                ])->saveQuietly();
            }
        });
    }

    public function getEstadoLabelAttribute(): string
    {
        return (EstadoVenta::tryFrom((string) $this->estado) ?? EstadoVenta::Pendiente)->label();
    }

    public function getEstadoColorAttribute(): string
    {
        return (EstadoVenta::tryFrom((string) $this->estado) ?? EstadoVenta::Pendiente)->color();
    }

    public function getTipoComprobanteLabelAttribute(): string
    {
        return (TipoComprobante::tryFrom((string) $this->tipo_comprobante) ?? TipoComprobante::Boleta)->label();
    }

    public function getNumeroComprobanteAttribute(): string
    {
        return $this->serie.'-'.str_pad((string) $this->numero, 6, '0', STR_PAD_LEFT);
    }

    public function getFechaLabelAttribute(): string
    {
        return $this->fecha?->format('d/m/Y') ?? '';
    }

    public function getPagadoAttribute(): float
    {
        if ($this->relationLoaded('pagos')) {
            return round((float) $this->pagos->sum('monto'), 2);
        }

        if (array_key_exists('total_pagado', $this->attributes)) {
            return round((float) ($this->attributes['total_pagado'] ?? 0), 2);
        }

        return round((float) $this->pagos()->sum('monto'), 2);
    }

    public function getSaldoAttribute(): float
    {
        return max(0, round((float) $this->total - $this->pagado, 2));
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(ClienteEloquentModel::class, 'cliente_id');
    }

    public function vendedor(): BelongsTo
    {
        return $this->belongsTo(UserEloquentModel::class, 'vendedor_id');
    }

    public function ordenServicio(): BelongsTo
    {
        return $this->belongsTo(OrdenServicioEloquentModel::class, 'orden_servicio_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(VentaItemEloquentModel::class, 'venta_id');
    }

    public function pagos(): HasMany
    {
        return $this->hasMany(PagoEloquentModel::class, 'venta_id');
    }
}
