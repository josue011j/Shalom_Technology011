<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Src\Cliente\Infrastructure\Models\ClienteEloquentModel;

/**
 * @extends Factory<ClienteEloquentModel>
 */
class ClienteFactory extends Factory
{
    protected $model = ClienteEloquentModel::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nombres' => fake()->firstName(),
            'apellidos' => fake()->lastName().' '.fake()->lastName(),
            'tipo_documento' => 'CI',
            'numero_documento' => (string) fake()->unique()->numberBetween(1000000, 9999999),
            'telefono' => '7'.fake()->numerify('#######'),
            'email' => fake()->safeEmail(),
            'direccion' => fake()->streetAddress().', Santa Cruz',
            'notas' => null,
            'activo' => true,
        ];
    }

    public function inactivo(): static
    {
        return $this->state(fn (): array => ['activo' => false]);
    }
}
