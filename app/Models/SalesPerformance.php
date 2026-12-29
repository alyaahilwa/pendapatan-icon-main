<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalesPerformance extends Model
{
    protected $fillable = [
        'tahun',
        'bulan',
        'minggu_ke',
        'sale_id',
        'segmen',
        'realisasi',
        'recurring_des',
        'baa_open',
        'so_open',
    ];

    protected function casts(): array
    {
        return [
            'tahun' => 'integer',
            'bulan' => 'integer',
            'minggu_ke' => 'integer',
            'realisasi' => 'decimal:2',
            'recurring_des' => 'decimal:2',
            'baa_open' => 'decimal:2',
            'so_open' => 'decimal:2',
        ];
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }
}
