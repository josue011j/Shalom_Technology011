<?php

namespace Src\Venta\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Src\Auth\Infrastructure\Models\UserEloquentModel;
use Src\Venta\Domain\Enums\MetodoPago;

class PagoEloquentModel extends Model
{
    protected $table = 'pagos';

    protected $fillable = [
        'venta_id',
        'user_id',
        'monto',
        'metodo_pago',
        'fecha',
        'referencia',
        'notas',
    ];

    protected $appends = [
        'metodo_pago_label',
        'fecha_label',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'monto' => 'decimal:2',
        ];
    }

    public function getMetodoPagoLabelAttribute(): string
    {
        return (MetodoPago::tryFrom((string) $this->metodo_pago) ?? MetodoPago::Efectivo)->label();
    }

    public function getFechaLabelAttribute(): string
    {
        return $this->fecha?->format('d/m/Y') ?? '';
    }

    public function venta(): BelongsTo
    {
        return $this->belongsTo(VentaEloquentModel::class, 'venta_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(UserEloquentModel::class, 'user_id');
    }
}
