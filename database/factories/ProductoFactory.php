<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Src\Producto\Domain\Enums\CategoriaProducto;
use Src\Producto\Infrastructure\Models\ProductoEloquentModel;

/**
 * @extends Factory<ProductoEloquentModel>
 */
class ProductoFactory extends Factory
{
    protected $model = ProductoEloquentModel::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'codigo' => strtoupper(fake()->unique()->bothify('P-####')),
            'nombre' => fake()->randomElement([
                'Pantalla OLED',
                'Batería de reemplazo',
                'Cargador rápido',
                'Teclado mecánico',
                'Memoria RAM 8GB',
                'Cable USB-C',
            ]),
            'categoria' => fake()->randomElement([
                CategoriaProducto::Repuesto->value,
                CategoriaProducto::Accesorio->value,
            ]),
            'marca' => fake()->randomElement(['Samsung', 'Apple', 'Genérico', 'Kingston', 'Logitech']),
            'modelo' => strtoupper(fake()->bothify('??-###')),
            'descripcion' => fake()->sentence(),
            'precio' => fake()->randomFloat(2, 30, 1200),
            'stock' => fake()->numberBetween(0, 25),
            'stock_minimo' => 2,
            'activo' => true,
        ];
    }

    public function sinStock(): static
    {
        return $this->state(fn (): array => ['stock' => 0]);
    }
}
