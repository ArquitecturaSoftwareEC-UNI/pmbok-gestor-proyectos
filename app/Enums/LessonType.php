<?php

namespace App\Enums;

enum LessonType: string
{
    case Exito = 'exito';
    case Mejora = 'mejora';

    public function label(): string
    {
        return match ($this) {
            self::Exito => 'Buena práctica / Éxito',
            self::Mejora => 'Oportunidad de mejora',
        };
    }
}
