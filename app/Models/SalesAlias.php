<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SalesAlias extends Model
{
    protected $fillable = [
        'alias',
        'nama_kanonis',
        'pic',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'aktif' => 'boolean',
        ];
    }
}
