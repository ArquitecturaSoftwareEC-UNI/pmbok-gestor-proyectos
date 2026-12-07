<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

/**
 * @property string $id
 * @property string $project_id
 * @property string $activity
 * @property string $role_name
 * @property string $raci
 * @property string|null $notes
 */
class RaciEntry extends Model
{
    protected $connection = 'mongodb';

    protected $table = 'raci_entries';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'project_id',
        'activity',
        'role_name',
        'raci',
        'notes',
    ];
}
