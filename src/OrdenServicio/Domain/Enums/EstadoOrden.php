<?php

namespace Src\OrdenServicio\Domain\Enums;

enum EstadoOrden: string
{
    case Recibido = 'recibido';
    case EnDiagnostico = 'en_diagnostico';
    case Presupuestado = 'presupuestado';
    case Aprobado = 'aprobado';
    case EnReparacion = 'en_reparacion';
    case Reparado = 'reparado';
    case Entregado = 'entregado';
    case Cancelado = 'cancelado';

    public function label(): string
    {
        return match ($this) {
            self::Recibido => 'Recibido',
            self::EnDiagnostico => 'En diagnóstico',
            self::Presupuestado => 'Presupuestado',
            self::Aprobado => 'Aprobado por cliente',
            self::EnReparacion => 'En reparación',
            self::Reparado => 'Reparado',
            self::Entregado => 'Entregado',
            self::Cancelado => 'Cancelado',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Recibido => 'sky',
            self::EnDiagnostico => 'amber',
            self::Presupuestado => 'violet',
            self::Aprobado => 'sky',
            self::EnReparacion => 'amber',
            self::Reparado => 'emerald',
            self::Entregado => 'slate',
            self::Cancelado => 'rose',
        };
    }

    public function isFinal(): bool
    {
        return in_array($this, [self::Entregado, self::Cancelado], true);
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
