<?php

namespace App\Enums;

enum DevelopmentApproach: string
{
    case Predictivo = 'predictivo';
    case Hibrido = 'hibrido';
    case Adaptativo = 'adaptativo';

    public function label(): string
    {
        return match ($this) {
            self::Predictivo => 'Predictivo (cascada)',
            self::Hibrido => 'Híbrido',
            self::Adaptativo => 'Adaptativo (ágil)',
        };
    }
}
