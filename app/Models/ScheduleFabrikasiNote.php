<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScheduleFabrikasiNote extends Model
{
    public const SCOPE_IMPORTANT = 'important';

    public const SCOPE_REQUEST = 'request';

    public const SCOPE_BUDGET = 'budget';

    public const SCOPES = [
        self::SCOPE_IMPORTANT,
        self::SCOPE_REQUEST,
        self::SCOPE_BUDGET,
    ];

    public const STATUS_PENDING = 'Pending';

    public const STATUS_IN_PROGRESS = 'In Progress';

    public const STATUS_DONE = 'Selesai';

    public const STATUS_IMPORTANT = 'Penting';

    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_IN_PROGRESS,
        self::STATUS_DONE,
        self::STATUS_IMPORTANT,
    ];

    protected $table = 'schedule_fabrikasi_notes';

    protected $fillable = [
        'scope',
        'reference_id',
        'note_date',
        'status',
        'content',
        'is_draft',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'reference_id' => 'integer',
            'note_date' => 'date:Y-m-d',
            'is_draft' => 'boolean',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
