<?php

namespace App\Models;

use App\Enums\LessonType;
use MongoDB\Laravel\Eloquent\Model;

/**
 * @property string $id
 * @property string $project_id
 * @property string $category
 * @property string $type
 * @property string $situation
 * @property string $impact
 * @property string $recommendation
 * @property string $recorded_by_name
 */
class LessonLearned extends Model
{
    protected $connection = 'mongodb';

    protected $table = 'lessons_learned';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'project_id',
        'category',
        'type',
        'situation',
        'impact',
        'recommendation',
        'recorded_by_name',
    ];

    public function typeEnum(): LessonType
    {
        return LessonType::tryFrom((string) $this->type) ?? LessonType::Exito;
    }
}
