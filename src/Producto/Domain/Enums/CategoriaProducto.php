<?php

namespace Src\Producto\Domain\Enums;

enum CategoriaProducto: string
{
    case Celular = 'celular';
    case Computadora = 'computadora';
    case Repuesto = 'repuesto';
    case Accesorio = 'accesorio';
    case Otro = 'otro';

    public function label(): string
    {
        return match ($this) {
            self::Celular => 'Celular',
            self::Computadora => 'Computadora',
            self::Repuesto => 'Repuesto',
            self::Accesorio => 'Accesorio',
            self::Otro => 'Otro',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
