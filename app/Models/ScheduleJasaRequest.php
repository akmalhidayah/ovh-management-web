<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ScheduleJasaRequest extends Model
{
    public const STATUS_APPROVED = 'Lanjut';

    public const STATUS_PENDING = 'Pending';

    public const STATUS_CANCELLED = 'Batal';

    public const STATUS_INTERNAL = ['PGO', 'TS', 'BMS'];

    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_APPROVED,
        'PGO',
        'TS',
        'BMS',
        self::STATUS_CANCELLED,
    ];

    public const PROCUREMENT_PROCESSES = [
        'Tender',
        'Kontrak Area',
        'Bengkel Mesin',
        'Kontrak Rebricking',
        'Kontrak Hydraulic',
        'Kontrak Penyambungan',
        'Kontrak BMS',
        'Kontrak Lining',
    ];

    public const PROCESS_CANCELLED = 'Dibatalkan';

    public const SOURCE_ADMIN = 'admin';

    public const SOURCE_USER_PORTAL = 'user_portal';

    protected $table = 'schedule_jasa_requests';

    protected $fillable = [
        'year',
        'plant',
        'area',
        'functional_location',
        'equipment_name',
        'equipment_id',
        'unit',
        'notification',
        'description',
        'duration',
        'uom_duration',
        'qty',
        'uom_qty',
        'price',
        'total_price',
        'duration_approved',
        'uom_duration_approved',
        'qty_approved',
        'uom_qty_approved',
        'price_approved',
        'evaluated_total_price',
        'approved_total_price',
        'status',
        'process',
        'detail',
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
            'duration' => 'float',
            'qty' => 'float',
            'price' => 'float',
            'total_price' => 'float',
            'duration_approved' => 'float',
            'qty_approved' => 'float',
            'price_approved' => 'float',
            'evaluated_total_price' => 'float',
            'approved_total_price' => 'float',
            'is_draft' => 'boolean',
            'evaluated_at' => 'datetime',
        ];
    }

    public static function isInternalStatus(string $status): bool
    {
        return in_array($status, self::STATUS_INTERNAL, true);
    }

    public static function hasEvaluationStatus(string $status): bool
    {
        return $status === self::STATUS_APPROVED || self::isInternalStatus($status);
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
        return $this->hasMany(ScheduleJasaNote::class, 'reference_id')
            ->where('scope', ScheduleJasaNote::SCOPE_REQUEST);
    }
}
