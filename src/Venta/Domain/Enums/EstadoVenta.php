<?php

namespace Src\Venta\Domain\Enums;

enum EstadoVenta: string
{
    case Pagada = 'pagada';
    case Pendiente = 'pendiente';
    case Anulada = 'anulada';

    public function label(): string
    {
        return match ($this) {
            self::Pagada => 'Pagada',
            self::Pendiente => 'Pendiente de cobro',
            self::Anulada => 'Anulada',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Pagada => 'emerald',
            self::Pendiente => 'amber',
            self::Anulada => 'rose',
        };
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $estado): string => $estado->value, self::cases());
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $estado) {
            $options[$estado->value] = $estado->label();
        }

        return $options;
    }
}
