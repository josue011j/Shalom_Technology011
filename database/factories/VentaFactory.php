<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Src\Auth\Domain\Enums\Role;
use Src\Auth\Infrastructure\Models\UserEloquentModel;
use Src\Cliente\Infrastructure\Models\ClienteEloquentModel;
use Src\Venta\Domain\Enums\EstadoVenta;
use Src\Venta\Domain\Enums\TipoComprobante;
use Src\Venta\Infrastructure\Models\VentaEloquentModel;

/**
 * @extends Factory<VentaEloquentModel>
 */
class VentaFactory extends Factory
{
    protected $model = VentaEloquentModel::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $total = (float) fake()->randomFloat(2, 50, 1500);
        $subtotal = round($total / 1.15, 2);
        $iva = round($total - $subtotal, 2);
        $tipo = TipoComprobante::Boleta;

        return [
            'codigo' => null,
            'cliente_id' => ClienteEloquentModel::factory(),
            'vendedor_id' => UserEloquentModel::factory()->state(['role' => Role::Vendedor->value]),
            'orden_servicio_id' => null,
            'tipo_comprobante' => $tipo->value,
            'serie' => $tipo->serie(),
            'numero' => fake()->unique()->numberBetween(1, 999999),
            'cliente_nombre' => fake()->name(),
            'cliente_documento' => (string) fake()->numberBetween(1000000, 9999999),
            'subtotal' => $subtotal,
            'iva' => $iva,
            'descuento' => 0,
            'total' => $total,
            'estado' => EstadoVenta::Pagada->value,
            'fecha' => now()->toDateString(),
            'notas' => null,
        ];
    }
}
