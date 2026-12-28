<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScheduleFabrikasiMaterial extends Model
{
    protected $table = 'schedule_fabrikasi_materials';

    protected $fillable = [
        'fabrikasi_request_id',
        'material_no',
        'description',
        'qty',
        'uom',
        'unit_price',
        'total_price',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'fabrikasi_request_id' => 'integer',
            'qty' => 'float',
            'unit_price' => 'float',
            'total_price' => 'float',
            'sort_order' => 'integer',
        ];
    }

    public function fabrikasiRequest(): BelongsTo
    {
        return $this->belongsTo(ScheduleFabrikasiRequest::class, 'fabrikasi_request_id');
    }
}
