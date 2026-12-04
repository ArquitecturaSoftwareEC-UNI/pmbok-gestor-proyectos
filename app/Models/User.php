<?php

namespace App\Models;

use App\Enums\UserRole;
use Illuminate\Notifications\Notifiable;
use MongoDB\Laravel\Auth\User as Authenticatable;

/**
 * @property string $id
 * @property string $name
 * @property string $email
 * @property string $password
 * @property string $role
 * @property bool $is_active
 */
class User extends Authenticatable
{
    use Notifiable;

    protected $connection = 'mongodb';

    protected $table = 'users';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'is_active',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function isSuperadmin(): bool
    {
        return $this->role === UserRole::Superadmin->value;
    }

    public function isAdministrador(): bool
    {
        return $this->role === UserRole::Administrador->value;
    }

    public function roleLabel(): string
    {
        $enum = UserRole::tryFrom((string) $this->role);

        return $enum !== null ? $enum->label() : (string) $this->role;
    }
}
