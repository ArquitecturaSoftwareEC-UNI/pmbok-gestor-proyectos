<?php

namespace App\Models;

use App\Enums\ClosureStatus;
use Illuminate\Support\Carbon;
use MongoDB\Laravel\Eloquent\Model;

/**
 * @property string $id
 * @property string $project_id
 * @property string $executive_summary
 * @property string $objectives_achievement
 * @property float $final_cost
 * @property string $actual_end_date
 * @property string|null $handover_notes
 * @property string $status
 * @property string|null $sponsor_acceptance_name
 * @property string|null $closed_by_id
 * @property string|null $closed_by_name
 * @property Carbon|null $closed_at
 * @property string|null $closure_notes
 */
class ProjectClosure extends Model
{
    protected $connection = 'mongodb';

    protected $table = 'project_closures';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'project_id',
        'executive_summary',
        'objectives_achievement',
        'final_cost',
        'actual_end_date',
        'handover_notes',
        'status',
        'sponsor_acceptance_name',
        'closed_by_id',
        'closed_by_name',
        'closed_at',
        'closure_notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'final_cost' => 'float',
            'closed_at' => 'datetime',
        ];
    }

    public function statusEnum(): ClosureStatus
    {
        return ClosureStatus::tryFrom((string) $this->status) ?? ClosureStatus::Borrador;
    }

    public function isClosed(): bool
    {
        return $this->statusEnum() === ClosureStatus::Cerrado;
    }
}
