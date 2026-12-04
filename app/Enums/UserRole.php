<?php

namespace App\Enums;

enum UserRole: string
{
    case Superadmin = 'superadmin';
    case Administrador = 'administrador';

    public function label(): string
    {
        return match ($this) {
            self::Superadmin => 'Superadmin (PMO)',
            self::Administrador => 'Administrador (Gerente de proyecto)',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(
            static fn (self $role): string => $role->value,
            self::cases(),
        );
    }
}
