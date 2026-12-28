<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ScheduleMeetingTor extends Model
{
    protected $table = 'schedule_meeting_tors';

    protected $fillable = [
        'year',
        'plant',
        'doc_number',
        'title',
        'tor_date',
        'background',
        'objectives',
        'schedule_venue',
        'participants',
        'discussion_agenda',
        'rundown_json',
        'expected_output',
        'supporting_docs',
        'closing',
        'sign_city',
        'sign_date',
        'prepared_by_name',
        'prepared_by_title',
        'approved_by_name',
        'approved_by_title',
        'is_draft',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'tor_date' => 'date:Y-m-d',
            'sign_date' => 'date:Y-m-d',
            'rundown_json' => 'array',
            'is_draft' => 'boolean',
        ];
    }

    public function comments(): HasMany
    {
        return $this->hasMany(ScheduleMeetingTorComment::class, 'tor_id')
            ->orderByDesc('comment_date')
            ->orderByDesc('id');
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
