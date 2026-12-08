<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OverhaulScheduleItem extends Model
{
    protected $fillable = [
        'revision_id',
        'position',
        'plant',
        'area',
        'name',
        'pic',
        'plan_start',
        'plan_end',
        'plan_days',
        'actual_start',
        'actual_end',
        'actual_days',
    ];

    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'plan_start' => 'date:Y-m-d',
            'plan_end' => 'date:Y-m-d',
            'plan_days' => 'float',
            'actual_start' => 'date:Y-m-d',
            'actual_end' => 'date:Y-m-d',
            'actual_days' => 'float',
        ];
    }

    public function revision(): BelongsTo
    {
        return $this->belongsTo(OverhaulScheduleRevision::class, 'revision_id');
    }

    public function hasPlan(): bool
    {
        return $this->plan_start !== null || $this->plan_days !== null;
    }

    public function hasActual(): bool
    {
        return $this->actual_start !== null || $this->actual_days !== null;
    }
}
