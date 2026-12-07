<?php

namespace App\Enums;

enum HealthSemaphore: string
{
    case Saludable = 'saludable';
    case Atencion = 'atencion';
    case Critico = 'critico';

    public function label(): string
    {
        return match ($this) {
            self::Saludable => 'Saludable',
            self::Atencion => 'En atención',
            self::Critico => 'Crítico',
        };
    }

    public function indicatorSymbol(): string
    {
        return match ($this) {
            self::Saludable => '●',
            self::Atencion => '▲',
            self::Critico => '◆',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Saludable => 'bg-emerald-100 text-emerald-900 ring-1 ring-emerald-300',
            self::Atencion => 'bg-amber-100 text-amber-950 ring-1 ring-amber-300',
            self::Critico => 'bg-red-100 text-red-900 ring-1 ring-red-300',
        };
    }

    public function severityWeight(): int
    {
        return match ($this) {
            self::Critico => 2,
            self::Atencion => 1,
            self::Saludable => 0,
        };
    }
}
