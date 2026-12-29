<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WeeklyRevenue extends Model
{
    protected $fillable = [
        'tahun',
        'bulan',
        'minggu_ke',
        'tanggal_cutoff',
        'segmen',
        'carry_over',
        'new_revenue',
        'recurring_des',
        'baa_open',
        'so_open',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'tahun' => 'integer',
            'bulan' => 'integer',
            'minggu_ke' => 'integer',
            'tanggal_cutoff' => 'date',
            'carry_over' => 'decimal:2',
            'new_revenue' => 'decimal:2',
            'recurring_des' => 'decimal:2',
            'baa_open' => 'decimal:2',
            'so_open' => 'decimal:2',
        ];
    }
}
