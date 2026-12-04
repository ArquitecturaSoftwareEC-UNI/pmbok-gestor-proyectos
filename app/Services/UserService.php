<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class UserService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    /**
     * @return LengthAwarePaginator<int, User>
     */
    public function paginate(int $perPage = 15): LengthAwarePaginator
    {
        /** @var LengthAwarePaginator<int, User> $paginator */
        $paginator = User::query()
            ->orderBy('name')
            ->paginate($perPage);

        return $paginator;
    }

    /**
     * @param  array{name: string, email: string, password: string, role: string}  $data
     */
    public function create(array $data, User $actor, ?string $ipAddress = null): User
    {
        /** @var User $user */
        $user = User::query()->create([
            'name' => trim($data['name']),
            'email' => strtolower(trim($data['email'])),
            'password' => $data['password'],
            'role' => $data['role'],
            'is_active' => true,
        ]);

        $this->auditLogService->record(
            action: 'user.created',
            entityType: 'User',
            entityId: (string) $user->getKey(),
            actor: $actor,
            oldValues: null,
            newValues: [
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'is_active' => $user->is_active,
            ],
            ipAddress: $ipAddress,
        );

        return $user;
    }

    /**
     * @param  array{name: string, email: string, role: string, password?: string|null}  $data
     */
    public function update(User $target, array $data, User $actor, ?string $ipAddress = null): User
    {
        $oldValues = [
            'name' => $target->name,
            'email' => $target->email,
            'role' => $target->role,
        ];

        $attributes = [
            'name' => trim($data['name']),
            'email' => strtolower(trim($data['email'])),
            'role' => $data['role'],
        ];

        if (! empty($data['password'])) {
            $attributes['password'] = $data['password'];
        }

        $target->fill($attributes);
        $target->save();

        $this->auditLogService->record(
            action: 'user.updated',
            entityType: 'User',
            entityId: (string) $target->getKey(),
            actor: $actor,
            oldValues: $oldValues,
            newValues: [
                'name' => $target->name,
                'email' => $target->email,
                'role' => $target->role,
            ],
            ipAddress: $ipAddress,
        );

        return $target;
    }

    public function toggleActive(User $target, User $actor, ?string $ipAddress = null): User
    {
        $previous = (bool) $target->is_active;
        $target->is_active = ! $previous;
        $target->save();

        $this->auditLogService->record(
            action: $target->is_active ? 'user.activated' : 'user.deactivated',
            entityType: 'User',
            entityId: (string) $target->getKey(),
            actor: $actor,
            oldValues: ['is_active' => $previous],
            newValues: ['is_active' => $target->is_active],
            ipAddress: $ipAddress,
        );

        return $target;
    }
}
