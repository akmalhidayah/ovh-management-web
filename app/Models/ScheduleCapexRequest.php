<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ScheduleCapexRequest extends Model
{
    public const STATUS_PENDING = 'Pending';

    public const STATUS_APPROVED = 'Lanjut';

    public const STATUS_CANCELLED = 'Batal';

    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_APPROVED,
        self::STATUS_CANCELLED,
    ];

    public const BOM_OK = 'OK';

    public const BOM_NO = 'NO';

    public const PROCESS_CANCELLED = 'Dibatalkan';

    public const PROCUREMENT_PROCESSES = [
        'Tender',
        'Kontrak Rebricking',
        'Kontrak Area',
        'Kontrak Hydraulic',
        'Kontrak Lining',
        'Kontrak Penyambungan',
        'Penunjukan Langsung',
        'Pengadaan Langsung',
    ];

    public const SOURCE_ADMIN = 'admin';

    public const SOURCE_USER_PORTAL = 'user_portal';

    protected $table = 'schedule_capex_requests';

    protected $fillable = [
        'year',
        'plant',
        'plant_section',
        'unit',
        'project',
        'functional_location',
        'equipment_id',
        'qty_bom',
        'uom_bom',
        'mrp_type',
        'lifetime',
        'usage_plan',
        'notification',
        'order_no',
        'reservation',
        'material_no',
        'short_text',
        'long_text',
        'qty',
        'uom',
        'mat_group',
        'delivery',
        'warranty',
        'warranty_type',
        'coo',
        'drawing_path',
        'drawing_original_name',
        'po_ref',
        'po_date',
        'price',
        'total_price',
        'link',
        'pic',
        'bom_status',
        'rif',
        'qty_approved',
        'price_approved',
        'approved_total_price',
        'status',
        'process',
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
            'qty' => 'float',
            'delivery' => 'integer',
            'warranty' => 'integer',
            'po_date' => 'date:Y-m-d',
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
        return $this->hasMany(ScheduleCapexNote::class, 'reference_id')
            ->where('scope', ScheduleCapexNote::SCOPE_REQUEST)
            ->orderByDesc('note_date')
            ->orderByDesc('id');
    }
}
