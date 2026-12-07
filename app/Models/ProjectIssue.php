<?php

namespace App\Models;

use App\Enums\TeamIssueStatus;
use Illuminate\Support\Carbon;
use MongoDB\Laravel\Eloquent\Model;

/**
 * @property string $id
 * @property string $project_id
 * @property string $code
 * @property string $title
 * @property string $severity
 * @property string $owner
 * @property string $status
 * @property string|null $resolution_notes
 * @property Carbon|null $resolved_at
 */
class ProjectIssue extends Model
{
    protected $connection = 'mongodb';

    protected $table = 'project_issues';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'project_id',
        'code',
        'title',
        'severity',
        'owner',
        'status',
        'resolution_notes',
        'resolved_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'resolved_at' => 'datetime',
        ];
    }

    public function statusEnum(): TeamIssueStatus
    {
        return TeamIssueStatus::tryFrom((string) $this->status) ?? TeamIssueStatus::Abierto;
    }
}
