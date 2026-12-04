<?php

namespace App\Models;

use App\Enums\ProjectPhase;
use App\Enums\ProjectStatus;
use Illuminate\Support\Carbon;
use MongoDB\Laravel\Eloquent\Model;

/**
 * @property string $id
 * @property string $code
 * @property string $name
 * @property string $description
 * @property string $sponsor
 * @property string $manager_id
 * @property string $manager_name
 * @property string $current_phase
 * @property Carbon|null $phase_started_at
 * @property string $status
 * @property float $preliminary_budget
 * @property string|null $start_date
 * @property string|null $end_date
 * @property array<int, array<string, mixed>> $deliverables
 * @property array<int, array<string, mixed>> $phase_approvals
 */
class Project extends Model
{
    protected $connection = 'mongodb';

    protected $table = 'projects';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'name',
        'description',
        'sponsor',
        'manager_id',
        'manager_name',
        'current_phase',
        'phase_started_at',
        'status',
        'preliminary_budget',
        'start_date',
        'end_date',
        'deliverables',
        'phase_approvals',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'phase_started_at' => 'datetime',
            'preliminary_budget' => 'float',
            'deliverables' => 'array',
            'phase_approvals' => 'array',
        ];
    }

    public function phaseEnum(): ProjectPhase
    {
        return ProjectPhase::tryFrom((string) $this->current_phase) ?? ProjectPhase::Inicio;
    }

    public function statusEnum(): ProjectStatus
    {
        return ProjectStatus::tryFrom((string) $this->status) ?? ProjectStatus::Activo;
    }

    public function isClosed(): bool
    {
        return $this->statusEnum() === ProjectStatus::Cerrado;
    }
}
