<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Src\Auth\Domain\Enums\Role;
use Src\Auth\Infrastructure\Models\UserEloquentModel;
use Src\Cliente\Infrastructure\Models\ClienteEloquentModel;
use Src\Equipo\Infrastructure\Models\EquipoEloquentModel;
use Src\OrdenServicio\Domain\Enums\EstadoOrden;
use Src\OrdenServicio\Infrastructure\Models\OrdenServicioEloquentModel;
use Src\Producto\Infrastructure\Models\ProductoEloquentModel;
use Src\Venta\Application\Services\VentaService;
use Src\Venta\Domain\Enums\MetodoPago;
use Src\Venta\Domain\Enums\TipoComprobante;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $usuarios = $this->seedUsers();
        $productos = $this->seedProductos();
        $clientes = $this->seedClientes();
        $equipos = $this->seedEquipos($clientes);
        $ordenes = $this->seedOrdenes($clientes, $equipos, $usuarios['tecnico']);
        $this->seedVentas($clientes, $productos, $ordenes, $usuarios['vendedor']);

        $this->command?->info('Datos de demostración del taller creados.');
        $this->command?->info('Acceso: programador@shalomtec.com / password');
    }

    /**
     * @return array<string, UserEloquentModel>
     */
    private function seedUsers(): array
    {
        $usuarios = [
            'programador' => [
                'name' => 'Josué Programador',
                'email' => 'programador@shalomtec.com',
                'role' => Role::Programador,
                'telefono' => '70011122',
            ],
            'dueno' => [
                'name' => 'María Fernández',
                'email' => 'dueno@shalomtec.com',
                'role' => Role::Dueno,
                'telefono' => '70022233',
            ],
            'vendedor' => [
                'name' => 'Carlos Ramírez',
                'email' => 'vendedor@shalomtec.com',
                'role' => Role::Vendedor,
                'telefono' => '70033344',
            ],
            'tecnico' => [
                'name' => 'Luis Quispe',
                'email' => 'tecnico@shalomtec.com',
                'role' => Role::Tecnico,
                'telefono' => '70044455',
            ],
        ];

        $creados = [];

        foreach ($usuarios as $key => $data) {
            $creados[$key] = UserEloquentModel::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => 'password',
                'role' => $data['role']->value,
                'telefono' => $data['telefono'],
                'activo' => true,
            ]);
        }

        return $creados;
    }

    /**
     * @return array<string, ProductoEloquentModel>
     */
    private function seedProductos(): array
    {
        $data = [
            ['P-1001', 'Pantalla OLED', 'repuesto', 'Samsung', 'Galaxy A54', 780, 6, 2],
            ['P-1002', 'Batería de reemplazo', 'repuesto', 'Samsung', 'Galaxy A54', 190, 12, 3],
            ['P-1003', 'Pantalla LCD', 'repuesto', 'Apple', 'iPhone 11', 950, 3, 2],
            ['P-1004', 'Batería de reemplazo', 'repuesto', 'Apple', 'iPhone 11', 260, 8, 2],
            ['P-1005', 'Placa de carga', 'repuesto', 'Genérico', 'USB-C universal', 120, 15, 4],
            ['P-1006', 'Cargador rápido 25W', 'accesorio', 'Samsung', 'USB-C', 95, 20, 5],
            ['P-1007', 'Cable USB-C trenzado', 'accesorio', 'Genérico', '1 metro', 35, 40, 10],
            ['P-1008', 'Memoria RAM DDR4', 'repuesto', 'Kingston', '8GB 3200MHz', 340, 7, 2],
            ['P-1009', 'SSD SATA', 'repuesto', 'Kingston', '480GB', 420, 5, 2],
            ['P-1010', 'Teclado inalámbrico', 'accesorio', 'Logitech', 'K380', 280, 6, 2],
            ['P-1011', 'Mouse inalámbrico', 'accesorio', 'Logitech', 'M170', 90, 14, 4],
            ['P-1012', 'Pasta térmica', 'repuesto', 'Genérico', 'Tubo 3g', 25, 25, 8],
            ['P-1013', 'Funda reforzada', 'accesorio', 'Genérico', 'Universal 6.5"', 45, 30, 8],
            ['P-1014', 'Ventilador para laptop', 'repuesto', 'Genérico', 'Universal 12V', 110, 4, 2],
        ];

        $productos = [];

        foreach ($data as [$codigo, $nombre, $categoria, $marca, $modelo, $precio, $stock, $stockMinimo]) {
            $productos[$codigo] = ProductoEloquentModel::create([
                'codigo' => $codigo,
                'nombre' => $nombre,
                'categoria' => $categoria,
                'marca' => $marca,
                'modelo' => $modelo,
                'descripcion' => null,
                'precio' => $precio,
                'stock' => $stock,
                'stock_minimo' => $stockMinimo,
                'activo' => true,
            ]);
        }

        return $productos;
    }

    /**
     * @return array<int, ClienteEloquentModel>
     */
    private function seedClientes(): array
    {
        $data = [
            ['Lucía', 'Gonzales Ríos', '8123456', '71234567', 'lucia.gonzales@example.com', 'Av. Los Álamos 245, Santa Cruz'],
            ['Jorge', 'Mendoza Salas', '7456321', '72345678', 'jorge.mendoza@example.com', 'Jr. Puno 118, Santa Cruz'],
            ['Valeria', 'Castro Núñez', '9012345', '73456789', 'valeria.castro@example.com', 'Calle Las Begonias 340, Equipetrol'],
            ['Diego', 'Herrera Ponce', '6543210', '74567890', 'diego.herrera@example.com', 'Av. Brasil 1290, Santa Cruz'],
            ['Rosa', 'Quispe Huamán', '5874123', '75678901', null, 'Av. Grigotá 560, Santa Cruz'],
            ['Mateo', 'Rojas Delgado', '10247859', '76789012', null, 'Av. Universitaria 1850, Santa Cruz'],
            ['Camila', 'Torres Vega', '72145896', '77890123', 'camila.torres@example.com', 'Calle Cantuarias 210, Santa Cruz'],
            ['Andrés', 'Paredes Luna', '45128796', '78901234', null, 'Av. Arequipa 3120, Santa Cruz'],
        ];

        $clientes = [];

        foreach ($data as $index => [$nombres, $apellidos, $documento, $telefono, $email, $direccion]) {
            $clientes[$index + 1] = ClienteEloquentModel::create([
                'nombres' => $nombres,
                'apellidos' => $apellidos,
                'tipo_documento' => 'CI',
                'numero_documento' => $documento,
                'telefono' => $telefono,
                'email' => $email,
                'direccion' => $direccion,
                'notas' => null,
                'activo' => true,
            ]);
        }

        return $clientes;
    }

    /**
     * @param  array<int, ClienteEloquentModel>  $clientes
     * @return array<int, EquipoEloquentModel>
     */
    private function seedEquipos(array $clientes): array
    {
        $data = [
            [1, 'celular', 'Samsung', 'Galaxy A54', 'SN-A54-9012', 'Negro', 'Cargador y funda'],
            [2, 'computadora', 'HP', 'Pavilion 15', 'SN-HP-3341', 'Plata', 'Cargador'],
            [3, 'celular', 'Apple', 'iPhone 11', 'SN-IP11-7788', 'Blanco', 'Cable Lightning'],
            [4, 'computadora', 'Lenovo', 'IdeaPad 3', 'SN-LN-1122', 'Gris', 'Cargador'],
            [5, 'celular', 'Xiaomi', 'Redmi Note 12', 'SN-XM-5566', 'Azul', 'Cargador'],
            [6, 'tablet', 'Samsung', 'Galaxy Tab A8', 'SN-TAB-4433', 'Gris', 'Funda'],
            [7, 'computadora', 'Dell', 'Inspiron 14', 'SN-DL-8899', 'Negro', 'Cargador'],
            [8, 'celular', 'Motorola', 'Moto G84', 'SN-MT-2211', 'Verde', 'Cargador'],
            [1, 'celular', 'Apple', 'iPhone 13', 'SN-IP13-6655', 'Azul', 'Cargador'],
            [3, 'computadora', 'Asus', 'VivoBook 15', 'SN-AS-4477', 'Gris', 'Cargador'],
        ];

        $equipos = [];

        foreach ($data as $index => [$clienteKey, $tipo, $marca, $modelo, $serie, $color, $accesorios]) {
            $equipos[$index + 1] = EquipoEloquentModel::create([
                'cliente_id' => $clientes[$clienteKey]->id,
                'tipo' => $tipo,
                'marca' => $marca,
                'modelo' => $modelo,
                'numero_serie' => $serie,
                'color' => $color,
                'accesorios' => $accesorios,
                'observaciones' => null,
                'activo' => true,
            ]);
        }

        return $equipos;
    }

    /**
     * @param  array<int, ClienteEloquentModel>  $clientes
     * @param  array<int, EquipoEloquentModel>  $equipos
     * @return array<int, OrdenServicioEloquentModel>
     */
    private function seedOrdenes(array $clientes, array $equipos, UserEloquentModel $tecnico): array
    {
        $data = [
            [1, 1, EstadoOrden::Recibido, 'El celular no enciende y se calienta al cargar.', null, null, null, null, 0],
            [2, 2, EstadoOrden::EnDiagnostico, 'La laptop se apaga sola después de unos minutos.', 'Posible sobrecalentamiento del procesador.', null, 250, null, 1],
            [3, 3, EstadoOrden::Presupuestado, 'Pantalla rota tras una caída.', 'Pantalla LCD dañada, requiere reemplazo.', null, 950, null, 3],
            [4, 4, EstadoOrden::EnReparacion, 'No carga la batería.', 'Placa de carga en mal estado.', 'Reemplazo de placa de carga en proceso.', 120, 220, 4],
            [5, 5, EstadoOrden::Reparado, 'Batería se descarga muy rápido.', 'Batería agotada.', 'Se reemplazó la batería.', 190, 190, 6],
            [6, 6, EstadoOrden::Entregado, 'La tablet tiene la pantalla estrellada.', 'Cambio de táctil y limpieza interna.', 'Se reemplazó el módulo de pantalla.', 300, 320, 9],
            [7, 7, EstadoOrden::Cancelado, 'No enciende la laptop.', 'Falla en la placa madre.', null, null, null, 12],
            [3, 10, EstadoOrden::Reparado, 'La laptop está muy lenta.', 'Disco mecánico deteriorado.', 'Se instaló SSD y memoria adicional.', 760, 760, 5],
        ];

        $ordenes = [];

        foreach ($data as $index => [$clienteKey, $equipoKey, $estado, $falla, $diagnostico, $solucion, $estimado, $final, $diasAtras]) {
            $ordenes[$index + 1] = OrdenServicioEloquentModel::create([
                'cliente_id' => $clientes[$clienteKey]->id,
                'equipo_id' => $equipos[$equipoKey]->id,
                'tecnico_id' => $tecnico->id,
                'fecha_ingreso' => now()->subDays($diasAtras)->toDateString(),
                'fecha_estimada' => now()->subDays($diasAtras)->addDays(3)->toDateString(),
                'falla_reportada' => $falla,
                'diagnostico' => $diagnostico,
                'solucion' => $solucion,
                'costo_estimado' => $estimado,
                'costo_final' => $final,
                'estado' => $estado->value,
                'observaciones' => null,
            ]);
        }

        return $ordenes;
    }

    /**
     * @param  array<int, ClienteEloquentModel>  $clientes
     * @param  array<string, ProductoEloquentModel>  $productos
     * @param  array<int, OrdenServicioEloquentModel>  $ordenes
     */
    private function seedVentas(array $clientes, array $productos, array $ordenes, UserEloquentModel $vendedor): void
    {
        $service = app(VentaService::class);

        $ventas = [
            [
                'cliente' => 1,
                'tipo' => TipoComprobante::Boleta,
                'metodo' => MetodoPago::Efectivo,
                'dias' => 2,
                'descuento' => 0,
                'pagado' => 850,
                'items' => [
                    ['producto' => 'P-1001'],
                    ['producto' => 'P-1007', 'cantidad' => 2],
                ],
            ],
            [
                'cliente' => 2,
                'tipo' => TipoComprobante::Factura,
                'metodo' => MetodoPago::Transferencia,
                'dias' => 3,
                'descuento' => 0,
                'pagado' => 200,
                'items' => [
                    ['producto' => 'P-1008'],
                    ['producto' => 'P-1012'],
                ],
            ],
            [
                'cliente' => 3,
                'tipo' => TipoComprobante::Boleta,
                'metodo' => MetodoPago::Tarjeta,
                'dias' => 4,
                'descuento' => 0,
                'pagado' => 100,
                'orden' => 3,
                'items' => [
                    ['descripcion' => 'Reparación de Apple iPhone 11 — Pantalla LCD dañada, requiere reemplazo.', 'precio' => 950],
                ],
            ],
            [
                'cliente' => 5,
                'tipo' => TipoComprobante::Boleta,
                'metodo' => MetodoPago::Efectivo,
                'dias' => 6,
                'descuento' => 0,
                'pagado' => 190,
                'orden' => 5,
                'items' => [
                    ['descripcion' => 'Reparación de Xiaomi Redmi Note 12 — Batería agotada.', 'precio' => 190],
                ],
            ],
            [
                'cliente' => 6,
                'tipo' => TipoComprobante::Boleta,
                'metodo' => MetodoPago::Qr,
                'dias' => 8,
                'descuento' => 20,
                'pagado' => 425,
                'items' => [
                    ['producto' => 'P-1010'],
                    ['producto' => 'P-1011', 'cantidad' => 2],
                ],
            ],
            [
                'cliente' => 1,
                'tipo' => TipoComprobante::Boleta,
                'metodo' => MetodoPago::Efectivo,
                'dias' => 9,
                'descuento' => 0,
                'pagado' => 320,
                'orden' => 6,
                'items' => [
                    ['descripcion' => 'Reparación de Samsung Galaxy Tab A8 — Cambio de táctil y limpieza interna.', 'precio' => 320],
                ],
            ],
            [
                'cliente' => 8,
                'tipo' => TipoComprobante::Boleta,
                'metodo' => MetodoPago::Efectivo,
                'dias' => 10,
                'descuento' => 0,
                'pagado' => 0,
                'items' => [
                    ['producto' => 'P-1006'],
                    ['producto' => 'P-1013', 'cantidad' => 2],
                ],
            ],
            [
                'cliente' => 3,
                'tipo' => TipoComprobante::Factura,
                'metodo' => MetodoPago::Transferencia,
                'dias' => 5,
                'descuento' => 0,
                'pagado' => 760,
                'orden' => 8,
                'items' => [
                    ['descripcion' => 'Reparación de Asus VivoBook 15 — Se instaló SSD y memoria adicional.', 'precio' => 760],
                ],
            ],
        ];

        foreach ($ventas as $venta) {
            $cliente = $clientes[$venta['cliente']];

            $items = array_map(function (array $item) use ($productos): array {
                if (isset($item['producto'])) {
                    $producto = $productos[$item['producto']];

                    return [
                        'producto_id' => $producto->id,
                        'descripcion' => $producto->nombre_completo,
                        'cantidad' => $item['cantidad'] ?? 1,
                        'precio_unitario' => (float) $producto->precio,
                    ];
                }

                return [
                    'producto_id' => null,
                    'descripcion' => $item['descripcion'],
                    'cantidad' => 1,
                    'precio_unitario' => $item['precio'],
                ];
            }, $venta['items']);

            $service->registrar([
                'cliente_id' => $cliente->id,
                'orden_servicio_id' => isset($venta['orden']) ? $ordenes[$venta['orden']]->id : null,
                'tipo_comprobante' => $venta['tipo']->value,
                'cliente_nombre' => $cliente->nombre_completo,
                'cliente_documento' => $cliente->numero_documento,
                'items' => $items,
                'descuento' => $venta['descuento'],
                'monto_pagado' => $venta['pagado'],
                'metodo_pago' => $venta['metodo']->value,
                'fecha' => now()->subDays($venta['dias'])->toDateString(),
                'notas' => null,
            ], $vendedor);
        }
    }
}
