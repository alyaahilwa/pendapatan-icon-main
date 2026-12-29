<?php

namespace App\Imports;

use App\Models\PlnAktif;

class PlnAktifImport extends SourceSheetImport
{
    public static function requiredHeaderAliases(): array
    {
        $headers = static::configuredHeaders('active');

        return [$headers['harga_pelanggan']];
    }

    protected function attributes(array $row): array
    {
        return $this->activeAttributes($row);
    }

    protected function modelClass(): string
    {
        return PlnAktif::class;
    }

    protected function activeAttributes(array $row): array
    {
        $headers = static::configuredHeaders('active');
        $this->requireColumns($row, [$headers['harga_pelanggan']], $this->sheetName());

        return [
            'service_id' => $this->text($this->value($row, $headers['service_id'])),
            'customer_id' => $this->text($this->value($row, $headers['customer_id'])),
            'customer_name' => $this->text($this->value($row, $headers['customer_name'])),
            'harga_pelanggan' => $this->money($this->required($row, $headers['harga_pelanggan'], $this->sheetName()), 'Harga Pelanggan'),
            'sales' => $this->salesName($this->value($row, $headers['sales'])),
            'nama_produk' => $this->text($this->value($row, $headers['nama_produk'])),
            'tanggal_aktivasi' => $this->date($this->value($row, $headers['tanggal_aktivasi']), 'Tanggal Aktivasi'),
            'tanggal_akhir_kontrak' => $this->date($this->value($row, $headers['tanggal_akhir_kontrak']), 'Tanggal Akhir Kontrak'),
            'segmen_customer' => $this->text($this->value($row, $headers['segmen_customer'])),
            'segmen' => $this->sheetName() === 'PLN Aktif' ? 'PLN' : 'PUBLIK',
            'raw_data' => $this->rawData($row),
        ];
    }

    protected function sheetName(): string
    {
        return 'PLN Aktif';
    }

    protected function usesCachedFormulaResults(): bool
    {
        return true;
    }
}
