<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ScheduleFabrikasiRequest extends Model
{
    public const STATUS_PENDING = 'Pending';

    public const STATUS_APPROVED = 'Lanjut';

    public const STATUS_CANCELLED = 'Batal';

    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_APPROVED,
        self::STATUS_CANCELLED,
    ];

    public const WORK_TYPES = [
        'Fabrikasi',
        'Jasa Fabrikasi',
    ];

    public const EXECUTOR_BMS = 'BMS';

    public const EXECUTOR_PKM = 'PKM';

    public const EXECUTORS = [
        self::EXECUTOR_BMS,
        self::EXECUTOR_PKM,
    ];

    public const STAGES = [
        'Material Plat & Profil',
        'Cutting & Bending',
        'Welding & Assembly',
        'Machining & Finishing',
        'QC & Siap Pasang',
    ];

    public const BOM_OK = 'OK';

    public const BOM_NO = 'NO';

    public const DRAWING_UPLOADED = 'Sudah Diunggah';

    public const DRAWING_NOT_UPLOADED = 'Belum Diunggah';

    public const SOURCE_ADMIN = 'admin';

    public const SOURCE_USER_PORTAL = 'user_portal';

    protected $table = 'schedule_fabrikasi_requests';

    protected $fillable = [
        'year',
        'plant',
        'plant_section',
        'unit',
        'work_type',
        'executor',
        'pic_user',
        'pic_phone',
        'notification',
        'order_no',
        'reservation',
        'material_no',
        'short_text',
        'long_text',
        'scope_of_work',
        'program',
        'equipment_id',
        'qty_bom',
        'uom_bom',
        'mrp_type',
        'rif',
        'mat_group',
        'lifetime',
        'usage_plan',
        'po_ref',
        'po_date',
        'qty',
        'uom',
        'price',
        'total_price',
        'drawing_path',
        'drawing_original_name',
        'drawing_status',
        'stage',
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
            'qty_bom' => 'float',
            'lifetime' => 'integer',
            'po_date' => 'date:Y-m-d',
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

    public function materials(): HasMany
    {
        return $this->hasMany(ScheduleFabrikasiMaterial::class, 'fabrikasi_request_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function notes(): HasMany
    {
        return $this->hasMany(ScheduleFabrikasiNote::class, 'reference_id')
            ->where('scope', ScheduleFabrikasiNote::SCOPE_REQUEST)
            ->orderByDesc('note_date')
            ->orderByDesc('id');
    }
}
