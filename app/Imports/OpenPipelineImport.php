<?php

namespace App\Imports;

abstract class OpenPipelineImport extends SourceSheetImport
{
    public static function requiredHeaderAliases(): array
    {
        $headers = static::configuredHeaders('open');

        return [
            $headers['id_pa'],
            $headers['nama_pelanggan'],
            $headers['layanan'],
            $headers['harga_lama'],
            $headers['harga_baru'],
            $headers['selisih'],
            $headers['segmen'],
            $headers['sales'],
        ];
    }

    protected function attributes(array $row): array
    {
        $headers = static::configuredHeaders('open');
        $this->requireColumns(
            $row,
            [
                $headers['id_pa'],
                $headers['nama_pelanggan'],
                $headers['layanan'],
                $headers['harga_lama'],
                $headers['harga_baru'],
                $headers['selisih'],
                $headers['segmen'],
                $headers['sales'],
            ],
            $this->sheetName(),
        );

        return [
            'id_pa' => $this->text($this->value($row, $headers['id_pa'])),
            'nama_pelanggan' => $this->text($this->value($row, $headers['nama_pelanggan'])),
            'layanan' => $this->text($this->value($row, $headers['layanan'])),
            'harga_lama' => $this->money($this->value($row, $headers['harga_lama']), 'Harga Lama'),
            'harga_baru' => $this->money($this->value($row, $headers['harga_baru']), 'Harga Baru'),
            'selisih' => $this->money($this->value($row, $headers['selisih']), 'Selisih'),
            'segmen' => $this->segment($this->value($row, $headers['segmen']), 'Segmen'),
            'sales' => $this->salesName($this->value($row, $headers['sales'])),
            'tanggal' => $this->date($this->value($row, $headers['tanggal']), 'Tanggal'),
            'raw_data' => $this->rawData($row),
        ];
    }

    abstract protected function sheetName(): string;
}
