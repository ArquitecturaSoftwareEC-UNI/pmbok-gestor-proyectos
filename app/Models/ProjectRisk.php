<?php

namespace App\Models;

use App\Enums\RiskLevel;
use MongoDB\Laravel\Eloquent\Model;

/**
 * @property string $id
 * @property string $project_id
 * @property string $code
 * @property string $title
 * @property string|null $description
 * @property string $category
 * @property string $probability
 * @property string $impact
 * @property int $severity_score
 * @property string $severity_level
 * @property string $response_strategy
 * @property string $mitigation_plan
 * @property string $owner
 * @property string $status
 */
class ProjectRisk extends Model
{
    protected $connection = 'mongodb';

    protected $table = 'project_risks';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'project_id',
        'code',
        'title',
        'description',
        'category',
        'probability',
        'impact',
        'severity_score',
        'severity_level',
        'response_strategy',
        'mitigation_plan',
        'owner',
        'status',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'severity_score' => 'integer',
        ];
    }

    public static function calculateSeverityScore(RiskLevel $probability, RiskLevel $impact): int
    {
        return $probability->weight() * $impact->weight();
    }

    public static function classifySeverity(int $score): string
    {
        return match (true) {
            $score >= 9 => 'Crítico',
            $score >= 6 => 'Alto',
            $score >= 3 => 'Medio',
            default => 'Bajo',
        };
    }
}
