<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Src\Cliente\Infrastructure\Models\ClienteEloquentModel;
use Src\Equipo\Infrastructure\Models\EquipoEloquentModel;
use Src\OrdenServicio\Domain\Enums\EstadoOrden;
use Src\OrdenServicio\Infrastructure\Models\OrdenServicioEloquentModel;

/**
 * @extends Factory<OrdenServicioEloquentModel>
 */
class OrdenServicioFactory extends Factory
{
    protected $model = OrdenServicioEloquentModel::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'codigo' => null,
            'cliente_id' => ClienteEloquentModel::factory(),
            'equipo_id' => EquipoEloquentModel::factory(),
            'tecnico_id' => null,
            'fecha_ingreso' => now()->toDateString(),
            'fecha_estimada' => now()->addDays(3)->toDateString(),
            'falla_reportada' => 'El equipo no enciende.',
            'diagnostico' => 'Falla en la placa de carga.',
            'solucion' => null,
            'costo_estimado' => 150,
            'costo_final' => null,
            'estado' => EstadoOrden::Recibido->value,
            'observaciones' => null,
        ];
    }

    public function presupuestada(): static
    {
        return $this->state(fn (): array => [
            'estado' => EstadoOrden::Presupuestado->value,
            'costo_estimado' => 250,
        ]);
    }

    public function reparada(): static
    {
        return $this->state(fn (): array => [
            'estado' => EstadoOrden::Reparado->value,
            'diagnostico' => 'Batería agotada.',
            'solucion' => 'Se reemplazó la batería.',
            'costo_estimado' => 250,
            'costo_final' => 250,
        ]);
    }
}
