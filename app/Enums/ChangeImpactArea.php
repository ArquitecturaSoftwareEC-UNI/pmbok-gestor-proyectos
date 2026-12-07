<?php

namespace App\Enums;

enum ChangeImpactArea: string
{
    case Alcance = 'alcance';
    case Cronograma = 'cronograma';
    case Costo = 'costo';
    case Integral = 'integral';

    public function label(): string
    {
        return match ($this) {
            self::Alcance => 'Alcance',
            self::Cronograma => 'Cronograma',
            self::Costo => 'Costo',
            self::Integral => 'Alcance, Cronograma y Costo',
        };
    }
}
