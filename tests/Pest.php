<?php

use App\Enums\ProjectPhase;
use App\Enums\ProjectStatus;
use App\Enums\UserRole;
use App\Models\Project;
use App\Models\User;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->in('Feature', 'Unit');

function createTestUser(UserRole $role, string $email, string $name = 'Usuario Prueba'): User
{
    return User::query()->create([
        'name' => $name,
        'email' => $email,
        'password' => 'Secreta123!',
        'role' => $role->value,
        'is_active' => true,
    ]);
}

/**
 * @param  array<string, mixed>  $overrides
 */
function createTestProject(User $manager, array $overrides = []): Project
{
    return Project::query()->create(array_merge([
        'code' => 'PRJ-001',
        'name' => 'Proyecto Prueba',
        'description' => 'Desc',
        'sponsor' => 'Sponsor',
        'manager_id' => (string) $manager->getKey(),
        'manager_name' => $manager->name,
        'current_phase' => ProjectPhase::Inicio->value,
        'phase_started_at' => now(),
        'status' => ProjectStatus::Activo->value,
        'preliminary_budget' => 10000,
        'deliverables' => [],
        'phase_approvals' => [],
    ], $overrides));
}
