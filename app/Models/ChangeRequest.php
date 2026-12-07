<?php

namespace App\Models;

use App\Enums\ChangeImpactArea;
use App\Enums\ChangeRequestStatus;
use Illuminate\Support\Carbon;
use MongoDB\Laravel\Eloquent\Model;

/**
 * @property string $id
 * @property string $project_id
 * @property string $code
 * @property string $title
 * @property string $description
 * @property string $impact_area
 * @property float $cost_delta
 * @property int $schedule_delta_days
 * @property string $justification
 * @property string $status
 * @property string $requested_by_id
 * @property string $requested_by_name
 * @property string|null $reviewed_by_id
 * @property string|null $reviewed_by_name
 * @property Carbon|null $reviewed_at
 * @property string|null $review_notes
 */
class ChangeRequest extends Model
{
    protected $connection = 'mongodb';

    protected $table = 'change_requests';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'project_id',
        'code',
        'title',
        'description',
        'impact_area',
        'cost_delta',
        'schedule_delta_days',
        'justification',
        'status',
        'requested_by_id',
        'requested_by_name',
        'reviewed_by_id',
        'reviewed_by_name',
        'reviewed_at',
        'review_notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'cost_delta' => 'float',
            'schedule_delta_days' => 'integer',
            'reviewed_at' => 'datetime',
        ];
    }

    public function statusEnum(): ChangeRequestStatus
    {
        return ChangeRequestStatus::tryFrom((string) $this->status) ?? ChangeRequestStatus::Solicitada;
    }

    public function impactAreaEnum(): ChangeImpactArea
    {
        return ChangeImpactArea::tryFrom((string) $this->impact_area) ?? ChangeImpactArea::Alcance;
    }
}
