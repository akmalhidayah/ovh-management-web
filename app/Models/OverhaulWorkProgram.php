<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class OverhaulWorkProgram extends Model
{
    use SoftDeletes;

    public const MAX_LENGTH = 500;

    public const MAX_ITEMS = 20;

    public const STATUS_PENDING = 'menunggu';

    public const STATUS_CONFIRMED = 'dikonfirmasi';

    public const STATUSES = [self::STATUS_PENDING, self::STATUS_CONFIRMED];

    protected $fillable = [
        'year',
        'plant',
        'area',
        'description',
        'status',
        'confirmed_by',
        'confirmed_at',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'confirmed_at' => 'datetime',
        ];
    }

    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    public function isConfirmed(): bool
    {
        return $this->status === self::STATUS_CONFIRMED;
    }
}
