<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SchedulePgoRequest extends Model
{
    public const STATUS_PENDING = 'Pending';

    public const STATUS_APPROVED = 'Lanjut';

    public const STATUS_CANCELLED = 'Batal';

    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_APPROVED,
        self::STATUS_CANCELLED,
    ];

    public const EXECUTOR_PGO = 'PGO';

    public const EXECUTOR_TS = 'TS';

    public const EXECUTORS = [
        self::EXECUTOR_PGO,
        self::EXECUTOR_TS,
    ];

    public const STAGES = [
        'Tahap 2',
        'Tahap 1',
        'Fire bricks',
        'Castable',
        'Anchor',
    ];

    public const BOM_OK = 'OK';

    public const BOM_NO = 'NO';

    public const SOURCE_ADMIN = 'admin';

    public const SOURCE_USER_PORTAL = 'user_portal';

    protected $table = 'schedule_pgo_requests';

    protected $fillable = [
        'year',
        'plant',
        'plant_section',
        'unit',
        'functional_location',
        'equipment_id',
        'program',
        'executor',
        'stage',
        'notification',
        'order_no',
        'reservation',
        'material_no',
        'short_text',
        'long_text',
        'scope_of_work',
        'mrp_type',
        'po_ref',
        'po_date',
        'usage_plan',
        'days',
        'qty',
        'uom',
        'price',
        'total_price',
        'location_photo_path',
        'location_photo_original_name',
        'drawing_path',
        'drawing_original_name',
        'bom_status',
        'qty_approved',
        'price_approved',
        'approved_total_price',
        'status',
        'pic',
        'evaluation_note',
        'is_draft',
        'source',
        'submitted_by_name',
        'evaluated_at',
        'created_by',
        'updated_by',
        'evaluated_by',
    ];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'po_date' => 'date:Y-m-d',
            'days' => 'float',
            'qty' => 'float',
            'price' => 'float',
            'total_price' => 'float',
            'qty_approved' => 'float',
            'price_approved' => 'float',
            'approved_total_price' => 'float',
            'is_draft' => 'boolean',
            'evaluated_at' => 'datetime',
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

    public function evaluator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'evaluated_by');
    }

    public function notes(): HasMany
    {
        return $this->hasMany(SchedulePgoNote::class, 'reference_id')
            ->where('scope', SchedulePgoNote::SCOPE_REQUEST)
            ->orderByDesc('note_date')
            ->orderByDesc('id');
    }
}
