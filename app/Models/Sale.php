<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sale extends Model
{
    protected $fillable = [
        'nama_sales',
        'status',
    ];

    public function performances(): HasMany
    {
        return $this->hasMany(SalesPerformance::class);
    }
}
