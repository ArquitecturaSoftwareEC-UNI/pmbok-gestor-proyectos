<?php

namespace App\Enums;

enum RiskLevel: string
{
    case Bajo = 'bajo';
    case Medio = 'medio';
    case Alto = 'alto';

    public function label(): string
    {
        return match ($this) {
            self::Bajo => 'Bajo',
            self::Medio => 'Medio',
            self::Alto => 'Alto',
        };
    }

    public function weight(): int
    {
        return match ($this) {
            self::Bajo => 1,
            self::Medio => 2,
            self::Alto => 3,
        };
    }
}
