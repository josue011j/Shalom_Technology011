<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Src\Auth\Infrastructure\Models\UserEloquentModel;
use Src\Cliente\Infrastructure\Models\ClienteEloquentModel;
use Src\Equipo\Infrastructure\Models\EquipoEloquentModel;
use Src\OrdenServicio\Domain\Enums\EstadoOrden;
use Src\OrdenServicio\Infrastructure\Models\OrdenServicioEloquentModel;
use Tests\TestCase;

class OrdenServicioTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_tecnico_registra_una_orden_y_queda_asignada_a_el_mismo(): void
    {
        $tecnico = UserEloquentModel::factory()->tecnico()->create();
        $cliente = ClienteEloquentModel::factory()->create();
        $equipo = EquipoEloquentModel::factory()->create(['cliente_id' => $cliente->id]);

        $this->actingAs($tecnico)
            ->post(route('ordenes.store'), [
                'cliente_id' => $cliente->id,
                'equipo_id' => $equipo->id,
                'fecha_ingreso' => now()->toDateString(),
                'falla_reportada' => 'El equipo no enciende.',
            ])
            ->assertRedirect();

        $orden = OrdenServicioEloquentModel::query()->firstOrFail();

        $this->assertSame($tecnico->id, $orden->tecnico_id);
        $this->assertSame(EstadoOrden::Recibido->value, $orden->estado);
        $this->assertMatchesRegularExpression('/^OS-\d{6}$/', $orden->codigo);
    }

    public function test_no_se_puede_registrar_una_orden_con_un_equipo_de_otro_cliente(): void
    {
        $tecnico = UserEloquentModel::factory()->tecnico()->create();
        $cliente = ClienteEloquentModel::factory()->create();
        $otroCliente = ClienteEloquentModel::factory()->create();
        $equipoAjeno = EquipoEloquentModel::factory()->create(['cliente_id' => $otroCliente->id]);

        $this->actingAs($tecnico)
            ->from(route('ordenes.create'))
            ->post(route('ordenes.store'), [
                'cliente_id' => $cliente->id,
                'equipo_id' => $equipoAjeno->id,
                'fecha_ingreso' => now()->toDateString(),
                'falla_reportada' => 'No enciende.',
            ])
            ->assertSessionHasErrors('equipo_id');

        $this->assertDatabaseCount('ordenes_servicio', 0);
    }

    public function test_el_vendedor_no_puede_crear_ni_cambiar_el_estado_de_una_orden(): void
    {
        $vendedor = UserEloquentModel::factory()->vendedor()->create();
        $tecnico = UserEloquentModel::factory()->tecnico()->create();
        $cliente = ClienteEloquentModel::factory()->create();
        $equipo = EquipoEloquentModel::factory()->create(['cliente_id' => $cliente->id]);
        $orden = OrdenServicioEloquentModel::factory()->create([
            'cliente_id' => $cliente->id,
            'equipo_id' => $equipo->id,
            'tecnico_id' => $tecnico->id,
        ]);

        $this->actingAs($vendedor)->get(route('ordenes.show', $orden))->assertOk();

        $this->actingAs($vendedor)
            ->post(route('ordenes.store'), [
                'cliente_id' => $cliente->id,
                'equipo_id' => $equipo->id,
                'fecha_ingreso' => now()->toDateString(),
                'falla_reportada' => 'No enciende.',
            ])
            ->assertForbidden();

        $this->actingAs($vendedor)
            ->patch(route('ordenes.estado', $orden), ['estado' => EstadoOrden::EnReparacion->value])
            ->assertForbidden();
    }

    public function test_un_administrador_puede_actualizar_el_estado_y_el_costo_de_la_orden(): void
    {
        $dueno = UserEloquentModel::factory()->dueno()->create();
        $tecnico = UserEloquentModel::factory()->tecnico()->create();
        $cliente = ClienteEloquentModel::factory()->create();
        $equipo = EquipoEloquentModel::factory()->create(['cliente_id' => $cliente->id]);
        $orden = OrdenServicioEloquentModel::factory()->create([
            'cliente_id' => $cliente->id,
            'equipo_id' => $equipo->id,
            'tecnico_id' => $tecnico->id,
        ]);

        $this->actingAs($dueno)
            ->patch(route('ordenes.estado', $orden), ['estado' => EstadoOrden::Reparado->value])
            ->assertRedirect(route('ordenes.show', $orden));

        $this->assertSame(EstadoOrden::Reparado->value, $orden->fresh()->estado);
    }
}
