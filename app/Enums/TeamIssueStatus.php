<?php

namespace App\Enums;

enum TeamIssueStatus: string
{
    case Abierto = 'abierto';
    case EnProceso = 'en_proceso';
    case Resuelto = 'resuelto';

    public function label(): string
    {
        return match ($this) {
            self::Abierto => 'Abierto',
            self::EnProceso => 'En proceso',
            self::Resuelto => 'Resuelto',
        };
    }
}
