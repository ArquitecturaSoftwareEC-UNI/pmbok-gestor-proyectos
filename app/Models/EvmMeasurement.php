<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

/**
 * @property string $id
 * @property string $project_id
 * @property string $measurement_date
 * @property float $bac
 * @property float $pv
 * @property float $ev
 * @property float $ac
 * @property float $cv
 * @property float $sv
 * @property float $cpi
 * @property float $spi
 * @property float $eac
 * @property float $etc
 * @property float $vac
 * @property string|null $notes
 * @property string $recorded_by_id
 * @property string $recorded_by_name
 */
class EvmMeasurement extends Model
{
    protected $connection = 'mongodb';

    protected $table = 'evm_measurements';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'project_id',
        'measurement_date',
        'bac',
        'pv',
        'ev',
        'ac',
        'cv',
        'sv',
        'cpi',
        'spi',
        'eac',
        'etc',
        'vac',
        'notes',
        'recorded_by_id',
        'recorded_by_name',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'bac' => 'float',
            'pv' => 'float',
            'ev' => 'float',
            'ac' => 'float',
            'cv' => 'float',
            'sv' => 'float',
            'cpi' => 'float',
            'spi' => 'float',
            'eac' => 'float',
            'etc' => 'float',
            'vac' => 'float',
        ];
    }
}
