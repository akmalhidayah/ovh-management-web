<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ScheduleFabrikasiBudget extends Model
{
    protected $table = 'schedule_fabrikasi_budgets';

    protected $fillable = [
        'year',
        'plant',
        'unit',
        'unit_normalized',
        'amount',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'amount' => 'float',
        ];
    }

    public static function normalizeUnit(string $unit): string
    {
        $collapsed = preg_replace('/\s+/u', ' ', trim($unit)) ?? trim($unit);

        return mb_strtolower($collapsed, 'UTF-8');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function notes(): HasMany
    {
        return $this->hasMany(ScheduleFabrikasiNote::class, 'reference_id')
            ->where('scope', ScheduleFabrikasiNote::SCOPE_BUDGET)
            ->orderByDesc('note_date')
            ->orderByDesc('id');
    }
}
