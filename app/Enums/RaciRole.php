<?php

namespace App\Enums;

enum RaciRole: string
{
    case R = 'R';
    case A = 'A';
    case C = 'C';
    case I = 'I';

    public function label(): string
    {
        return match ($this) {
            self::R => 'R · Responsable (Ejecuta)',
            self::A => 'A · Aprobador (Rinde cuentas)',
            self::C => 'C · Consultado',
            self::I => 'I · Informado',
        };
    }
}
