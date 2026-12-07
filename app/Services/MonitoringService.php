<?php

namespace App\Services;

use App\Enums\ChangeImpactArea;
use App\Enums\ChangeRequestStatus;
use App\Models\ChangeRequest;
use App\Models\EvmMeasurement;
use App\Models\PlanningBaseline;
use App\Models\Project;
use App\Models\User;
use DomainException;
use Illuminate\Database\Eloquent\Collection;

class MonitoringService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
        private readonly PhaseEngineService $phaseEngineService,
    ) {}

    /**
     * @return array{cv: float, sv: float, cpi: float, spi: float, eac: float, etc: float, vac: float}
     */
    public function calculateEvmMetrics(float $bac, float $pv, float $ev, float $ac): array
    {
        $cv = round($ev - $ac, 2);
        $sv = round($ev - $pv, 2);
        $cpi = $ac > 0.0 ? round($ev / $ac, 4) : 0.0;
        $spi = $pv > 0.0 ? round($ev / $pv, 4) : 0.0;
        $eac = $cpi > 0.0 ? round($bac / $cpi, 2) : round($bac, 2);
        $etc = round(max(0.0, $eac - $ac), 2);
        $vac = round($bac - $eac, 2);

        return [
            'cv' => $cv,
            'sv' => $sv,
            'cpi' => $cpi,
            'spi' => $spi,
            'eac' => $eac,
            'etc' => $etc,
            'vac' => $vac,
        ];
    }

    /**
     * @return Collection<int, EvmMeasurement>
     */
    public function listEvmMeasurements(Project $project): Collection
    {
        return EvmMeasurement::query()
            ->where('project_id', (string) $project->getKey())
            ->orderByDesc('measurement_date')
            ->get();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function recordEvmMeasurement(Project $project, array $data, User $actor, ?string $ipAddress = null): EvmMeasurement
    {
        if ($project->isClosed()) {
            throw new DomainException('No se pueden registrar mediciones EVM en un proyecto cerrado.');
        }

        $bac = max(0.0, (float) $data['bac']);
        $pv = max(0.0, (float) $data['pv']);
        $ev = max(0.0, (float) $data['ev']);
        $ac = max(0.0, (float) $data['ac']);
        $metrics = $this->calculateEvmMetrics($bac, $pv, $ev, $ac);

        /** @var EvmMeasurement $measurement */
        $measurement = EvmMeasurement::query()->create(array_merge([
            'project_id' => (string) $project->getKey(),
            'measurement_date' => trim((string) $data['measurement_date']),
            'bac' => $bac,
            'pv' => $pv,
            'ev' => $ev,
            'ac' => $ac,
            'notes' => isset($data['notes']) && $data['notes'] !== '' ? trim((string) $data['notes']) : null,
            'recorded_by_id' => (string) $actor->getKey(),
            'recorded_by_name' => $actor->name,
        ], $metrics));

        $this->phaseEngineService->setDeliverableState($project, 'SEG-EVM', true, $actor, $ipAddress);

        $this->auditLogService->record(
            action: 'evm.recorded',
            entityType: 'EvmMeasurement',
            entityId: (string) $measurement->getKey(),
            actor: $actor,
            newValues: [
                'project_id' => $measurement->project_id,
                'cpi' => $measurement->cpi,
                'spi' => $measurement->spi,
                'vac' => $measurement->vac,
            ],
            ipAddress: $ipAddress,
        );

        return $measurement;
    }

    /**
     * @return Collection<int, ChangeRequest>
     */
    public function listChangeRequests(Project $project): Collection
    {
        return ChangeRequest::query()
            ->where('project_id', (string) $project->getKey())
            ->orderByDesc('created_at')
            ->get();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createChangeRequest(Project $project, array $data, User $actor, ?string $ipAddress = null): ChangeRequest
    {
        if ($project->isClosed()) {
            throw new DomainException('No se pueden crear solicitudes de cambio en un proyecto cerrado.');
        }

        $impactArea = ChangeImpactArea::from((string) $data['impact_area']);

        /** @var ChangeRequest $changeRequest */
        $changeRequest = ChangeRequest::query()->create([
            'project_id' => (string) $project->getKey(),
            'code' => strtoupper(trim((string) $data['code'])),
            'title' => trim((string) $data['title']),
            'description' => trim((string) $data['description']),
            'impact_area' => $impactArea->value,
            'cost_delta' => (float) ($data['cost_delta'] ?? 0),
            'schedule_delta_days' => (int) ($data['schedule_delta_days'] ?? 0),
            'justification' => trim((string) $data['justification']),
            'status' => ChangeRequestStatus::Solicitada->value,
            'requested_by_id' => (string) $actor->getKey(),
            'requested_by_name' => $actor->name,
        ]);

        $this->auditLogService->record(
            action: 'change_request.created',
            entityType: 'ChangeRequest',
            entityId: (string) $changeRequest->getKey(),
            actor: $actor,
            newValues: [
                'project_id' => $changeRequest->project_id,
                'code' => $changeRequest->code,
                'impact_area' => $changeRequest->impact_area,
            ],
            ipAddress: $ipAddress,
        );

        return $changeRequest;
    }

    public function approveChangeRequest(
        Project $project,
        ChangeRequest $changeRequest,
        string $reviewNotes,
        User $actor,
        ?string $ipAddress = null,
    ): ChangeRequest {
        $resolved = $this->resolveChangeRequest(
            $project,
            $changeRequest,
            ChangeRequestStatus::Aprobada,
            $reviewNotes,
            $actor,
            $ipAddress,
        );

        $this->applyApprovedChangeToBaseline($project, $resolved);

        return $resolved;
    }

    public function rejectChangeRequest(
        Project $project,
        ChangeRequest $changeRequest,
        string $reviewNotes,
        User $actor,
        ?string $ipAddress = null,
    ): ChangeRequest {
        return $this->resolveChangeRequest(
            $project,
            $changeRequest,
            ChangeRequestStatus::Rechazada,
            $reviewNotes,
            $actor,
            $ipAddress,
        );
    }

    private function resolveChangeRequest(
        Project $project,
        ChangeRequest $changeRequest,
        ChangeRequestStatus $targetStatus,
        string $reviewNotes,
        User $actor,
        ?string $ipAddress,
    ): ChangeRequest {
        if ($project->isClosed()) {
            throw new DomainException('No se pueden resolver solicitudes de cambio de un proyecto cerrado.');
        }

        if ($changeRequest->project_id !== (string) $project->getKey()) {
            throw new DomainException('La solicitud de cambio no pertenece al proyecto indicado.');
        }

        $changeRequest->status = $targetStatus->value;
        $changeRequest->reviewed_by_id = (string) $actor->getKey();
        $changeRequest->reviewed_by_name = $actor->name;
        $changeRequest->reviewed_at = now();
        $changeRequest->review_notes = trim($reviewNotes);
        $changeRequest->save();

        $this->phaseEngineService->setDeliverableState($project, 'SEG-CAMBIOS', true, $actor, $ipAddress);

        $action = $targetStatus === ChangeRequestStatus::Aprobada
            ? 'change_request.approved'
            : 'change_request.rejected';

        $this->auditLogService->record(
            action: $action,
            entityType: 'ChangeRequest',
            entityId: (string) $changeRequest->getKey(),
            actor: $actor,
            newValues: [
                'project_id' => $changeRequest->project_id,
                'code' => $changeRequest->code,
                'status' => $changeRequest->status,
            ],
            ipAddress: $ipAddress,
        );

        return $changeRequest;
    }

    private function applyApprovedChangeToBaseline(Project $project, ChangeRequest $changeRequest): void
    {
        if (! class_exists(PlanningBaseline::class)) {
            return;
        }

        /** @var PlanningBaseline|null $baseline */
        $baseline = PlanningBaseline::query()
            ->where('project_id', (string) $project->getKey())
            ->first();

        if ($baseline === null) {
            return;
        }

        $history = $baseline->history;
        $history[] = [
            'version' => $baseline->version,
            'cost_baseline' => $baseline->cost_baseline,
            'changed_by_request' => $changeRequest->code,
            'archived_at' => now()->toIso8601String(),
        ];

        $baseline->history = $history;
        $baseline->version = $baseline->version + 1;
        $baseline->cost_baseline = max(0.0, (float) $baseline->cost_baseline + (float) $changeRequest->cost_delta);
        $baseline->save();
    }
}
