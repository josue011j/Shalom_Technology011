<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Src\Auth\Infrastructure\Models\UserEloquentModel;
use Src\Cliente\Infrastructure\Models\ClienteEloquentModel;
use Src\Equipo\Infrastructure\Models\EquipoEloquentModel;
use Src\OrdenServicio\Infrastructure\Models\OrdenServicioEloquentModel;
use Src\Producto\Infrastructure\Models\ProductoEloquentModel;
use Src\Venta\Domain\Enums\EstadoVenta;
use Src\Venta\Infrastructure\Models\VentaEloquentModel;
use Tests\TestCase;

class ApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_usuario_puede_iniciar_sesion_y_recibir_un_token(): void
    {
        $user = UserEloquentModel::factory()->vendedor()->create([
            'email' => 'vendedor@shalomtec.com',
            'password' => 'password',
        ]);

        $response = $this->postJson('/api/v1/login', [
            'email' => 'vendedor@shalomtec.com',
            'password' => 'password',
            'device_name' => 'test',
        ]);

        $response->assertOk()
            ->assertJsonPath('user.email', 'vendedor@shalomtec.com')
            ->assertJsonPath('user.role', 'vendedor')
            ->assertJsonStructure(['token', 'user' => ['id', 'name', 'permissions']]);

        $token = $response->json('token');

        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('user.id', $user->id);
    }

    public function test_iniciar_sesion_en_un_dispositivo_no_cierra_la_sesion_de_otro(): void
    {
        UserEloquentModel::factory()->vendedor()->create([
            'email' => 'vendedor@shalomtec.com',
            'password' => 'password',
        ]);

        $movil = $this->postJson('/api/v1/login', [
            'email' => 'vendedor@shalomtec.com',
            'password' => 'password',
            'device_name' => 'app-movil',
        ])->json('token');

        $escritorio = $this->postJson('/api/v1/login', [
            'email' => 'vendedor@shalomtec.com',
            'password' => 'password',
            'device_name' => 'escritorio-windows',
        ])->json('token');

        $this->withHeader('Authorization', "Bearer {$movil}")
            ->getJson('/api/v1/me')
            ->assertOk();

        $this->withHeader('Authorization', "Bearer {$escritorio}")
            ->getJson('/api/v1/me')
            ->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 2);
    }

    public function test_las_rutas_de_la_api_exigen_autenticacion(): void
    {
        $this->getJson('/api/v1/ordenes')->assertUnauthorized();
        $this->getJson('/api/v1/ventas')->assertUnauthorized();
    }

    public function test_el_login_rechaza_credenciales_invalidas(): void
    {
        UserEloquentModel::factory()->vendedor()->create([
            'email' => 'vendedor@shalomtec.com',
            'password' => 'password',
        ]);

        $this->postJson('/api/v1/login', [
            'email' => 'vendedor@shalomtec.com',
            'password' => 'incorrecta',
        ])->assertStatus(422)->assertJsonValidationErrors('email');
    }

    public function test_el_tecnico_consulta_ordenes_pero_no_ventas_ni_catalogo(): void
    {
        $tecnico = UserEloquentModel::factory()->tecnico()->create();
        $cliente = ClienteEloquentModel::factory()->create();
        $equipo = EquipoEloquentModel::factory()->create(['cliente_id' => $cliente->id]);

        $orden = OrdenServicioEloquentModel::factory()->create([
            'cliente_id' => $cliente->id,
            'equipo_id' => $equipo->id,
            'tecnico_id' => $tecnico->id,
        ]);

        $token = $tecnico->createToken('test')->plainTextToken;

        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/v1/ordenes')
            ->assertOk()
            ->assertJsonPath('data.0.codigo', $orden->codigo);

        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/v1/ventas')
            ->assertForbidden();

        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/v1/productos')
            ->assertForbidden();
    }

    public function test_el_tecnico_actualiza_el_estado_de_una_orden_desde_la_api(): void
    {
        $tecnico = UserEloquentModel::factory()->tecnico()->create();
        $cliente = ClienteEloquentModel::factory()->create();
        $equipo = EquipoEloquentModel::factory()->create(['cliente_id' => $cliente->id]);

        $orden = OrdenServicioEloquentModel::factory()->create([
            'cliente_id' => $cliente->id,
            'equipo_id' => $equipo->id,
            'tecnico_id' => $tecnico->id,
            'estado' => 'recibido',
        ]);

        $token = $tecnico->createToken('test')->plainTextToken;

        $this->withHeader('Authorization', "Bearer {$token}")
            ->patchJson("/api/v1/ordenes/{$orden->id}/estado", ['estado' => 'en_reparacion'])
            ->assertOk()
            ->assertJsonPath('data.estado', 'en_reparacion');

        $this->withHeader('Authorization', "Bearer {$token}")
            ->patchJson("/api/v1/ordenes/{$orden->id}/diagnostico", [
                'diagnostico' => 'Pantalla dañada',
                'costo_final' => 250,
            ])
            ->assertOk()
            ->assertJsonPath('data.costo_final', 250);
    }

    public function test_el_vendedor_registra_una_venta_y_un_cobro_desde_la_api(): void
    {
        $vendedor = UserEloquentModel::factory()->vendedor()->create();
        $cliente = ClienteEloquentModel::factory()->create();
        $producto = ProductoEloquentModel::factory()->create(['precio' => 115, 'stock' => 10]);

        $token = $vendedor->createToken('test')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/ventas', [
                'cliente_id' => $cliente->id,
                'tipo_comprobante' => 'boleta',
                'items' => [
                    ['producto_id' => $producto->id, 'cantidad' => 2, 'precio_unitario' => 115],
                ],
                'monto_pagado' => 100,
                'metodo_pago' => 'efectivo',
                'fecha' => now()->toDateString(),
            ]);

        $response->assertCreated()
            ->assertJsonPath('data.total', 230)
            ->assertJsonPath('data.estado', 'pendiente');

        $venta = VentaEloquentModel::query()->firstOrFail();

        $this->assertSame(8, $producto->fresh()->stock);
        $this->assertSame(130.0, $venta->saldo);

        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson("/api/v1/ventas/{$venta->id}/pagos", [
                'monto' => 130,
                'metodo_pago' => 'transferencia',
                'fecha' => now()->toDateString(),
            ])
            ->assertOk()
            ->assertJsonPath('data.estado', EstadoVenta::Pagada->value)
            ->assertJsonPath('data.saldo', 0);
    }

    public function test_el_dashboard_del_vendedor_y_el_bloqueo_de_reportes(): void
    {
        $vendedor = UserEloquentModel::factory()->vendedor()->create();
        $token = $vendedor->createToken('test')->plainTextToken;

        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/v1/dashboard')
            ->assertOk()
            ->assertJsonPath('role', 'vendedor');

        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/v1/reportes')
            ->assertForbidden();
    }

    public function test_el_dueno_puede_ver_los_reportes_desde_la_api(): void
    {
        $dueno = UserEloquentModel::factory()->dueno()->create();
        $token = $dueno->createToken('test')->plainTextToken;

        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/v1/reportes')
            ->assertOk()
            ->assertJsonStructure(['summary', 'chart', 'top_productos', 'vendedores']);
    }
}
