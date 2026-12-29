<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PublikAktif extends Model
{
    protected $fillable = [
        'service_id', 'customer_id', 'customer_name', 'harga_pelanggan',
        'sales', 'nama_produk', 'tanggal_aktivasi', 'tanggal_akhir_kontrak',
        'segmen_customer', 'segmen', 'import_batch_id', 'konfirm_2027', 'raw_data',
    ];

    protected function casts(): array
    {
        return [
            'harga_pelanggan' => 'decimal:2',
            'tanggal_aktivasi' => 'date',
            'tanggal_akhir_kontrak' => 'date',
            'raw_data' => 'array',
        ];
    }

    public function importBatch(): BelongsTo
    {
        return $this->belongsTo(ImportBatch::class);
    }
}
