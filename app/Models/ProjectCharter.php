<?php

namespace App\Models;

use App\Enums\CharterStatus;
use App\Enums\DevelopmentApproach;
use Illuminate\Support\Carbon;
use MongoDB\Laravel\Eloquent\Model;

/**
 * @property string $id
 * @property string $project_id
 * @property string $justification
 * @property string $objectives
 * @property string $high_level_scope
 * @property string|null $milestones_summary
 * @property string|null $assumptions
 * @property string|null $constraints
 * @property float $approved_budget
 * @property string $development_approach
 * @property string $status
 * @property string|null $sponsor_name
 * @property string|null $approved_by_id
 * @property string|null $approved_by_name
 * @property Carbon|null $approved_at
 * @property string|null $approval_notes
 */
class ProjectCharter extends Model
{
    protected $connection = 'mongodb';

    protected $table = 'project_charters';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'project_id',
        'justification',
        'objectives',
        'high_level_scope',
        'milestones_summary',
        'assumptions',
        'constraints',
        'approved_budget',
        'development_approach',
        'status',
        'sponsor_name',
        'approved_by_id',
        'approved_by_name',
        'approved_at',
        'approval_notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'approved_budget' => 'float',
            'approved_at' => 'datetime',
        ];
    }

    public function statusEnum(): CharterStatus
    {
        return CharterStatus::tryFrom((string) $this->status) ?? CharterStatus::Borrador;
    }

    public function approachEnum(): DevelopmentApproach
    {
        return DevelopmentApproach::tryFrom((string) $this->development_approach) ?? DevelopmentApproach::Hibrido;
    }

    public function isApproved(): bool
    {
        return $this->statusEnum() === CharterStatus::Aprobada;
    }
}
