<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

/**
 * @property string $id
 * @property string $code
 * @property string $name
 * @property string $phase
 * @property array<int, string> $pmbok_domains
 * @property bool $required
 */
class PhaseDeliverableTemplate extends Model
{
    protected $connection = 'mongodb';

    protected $table = 'phase_deliverable_templates';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'name',
        'phase',
        'pmbok_domains',
        'required',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'pmbok_domains' => 'array',
            'required' => 'boolean',
        ];
    }
}
