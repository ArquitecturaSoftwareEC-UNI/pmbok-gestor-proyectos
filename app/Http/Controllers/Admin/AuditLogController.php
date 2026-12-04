<?php

namespace App\Http\Controllers\Admin;

use App\Models\AuditLog;
use App\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AuditLogController
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', AuditLog::class);

        $filters = [
            'action' => $request->string('action')->toString() ?: null,
            'entity_type' => $request->string('entity_type')->toString() ?: null,
            'actor_email' => $request->string('actor_email')->toString() ?: null,
        ];

        return view('admin.audit-logs.index', [
            'logs' => $this->auditLogService->search($filters),
            'filters' => $filters,
        ]);
    }
}
