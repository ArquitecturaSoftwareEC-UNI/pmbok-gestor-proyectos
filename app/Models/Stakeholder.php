<?php

namespace App\Models;

use App\Enums\StakeholderLevel;
use MongoDB\Laravel\Eloquent\Model;

/**
 * @property string $id
 * @property string $project_id
 * @property string $name
 * @property string $role
 * @property string $organization
 * @property string|null $email
 * @property string $power
 * @property string $interest
 * @property string $engagement_strategy
 * @property string|null $expectations
 */
class Stakeholder extends Model
{
    protected $connection = 'mongodb';

    protected $table = 'stakeholders';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'project_id',
        'name',
        'role',
        'organization',
        'email',
        'power',
        'interest',
        'engagement_strategy',
        'expectations',
    ];

    public static function quadrantStrategy(StakeholderLevel $power, StakeholderLevel $interest): string
    {
        return match ([$power, $interest]) {
            [StakeholderLevel::Alto, StakeholderLevel::Alto] => 'Gestionar de cerca',
            [StakeholderLevel::Alto, StakeholderLevel::Bajo] => 'Mantener satisfecho',
            [StakeholderLevel::Bajo, StakeholderLevel::Alto] => 'Mantener informado',
            default => 'Monitorear',
        };
    }

    public function quadrantKey(): string
    {
        return $this->power.'_'.$this->interest;
    }
}
