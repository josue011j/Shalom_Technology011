<?php

namespace Src\Producto\Infrastructure\Models;

use Database\Factories\ProductoFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Src\Producto\Domain\Enums\CategoriaProducto;
use Src\Venta\Infrastructure\Models\VentaItemEloquentModel;

#[UseFactory(ProductoFactory::class)]
class ProductoEloquentModel extends Model
{
    /** @use HasFactory<ProductoFactory> */
    use HasFactory;

    protected $table = 'productos';

    protected $fillable = [
        'codigo',
        'nombre',
        'categoria',
        'marca',
        'modelo',
        'descripcion',
        'precio',
        'stock',
        'stock_minimo',
        'activo',
    ];

    protected $appends = [
        'categoria_label',
        'nombre_completo',
        'stock_bajo',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'precio' => 'decimal:2',
            'stock' => 'integer',
            'stock_minimo' => 'integer',
            'activo' => 'boolean',
        ];
    }

    public function getCategoriaLabelAttribute(): string
    {
        return (CategoriaProducto::tryFrom((string) $this->categoria) ?? CategoriaProducto::Otro)->label();
    }

    public function getNombreCompletoAttribute(): string
    {
        return trim("{$this->marca} {$this->nombre}");
    }

    public function getStockBajoAttribute(): bool
    {
        return $this->stock <= $this->stock_minimo;
    }

    public function scopeActivos(Builder $query): Builder
    {
        return $query->where('activo', true);
    }

    public function scopeConStock(Builder $query): Builder
    {
        return $query->where('stock', '>', 0);
    }

    public function ventaItems(): HasMany
    {
        return $this->hasMany(VentaItemEloquentModel::class, 'producto_id');
    }
}
