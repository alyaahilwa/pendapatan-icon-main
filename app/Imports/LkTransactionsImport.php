<?php

namespace App\Imports;

use App\Models\LkTransaction;

class LkTransactionsImport extends SourceSheetImport
{
    public static function requiredHeaderAliases(): array
    {
        $headers = static::configuredHeaders('lk');

        return [
            $headers['bulan_posting'],
            $headers['segmen'],
            $headers['grand_total'],
        ];
    }

    protected function attributes(array $row): array
    {
        $headers = static::configuredHeaders('lk');
        $this->requireColumns($row, [
            $headers['bulan_posting'],
            $headers['segmen'],
            $headers['grand_total'],
        ], $this->sheetName());
        $period = $this->period($this->required($row, $headers['bulan_posting'], $this->sheetName()), 'Bulan Posting');

        return [
            'tahun' => $period['tahun'],
            'bulan' => $period['bulan'],
            'segmen' => $this->segment($this->required($row, $headers['segmen'], $this->sheetName()), 'Segmen'),
            'customer_id' => $this->text($this->value($row, $headers['customer_id'])),
            'customer_name' => $this->text($this->value($row, $headers['customer_name'])),
            'sbu_name' => $this->text($this->value($row, $headers['sbu_name'])),
            'kp_name' => $this->text($this->value($row, $headers['kp_name'])),
            'sbu_code' => $this->text($this->value($row, $headers['sbu_code'])),
            'grand_total' => $this->money($this->required($row, $headers['grand_total'], $this->sheetName()), 'Grand Total'),
            'segmenicon' => $this->text($this->value($row, $headers['segmenicon'])),
            'org_dev' => $this->text($this->value($row, $headers['org_dev'])),
            'kode_vp' => $this->text($this->value($row, $headers['kode_vp'])),
            'service_id' => $this->text($this->value($row, $headers['service_id'])),
            'text_id_pel' => $this->text($this->value($row, $headers['text_id_pel'])),
            'tanggal_aktivasi' => $this->date($this->value($row, $headers['tanggal_aktivasi']), 'Tanggal Aktivasi'),
            'co_nr' => $this->text($this->value($row, $headers['co_nr'])),
            'icon_product' => $this->text($this->value($row, $headers['icon_product'])),
            'sales' => $this->salesName($this->value($row, $headers['sales'])),
            'raw_data' => $this->rawData($row),
        ];
    }

    protected function modelClass(): string
    {
        return LkTransaction::class;
    }

    protected function sheetName(): string
    {
        return 'LK Jan-Nov';
    }
}
