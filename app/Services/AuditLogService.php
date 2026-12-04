<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class AuditLogService
{
    /**
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    public function record(
        string $action,
        string $entityType,
        ?string $entityId = null,
        ?User $actor = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?string $ipAddress = null,
    ): AuditLog {
        /** @var AuditLog $log */
        $log = AuditLog::query()->create([
            'actor_id' => $actor !== null ? (string) $actor->getKey() : null,
            'actor_name' => $actor !== null ? $actor->name : 'Sistema',
            'actor_email' => $actor?->email,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => $ipAddress,
            'created_at' => now(),
        ]);

        return $log;
    }

    /**
     * @param  array{action?: string|null, entity_type?: string|null, actor_email?: string|null}  $filters
     * @return LengthAwarePaginator<int, AuditLog>
     */
    public function search(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = AuditLog::query()->orderByDesc('created_at');

        if (! empty($filters['action'])) {
            $query->where('action', $filters['action']);
        }

        if (! empty($filters['entity_type'])) {
            $query->where('entity_type', $filters['entity_type']);
        }

        if (! empty($filters['actor_email'])) {
            $query->where('actor_email', strtolower(trim($filters['actor_email'])));
        }

        /** @var LengthAwarePaginator<int, AuditLog> $paginator */
        $paginator = $query->paginate($perPage)->withQueryString();

        return $paginator;
    }
}
