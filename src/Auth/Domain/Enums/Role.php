<?php

namespace Src\Auth\Domain\Enums;

enum Role: string
{
    case Programador = 'programador';
    case Dueno = 'dueno';
    case Vendedor = 'vendedor';
    case Tecnico = 'tecnico';

    public function label(): string
    {
        return match ($this) {
            self::Programador => 'Programador',
            self::Dueno => 'Dueño',
            self::Vendedor => 'Vendedor',
            self::Tecnico => 'Técnico',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Programador => 'Acceso total al sistema, incluida la creación y gestión de usuarios.',
            self::Dueno => 'Acceso total a la operación, catálogo, órdenes y reportes. No puede gestionar usuarios.',
            self::Vendedor => 'Consulta productos, registra clientes, ventas, facturación y cobros.',
            self::Tecnico => 'Accede a clientes, registra equipos, diagnósticos y el costo de la reparación.',
        };
    }

    public function isAdmin(): bool
    {
        return in_array($this, [self::Programador, self::Dueno], true);
    }

    /**
     * @return array<string, bool>
     */
    public function permissions(): array
    {
        $admin = $this->isAdmin();

        return [
            'manageUsers' => $this === self::Programador,
            'manageCatalog' => $admin,
            'viewCatalog' => $admin || $this === self::Vendedor,
            'viewClients' => true,
            'createClients' => true,
            'editClients' => $admin || $this === self::Vendedor,
            'destroyClients' => $admin,
            'viewEquipment' => true,
            'manageEquipment' => $admin || $this === self::Tecnico,
            'viewOrders' => true,
            'manageOrders' => $admin || $this === self::Tecnico,
            'viewSales' => $admin || $this === self::Vendedor,
            'manageSales' => $admin || $this === self::Vendedor,
            'viewReports' => $admin,
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $role): string => $role->value, self::cases());
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $role) {
            $options[$role->value] = $role->label();
        }

        return $options;
    }
}
