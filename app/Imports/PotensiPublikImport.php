<?php

namespace App\Imports;

use App\Models\PotensiPublik;

class PotensiPublikImport extends SourceSheetImport
{
    public static function requiredHeaderAliases(): array
    {
        $headers = static::configuredHeaders('potensi');

        return [
            $headers['nomor'],
            $headers['pic'],
            $headers['project'],
            $headers['nominal_revenue'],
            $headers['estimasi_revenue_2027'],
            $headers['report_date'],
            $headers['next_report'],
        ];
    }

    protected function attributes(array $row): array
    {
        $headers = static::configuredHeaders('potensi');
        $this->requireColumns(
            $row,
            [
                $headers['nomor'],
                $headers['pic'],
                $headers['project'],
                $headers['nominal_revenue'],
                $headers['estimasi_revenue_2027'],
                $headers['report_date'],
                $headers['next_report'],
            ],
            $this->sheetName(),
        );

        $pic = $this->value($row, $headers['pic']);

        return [
            'nomor' => $this->integer($this->value($row, $headers['nomor'])),
            'pic' => $this->text($pic),
            'segmen_lokasi' => $this->text($this->value($row, $headers['segmen_lokasi'])),
            'project' => $this->text($this->value($row, $headers['project'])),
            'target' => $this->text($this->value($row, $headers['target'])),
            'priority' => $this->text($this->value($row, $headers['priority'])),
            'potensi_revenue_teks_asli' => $this->text($this->value($row, $headers['potensi_revenue_teks_asli'])),
            'nominal_revenue' => $this->money($this->value($row, $headers['nominal_revenue']), 'Nominal Revenue'),
            'satuan_periode' => $this->text($this->value($row, $headers['satuan_periode'])),
            'estimasi_revenue_2027' => $this->money($this->value($row, $headers['estimasi_revenue_2027']), 'Estimasi Revenue 2027'),
            'report_date' => $this->date($this->value($row, $headers['report_date']), 'Report Date'),
            'next_report' => $this->date($this->value($row, $headers['next_report']), 'Next Report'),
            'progress_status' => $this->text($this->value($row, $headers['progress_status'])),
            'next_to_do' => $this->text($this->value($row, $headers['next_to_do'])),
            'issue' => $this->text($this->value($row, $headers['issue'])),
            'segmen' => 'PUBLIK',
            'sales' => $this->salesName($this->value($row, $headers['sales'], $pic)),
            'raw_data' => $this->rawData($row),
        ];
    }

    protected function modelClass(): string
    {
        return PotensiPublik::class;
    }

    protected function sheetName(): string
    {
        return 'Potensi Publik';
    }

    protected function usesCachedFormulaResults(): bool
    {
        return true;
    }

    private function integer(mixed $value): ?int
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }

        if (! preg_match('/^\d+$/', trim((string) $value))) {
            throw new \InvalidArgumentException('Kolom No pada Potensi Publik harus berupa bilangan bulat.');
        }

        return (int) $value;
    }
}
