<?php

namespace App\Enums;

enum StakeholderLevel: string
{
    case Bajo = 'bajo';
    case Alto = 'alto';

    public function label(): string
    {
        return match ($this) {
            self::Bajo => 'Bajo',
            self::Alto => 'Alto',
        };
    }
}
