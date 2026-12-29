<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LkTransaction extends Model
{
    protected $fillable = [
        'tahun', 'bulan', 'segmen', 'customer_id', 'customer_name',
        'sbu_name', 'kp_name', 'sbu_code', 'grand_total', 'segmenicon', 'org_dev',
        'kode_vp', 'service_id', 'text_id_pel', 'tanggal_aktivasi', 'co_nr',
        'icon_product', 'sales', 'import_batch_id', 'raw_data',
    ];

    protected function casts(): array
    {
        return [
            'tahun' => 'integer',
            'bulan' => 'integer',
            'grand_total' => 'decimal:2',
            'tanggal_aktivasi' => 'date',
            'raw_data' => 'array',
        ];
    }

    public function importBatch(): BelongsTo
    {
        return $this->belongsTo(ImportBatch::class);
    }
}
