<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScheduleSubmissionPeriod extends Model
{
    public const MODULE_BARANG = 'barang';

    public const MODULE_JASA = 'jasa';

    public const MODULE_CAPEX = 'capex';

    public const MODULE_FABRIKASI = 'fabrikasi';

    public const MODULE_PGO = 'pgo';

    public const MODULES = [
        self::MODULE_BARANG,
        self::MODULE_JASA,
        self::MODULE_CAPEX,
        self::MODULE_FABRIKASI,
        self::MODULE_PGO,
    ];

    public const MODULE_LABELS = [
        self::MODULE_BARANG => 'Pengadaan Barang',
        self::MODULE_JASA => 'Pengadaan Jasa',
        self::MODULE_CAPEX => 'Pengadaan Capex',
        self::MODULE_FABRIKASI => 'Fabrikasi',
        self::MODULE_PGO => 'Pekerjaan PGO & TS',
    ];

    protected $table = 'schedule_submission_periods';

    protected $fillable = [
        'year',
        'module',
        'is_open',
        'opens_at',
        'closes_at',
        'announcement',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'is_open' => 'boolean',
            'opens_at' => 'datetime',
            'closes_at' => 'datetime',
        ];
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
