<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ImportBatch extends Model
{
    protected $fillable = [
        'imported_by',
        'source_filename',
        'file_hash',
        'row_counts',
        'status',
        'file_size',
        'rows_read',
        'rows_stored',
        'rows_skipped',
        'anomalies',
        'sheet_totals',
        'started_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'row_counts' => 'array',
            'rows_read' => 'array',
            'rows_stored' => 'array',
            'rows_skipped' => 'array',
            'anomalies' => 'array',
            'sheet_totals' => 'array',
            'file_size' => 'integer',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function importer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'imported_by');
    }

    public function lkTransactions(): HasMany
    {
        return $this->hasMany(LkTransaction::class, 'import_batch_id');
    }

    public function plnAktifs(): HasMany
    {
        return $this->hasMany(PlnAktif::class, 'import_batch_id');
    }

    public function publikAktifs(): HasMany
    {
        return $this->hasMany(PublikAktif::class, 'import_batch_id');
    }

    public function baaOpens(): HasMany
    {
        return $this->hasMany(BaaOpen::class, 'import_batch_id');
    }

    public function soOpens(): HasMany
    {
        return $this->hasMany(SoOpen::class, 'import_batch_id');
    }

    public function potensiPubliks(): HasMany
    {
        return $this->hasMany(PotensiPublik::class, 'import_batch_id');
    }
}
