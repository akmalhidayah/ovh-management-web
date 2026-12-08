<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OverhaulScheduleRevision extends Model
{
    public const KIND_OVERHAUL = 'overhaul';

    public const KIND_BARANG = 'barang';

    public const KIND_JASA = 'jasa';

    public const KINDS = [self::KIND_OVERHAUL, self::KIND_BARANG, self::KIND_JASA];

    protected $fillable = [
        'kind',
        'year',
        'revision_no',
        'lock_version',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'revision_no' => 'integer',
            'lock_version' => 'integer',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(OverhaulScheduleItem::class, 'revision_id')->orderBy('position')->orderBy('id');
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
