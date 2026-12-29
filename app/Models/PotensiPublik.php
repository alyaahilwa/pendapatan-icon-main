<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PotensiPublik extends Model
{
    protected $fillable = [
        'nomor', 'pic', 'segmen_lokasi', 'project', 'target',
        'priority', 'potensi_revenue_teks_asli', 'nominal_revenue', 'satuan_periode',
        'estimasi_revenue_2027', 'report_date', 'next_report', 'progress_status',
        'next_to_do', 'issue', 'segmen', 'sales', 'import_batch_id', 'raw_data',
    ];

    protected function casts(): array
    {
        return [
            'nomor' => 'integer',
            'nominal_revenue' => 'decimal:2',
            'estimasi_revenue_2027' => 'decimal:2',
            'report_date' => 'date',
            'next_report' => 'date',
            'raw_data' => 'array',
        ];
    }

    public function importBatch(): BelongsTo
    {
        return $this->belongsTo(ImportBatch::class);
    }
}
