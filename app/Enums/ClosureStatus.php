<?php

namespace App\Enums;

enum ClosureStatus: string
{
    case Borrador = 'borrador';
    case Cerrado = 'cerrado';

    public function label(): string
    {
        return match ($this) {
            self::Borrador => 'En preparación',
            self::Cerrado => 'Cerrado formalmente',
        };
    }
}
