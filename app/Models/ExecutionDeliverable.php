<?php

namespace App\Models;

use App\Enums\DeliverableStatus;
use Illuminate\Support\Carbon;
use MongoDB\Laravel\Eloquent\Model;

/**
 * @property string $id
 * @property string $project_id
 * @property string $wbs_code
 * @property string $title
 * @property string|null $description
 * @property string $acceptance_criteria
 * @property string $responsible_name
 * @property float $planned_value
 * @property int $progress_percent
 * @property string $status
 * @property string|null $client_accepted_by
 * @property Carbon|null $client_accepted_at
 * @property string|null $acceptance_notes
 */
class ExecutionDeliverable extends Model
{
    protected $connection = 'mongodb';

    protected $table = 'execution_deliverables';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'project_id',
        'wbs_code',
        'title',
        'description',
        'acceptance_criteria',
        'responsible_name',
        'planned_value',
        'progress_percent',
        'status',
        'client_accepted_by',
        'client_accepted_at',
        'acceptance_notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'planned_value' => 'float',
            'progress_percent' => 'integer',
            'client_accepted_at' => 'datetime',
        ];
    }

    public function statusEnum(): DeliverableStatus
    {
        return DeliverableStatus::tryFrom((string) $this->status) ?? DeliverableStatus::Pendiente;
    }
}
