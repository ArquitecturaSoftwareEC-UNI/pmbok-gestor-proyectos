<?php

namespace App\Enums;

enum ProjectPhase: string
{
    case Inicio = 'inicio';
    case Planificacion = 'planificacion';
    case Ejecucion = 'ejecucion';
    case SeguimientoControl = 'seguimiento_control';
    case Cierre = 'cierre';

    public function label(): string
    {
        return match ($this) {
            self::Inicio => 'Inicio',
            self::Planificacion => 'Planificación',
            self::Ejecucion => 'Ejecución',
            self::SeguimientoControl => 'Seguimiento y control',
            self::Cierre => 'Cierre',
        };
    }

    public function order(): int
    {
        return match ($this) {
            self::Inicio => 1,
            self::Planificacion => 2,
            self::Ejecucion => 3,
            self::SeguimientoControl => 4,
            self::Cierre => 5,
        };
    }

    public function next(): ?self
    {
        return match ($this) {
            self::Inicio => self::Planificacion,
            self::Planificacion => self::Ejecucion,
            self::Ejecucion => self::SeguimientoControl,
            self::SeguimientoControl => self::Cierre,
            self::Cierre => null,
        };
    }

    /**
     * @return list<string>
     */
    public function pmbokDomains(): array
    {
        return match ($this) {
            self::Inicio => ['Interesados', 'Enfoque de desarrollo y ciclo de vida'],
            self::Planificacion => ['Planificación', 'Equipo', 'Incertidumbre'],
            self::Ejecucion => ['Trabajo del proyecto', 'Entrega', 'Equipo'],
            self::SeguimientoControl => ['Medición', 'Incertidumbre'],
            self::Cierre => ['Entrega', 'Medición'],
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(
            static fn (self $phase): string => $phase->value,
            self::cases(),
        );
    }
}
