<?php

namespace App\Imports;

use App\Models\PublikAktif;

class PublikAktifImport extends PlnAktifImport
{
    protected function modelClass(): string
    {
        return PublikAktif::class;
    }

    protected function activeAttributes(array $row): array
    {
        $headers = static::configuredHeaders('active');
        $publicHeaders = static::configuredHeaders('publik_active');
        $this->requireColumns($row, [$headers['harga_pelanggan']], 'Publik Aktif');

        return parent::activeAttributes($row) + [
            'segmen' => 'PUBLIK',
            'konfirm_2027' => $this->text($this->value($row, $publicHeaders['konfirm_2027'])),
        ];
    }

    protected function sheetName(): string
    {
        return 'Publik Aktif';
    }
}
