<?php

namespace App\Models;

use App\Enums\BaselineStatus;
use App\Enums\DevelopmentApproach;
use Illuminate\Support\Carbon;
use MongoDB\Laravel\Eloquent\Model;

/**
 * @property string $id
 * @property string $project_id
 * @property int $version
 * @property string $development_approach
 * @property string|null $tailoring_notes
 * @property string|null $scope_statement
 * @property array<int, array<string, mixed>> $wbs_items
 * @property string|null $planned_start_date
 * @property string|null $planned_end_date
 * @property array<int, array<string, mixed>> $schedule_milestones
 * @property float $cost_baseline
 * @property string $status
 * @property string|null $approved_by_id
 * @property string|null $approved_by_name
 * @property Carbon|null $approved_at
 * @property string|null $approval_notes
 * @property array<int, array<string, mixed>> $history
 */
class PlanningBaseline extends Model
{
    protected $connection = 'mongodb';

    protected $table = 'planning_baselines';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'project_id',
        'version',
        'development_approach',
        'tailoring_notes',
        'scope_statement',
        'wbs_items',
        'planned_start_date',
        'planned_end_date',
        'schedule_milestones',
        'cost_baseline',
        'status',
        'approved_by_id',
        'approved_by_name',
        'approved_at',
        'approval_notes',
        'history',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'wbs_items' => 'array',
            'schedule_milestones' => 'array',
            'cost_baseline' => 'float',
            'approved_at' => 'datetime',
            'history' => 'array',
        ];
    }

    public function statusEnum(): BaselineStatus
    {
        return BaselineStatus::tryFrom((string) $this->status) ?? BaselineStatus::Borrador;
    }

    public function approachEnum(): DevelopmentApproach
    {
        return DevelopmentApproach::tryFrom((string) $this->development_approach) ?? DevelopmentApproach::Hibrido;
    }

    public function isApproved(): bool
    {
        return $this->statusEnum() === BaselineStatus::Aprobada;
    }
}
