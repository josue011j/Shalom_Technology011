<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Src\Auth\Infrastructure\Models\UserEloquentModel;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_programador_puede_gestionar_usuarios(): void
    {
        $programador = UserEloquentModel::factory()->programador()->create();

        $this->actingAs($programador)->get('/usuarios')->assertOk();
        $this->actingAs($programador)->get('/usuarios/crear')->assertOk();
    }

    public function test_dueno_tiene_acceso_operativo_pero_no_gestiona_usuarios(): void
    {
        $dueno = UserEloquentModel::factory()->dueno()->create();

        $this->actingAs($dueno)->get('/reportes')->assertOk();
        $this->actingAs($dueno)->get('/productos')->assertOk();
        $this->actingAs($dueno)->get('/usuarios')->assertForbidden();
    }

    public function test_vendedor_accede_a_ventas_y_catalogo_pero_no_gestiona_ordenes(): void
    {
        $vendedor = UserEloquentModel::factory()->vendedor()->create();

        $this->actingAs($vendedor)->get('/ventas')->assertOk();
        $this->actingAs($vendedor)->get('/ventas/nueva')->assertOk();
        $this->actingAs($vendedor)->get('/productos')->assertOk();
        $this->actingAs($vendedor)->get('/ordenes/crear')->assertForbidden();
        $this->actingAs($vendedor)->get('/reportes')->assertForbidden();
    }

    public function test_tecnico_accede_a_ordenes_y_clientes_pero_no_a_ventas(): void
    {
        $tecnico = UserEloquentModel::factory()->tecnico()->create();

        $this->actingAs($tecnico)->get('/ordenes')->assertOk();
        $this->actingAs($tecnico)->get('/ordenes/crear')->assertOk();
        $this->actingAs($tecnico)->get('/clientes')->assertOk();
        $this->actingAs($tecnico)->get('/ventas')->assertForbidden();
        $this->actingAs($tecnico)->get('/productos')->assertForbidden();
    }
}
