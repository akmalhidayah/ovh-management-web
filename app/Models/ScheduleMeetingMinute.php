<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ScheduleMeetingMinute extends Model
{
    public const CATEGORY_PERSIAPAN = 'persiapan';

    public const CATEGORY_OVERHAUL = 'overhaul';

    public const CATEGORIES = [
        self::CATEGORY_PERSIAPAN,
        self::CATEGORY_OVERHAUL,
    ];

    public const ATTACHMENT_SLOTS = [
        'foto1',
        'foto2',
        'daftar_hadir',
    ];

    protected $table = 'schedule_meeting_minutes';

    protected $fillable = [
        'category',
        'year',
        'plant',
        'meeting_date',
        'time_start',
        'time_label',
        'title',
        'description',
        'location',
        'agenda_json',
        'leader',
        'secretary',
        'hse_json',
        'footer_note',
        'sign_city',
        'sign_date',
        'foto1_path',
        'foto1_original_name',
        'foto2_path',
        'foto2_original_name',
        'daftar_hadir_path',
        'daftar_hadir_original_name',
        'is_draft',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'meeting_date' => 'date:Y-m-d',
            'sign_date' => 'date:Y-m-d',
            'agenda_json' => 'array',
            'hse_json' => 'array',
            'is_draft' => 'boolean',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(ScheduleMeetingMinuteItem::class, 'meeting_minute_id')
            ->orderBy('sort_order')
            ->orderBy('id');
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
