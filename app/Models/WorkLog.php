<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

/**
 * @property string $id
 * @property string $project_id
 * @property string|null $deliverable_id
 * @property string|null $deliverable_code
 * @property string $team_member
 * @property string $work_date
 * @property float $hours_worked
 * @property float $actual_cost
 * @property string $progress_summary
 * @property string $recorded_by_id
 * @property string $recorded_by_name
 */
class WorkLog extends Model
{
    protected $connection = 'mongodb';

    protected $table = 'work_logs';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'project_id',
        'deliverable_id',
        'deliverable_code',
        'team_member',
        'work_date',
        'hours_worked',
        'actual_cost',
        'progress_summary',
        'recorded_by_id',
        'recorded_by_name',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'hours_worked' => 'float',
            'actual_cost' => 'float',
        ];
    }
}
