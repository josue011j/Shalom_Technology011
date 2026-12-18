<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Src\Cliente\Infrastructure\Models\ClienteEloquentModel;
use Src\Equipo\Domain\Enums\TipoEquipo;
use Src\Equipo\Infrastructure\Models\EquipoEloquentModel;

/**
 * @extends Factory<EquipoEloquentModel>
 */
class EquipoFactory extends Factory
{
    protected $model = EquipoEloquentModel::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'cliente_id' => ClienteEloquentModel::factory(),
            'tipo' => fake()->randomElement([TipoEquipo::Celular->value, TipoEquipo::Computadora->value]),
            'marca' => fake()->randomElement(['Samsung', 'Apple', 'Xiaomi', 'HP', 'Lenovo', 'Dell']),
            'modelo' => strtoupper(fake()->bothify('??-####')),
            'numero_serie' => strtoupper(fake()->bothify('SN-########')),
            'color' => fake()->randomElement(['Negro', 'Blanco', 'Gris', 'Azul']),
            'accesorios' => 'Cargador',
            'observaciones' => null,
            'activo' => true,
        ];
    }

    public function celular(): static
    {
        return $this->state(fn (): array => ['tipo' => TipoEquipo::Celular->value]);
    }

    public function computadora(): static
    {
        return $this->state(fn (): array => ['tipo' => TipoEquipo::Computadora->value]);
    }
}
