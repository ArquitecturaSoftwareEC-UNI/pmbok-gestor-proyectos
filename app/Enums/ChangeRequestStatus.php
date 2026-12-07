<?php

namespace App\Enums;

enum ChangeRequestStatus: string
{
    case Solicitada = 'solicitada';
    case Aprobada = 'aprobada';
    case Rechazada = 'rechazada';

    public function label(): string
    {
        return match ($this) {
            self::Solicitada => 'Solicitada',
            self::Aprobada => 'Aprobada',
            self::Rechazada => 'Rechazada',
        };
    }
}
