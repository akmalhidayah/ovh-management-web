<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScheduleMeetingMinuteItem extends Model
{
    protected $table = 'schedule_meeting_minute_items';

    protected $fillable = [
        'meeting_minute_id',
        'deskripsi',
        'masalah',
        'tindak_lanjut',
        'note',
        'pic',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'meeting_minute_id' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    public function meetingMinute(): BelongsTo
    {
        return $this->belongsTo(ScheduleMeetingMinute::class, 'meeting_minute_id');
    }
}
