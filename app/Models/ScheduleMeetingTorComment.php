<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScheduleMeetingTorComment extends Model
{
    public const STATUS_OPEN = 'Open';

    public const STATUS_FOLLOWED_UP = 'Ditindaklanjuti';

    public const STATUS_DONE = 'Selesai';

    public const STATUSES = [
        self::STATUS_OPEN,
        self::STATUS_FOLLOWED_UP,
        self::STATUS_DONE,
    ];

    protected $table = 'schedule_meeting_tor_comments';

    protected $fillable = [
        'tor_id',
        'comment_date',
        'author_name',
        'status',
        'content',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'tor_id' => 'integer',
            'comment_date' => 'date:Y-m-d',
        ];
    }

    public function tor(): BelongsTo
    {
        return $this->belongsTo(ScheduleMeetingTor::class, 'tor_id');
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
