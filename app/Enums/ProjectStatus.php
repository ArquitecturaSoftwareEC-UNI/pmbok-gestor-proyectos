<?php

namespace App\Enums;

enum ProjectStatus: string
{
    case Activo = 'activo';
    case Pausado = 'pausado';
    case Cerrado = 'cerrado';

    public function label(): string
    {
        return match ($this) {
            self::Activo => 'Activo',
            self::Pausado => 'Pausado',
            self::Cerrado => 'Cerrado',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(
            static fn (self $status): string => $status->value,
            self::cases(),
        );
    }
}
