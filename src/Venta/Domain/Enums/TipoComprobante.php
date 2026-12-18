<?php

namespace Src\Venta\Domain\Enums;

enum TipoComprobante: string
{
    case Boleta = 'boleta';
    case Factura = 'factura';

    public function label(): string
    {
        return match ($this) {
            self::Boleta => 'Boleta',
            self::Factura => 'Factura',
        };
    }

    public function serie(): string
    {
        return match ($this) {
            self::Boleta => 'B001',
            self::Factura => 'F001',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $tipo) {
            $options[$tipo->value] = $tipo->label();
        }

        return $options;
    }
}
