<?php

namespace App\Enums;

enum DeliverableStatus: string
{
    case Pendiente = 'pendiente';
    case EnProgreso = 'en_progreso';
    case EnRevision = 'en_revision';
    case Aceptado = 'aceptado';
    case Rechazado = 'rechazado';

    public function label(): string
    {
        return match ($this) {
            self::Pendiente => 'Pendiente',
            self::EnProgreso => 'En progreso',
            self::EnRevision => 'En revisión',
            self::Aceptado => 'Aceptado por el cliente',
            self::Rechazado => 'Rechazado / Requiere ajustes',
        };
    }
}
