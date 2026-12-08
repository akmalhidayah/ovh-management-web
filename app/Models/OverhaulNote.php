<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class OverhaulNote extends Model
{
    use SoftDeletes;

    public const CONTEXTS = ['overhaul', 'barang', 'jasa'];

    public const MAX_LENGTH = 500;

    protected $fillable = [
        'context',
        'note_date',
        'body',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'note_date' => 'date:Y-m-d',
        ];
    }
}
