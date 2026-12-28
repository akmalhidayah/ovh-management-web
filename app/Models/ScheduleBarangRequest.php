<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ScheduleBarangRequest extends Model
{
    public const STATUS_APPROVED = 'Lanjut';

    public const STATUS_PENDING = 'Pending';

    public const STATUS_CANCELLED = 'Batal';

    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_APPROVED,
        self::STATUS_CANCELLED,
    ];

    public const STAGES = [
        'Tahap 2',
        'Tahap 1',
        'Fire bricks',
        'Castable',
        'Anchor',
    ];

    public const BRAND_POLICIES = [
        'Open Brand',
        'Specific Brand',
        'Sama dengan Existing',
        'OEM',
    ];

    public const BOM_OK = 'OK';

    public const BOM_NO = 'NO';

    public const SOURCE_ADMIN = 'admin';

    public const SOURCE_USER_PORTAL = 'user_portal';

    protected $table = 'schedule_barang_requests';

    protected $fillable = [
        'year',
        'plant',
        'plant_section',
        'unit',
        'program',
        'equipment_id',
        'functional_location',
        'equipment_description',
        'qty_bom',
        'uom_bom',
        'lifetime',
        'usage_plan',
        'mat_group',
        'mat_group_description',
        'mrp_type',
        'equipment_type',
        'notification',
        'order_no',
        'reservation',
        'material_no',
        'short_text',
        'long_text',
        'qty',
        'uom',
        'brand_policy',
        'brand_reference',
        'delivery',
        'warranty',
        'warranty_type',
        'coo',
        'documents',
        'drawing_path',
        'drawing_original_name',
        'po_ref',
        'po_date',
        'price',
        'link',
        'total_price',
        'bom_status',
        'material_category',
        'qty_approved',
        'price_approved',
        'approved_total_price',
        'status',
        'stage',
        'category',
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
            'po_date' => 'date',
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
        return $this->hasMany(ScheduleBarangNote::class, 'reference_id')
            ->where('scope', ScheduleBarangNote::SCOPE_REQUEST);
    }
}
