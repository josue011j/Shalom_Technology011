<?php

namespace Src\Equipo\Domain\Enums;

enum TipoEquipo: string
{
    case Celular = 'celular';
    case Computadora = 'computadora';
    case Tablet = 'tablet';
    case Otro = 'otro';

    public function label(): string
    {
        return match ($this) {
            self::Celular => 'Celular',
            self::Computadora => 'Computadora',
            self::Tablet => 'Tablet',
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
