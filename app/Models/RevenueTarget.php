<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RevenueTarget extends Model
{
    protected $fillable = [
        'tahun',
        'segmen',
        'target_nominal',
        'frekuensi',
        'periode_mulai',
    ];

    protected function casts(): array
    {
        return [
            'tahun' => 'integer',
            'bulan' => 'integer',
            'target_nominal' => 'decimal:2',
            'periode_mulai' => 'date',
        ];
    }
}
