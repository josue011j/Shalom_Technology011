<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Src\Auth\Infrastructure\Models\UserEloquentModel;
use Src\Cliente\Infrastructure\Models\ClienteEloquentModel;
use Src\Producto\Infrastructure\Models\ProductoEloquentModel;
use Src\Venta\Domain\Enums\EstadoVenta;
use Src\Venta\Infrastructure\Models\VentaEloquentModel;
use Tests\TestCase;

class VentaFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_venta_calcula_el_iva_incluido_descuenta_stock_y_genera_correlativo(): void
    {
        $vendedor = UserEloquentModel::factory()->vendedor()->create();
        $cliente = ClienteEloquentModel::factory()->create();
        $producto = ProductoEloquentModel::factory()->create(['precio' => 115, 'stock' => 10]);

        $this->actingAs($vendedor)
            ->post(route('ventas.store'), [
                'cliente_id' => $cliente->id,
                'tipo_comprobante' => 'boleta',
                'items' => [
                    ['producto_id' => $producto->id, 'cantidad' => 2, 'precio_unitario' => 115],
                ],
                'descuento' => 0,
                'monto_pagado' => 230,
                'metodo_pago' => 'efectivo',
                'fecha' => now()->toDateString(),
            ])
            ->assertRedirect();

        $venta = VentaEloquentModel::query()->firstOrFail();

        $this->assertSame('B001', $venta->serie);
        $this->assertSame(1, $venta->numero);
        $this->assertSame('200.00', $venta->subtotal);
        $this->assertSame('30.00', $venta->iva);
        $this->assertSame('230.00', $venta->total);
        $this->assertSame(EstadoVenta::Pagada->value, $venta->estado);
        $this->assertSame(8, $producto->fresh()->stock);

        $this->actingAs($vendedor)
            ->post(route('ventas.store'), [
                'cliente_id' => $cliente->id,
                'tipo_comprobante' => 'boleta',
                'items' => [
                    ['producto_id' => $producto->id, 'cantidad' => 1, 'precio_unitario' => 115],
                ],
                'monto_pagado' => 115,
                'metodo_pago' => 'efectivo',
                'fecha' => now()->toDateString(),
            ])
            ->assertRedirect();

        $segunda = VentaEloquentModel::query()->latest('id')->firstOrFail();

        $this->assertSame(2, $segunda->numero);
        $this->assertSame(7, $producto->fresh()->stock);
    }

    public function test_los_cobros_parciales_actualizan_el_estado_de_la_venta(): void
    {
        $vendedor = UserEloquentModel::factory()->vendedor()->create();
        $cliente = ClienteEloquentModel::factory()->create();
        $producto = ProductoEloquentModel::factory()->create(['precio' => 230, 'stock' => 5]);

        $this->actingAs($vendedor)
            ->post(route('ventas.store'), [
                'cliente_id' => $cliente->id,
                'tipo_comprobante' => 'boleta',
                'items' => [
                    ['producto_id' => $producto->id, 'cantidad' => 1, 'precio_unitario' => 230],
                ],
                'monto_pagado' => 0,
                'metodo_pago' => 'efectivo',
                'fecha' => now()->toDateString(),
            ])
            ->assertRedirect();

        $venta = VentaEloquentModel::query()->firstOrFail();

        $this->assertSame(EstadoVenta::Pendiente->value, $venta->estado);
        $this->assertSame(230.0, $venta->saldo);

        $this->actingAs($vendedor)
            ->post(route('ventas.pago', $venta), [
                'monto' => 100,
                'metodo_pago' => 'transferencia',
                'fecha' => now()->toDateString(),
            ])
            ->assertRedirect();

        $venta->refresh();

        $this->assertSame(EstadoVenta::Pendiente->value, $venta->estado);
        $this->assertSame(130.0, $venta->saldo);

        $this->actingAs($vendedor)
            ->post(route('ventas.pago', $venta), [
                'monto' => 130,
                'metodo_pago' => 'efectivo',
                'fecha' => now()->toDateString(),
            ])
            ->assertRedirect();

        $venta->refresh();

        $this->assertSame(EstadoVenta::Pagada->value, $venta->estado);
        $this->assertSame(0.0, $venta->saldo);
    }

    public function test_anular_una_venta_restaura_el_stock(): void
    {
        $vendedor = UserEloquentModel::factory()->vendedor()->create();
        $cliente = ClienteEloquentModel::factory()->create();
        $producto = ProductoEloquentModel::factory()->create(['precio' => 100, 'stock' => 10]);

        $this->actingAs($vendedor)
            ->post(route('ventas.store'), [
                'cliente_id' => $cliente->id,
                'tipo_comprobante' => 'boleta',
                'items' => [
                    ['producto_id' => $producto->id, 'cantidad' => 3, 'precio_unitario' => 100],
                ],
                'monto_pagado' => 300,
                'metodo_pago' => 'efectivo',
                'fecha' => now()->toDateString(),
            ])
            ->assertRedirect();

        $venta = VentaEloquentModel::query()->firstOrFail();

        $this->assertSame(7, $producto->fresh()->stock);

        $this->actingAs($vendedor)
            ->patch(route('ventas.anular', $venta))
            ->assertRedirect();

        $this->assertSame(10, $producto->fresh()->stock);
        $this->assertSame(EstadoVenta::Anulada->value, $venta->fresh()->estado);
    }

    public function test_una_factura_exige_documento_del_cliente(): void
    {
        $vendedor = UserEloquentModel::factory()->vendedor()->create();
        $cliente = ClienteEloquentModel::factory()->create();
        $producto = ProductoEloquentModel::factory()->create(['precio' => 100, 'stock' => 5]);

        $this->actingAs($vendedor)
            ->from(route('ventas.create'))
            ->post(route('ventas.store'), [
                'cliente_id' => $cliente->id,
                'tipo_comprobante' => 'factura',
                'items' => [
                    ['producto_id' => $producto->id, 'cantidad' => 1, 'precio_unitario' => 100],
                ],
                'monto_pagado' => 0,
                'metodo_pago' => 'efectivo',
                'fecha' => now()->toDateString(),
            ])
            ->assertSessionHasErrors('cliente_documento');

        $this->assertDatabaseCount('ventas', 0);
        $this->assertSame(5, $producto->fresh()->stock);
    }
}
