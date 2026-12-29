<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BaaOpen extends Model
{
    protected $fillable = [
        'id_pa', 'nama_pelanggan', 'layanan', 'harga_lama',
        'harga_baru', 'selisih', 'segmen', 'sales', 'tanggal', 'import_batch_id', 'raw_data',
    ];

    protected function casts(): array
    {
        return [
            'harga_lama' => 'decimal:2',
            'harga_baru' => 'decimal:2',
            'selisih' => 'decimal:2',
            'tanggal' => 'date',
            'raw_data' => 'array',
        ];
    }

    public function importBatch(): BelongsTo
    {
        return $this->belongsTo(ImportBatch::class);
    }
}
