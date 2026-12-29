<?php

namespace App\Imports;

use App\Imports\Concerns\ParsesDashboardRows;
use App\Models\Sale;
use App\Models\SalesPerformance;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class SalesPerformanceImport implements SkipsEmptyRows, ToModel, WithChunkReading, WithHeadingRow
{
    use ParsesDashboardRows;

    public function model(array $row): ?Model
    {
        if ($this->isBlankOrTotal($row)) {
            return null;
        }

        foreach (['tahun', 'bulan', 'minggu_ke', 'segmen'] as $required) {
            if (! isset($row[$required]) || $row[$required] === '') {
                throw new InvalidArgumentException("Kolom {$required} wajib diisi pada sheet performa_sales.");
            }
        }

        $sale = isset($row['sale_id']) && $row['sale_id'] !== ''
            ? Sale::find((int) $row['sale_id'])
            : Sale::where('nama_sales', trim((string) ($row['nama_sales'] ?? '')))->first();

        if (! $sale) {
            throw new InvalidArgumentException('Sales tidak ditemukan. Pastikan sheet master_sales tersedia dan berisi nama_sales yang sama.');
        }

        $month = (int) $row['bulan'];
        $week = (int) $row['minggu_ke'];

        if ($month < 1 || $month > 12 || $week < 1 || $week > 5) {
            throw new InvalidArgumentException('Bulan harus 1-12 dan minggu_ke harus 1-5.');
        }

        return SalesPerformance::updateOrCreate([
            'tahun' => (int) $row['tahun'],
            'bulan' => $month,
            'minggu_ke' => $week,
            'sale_id' => $sale->id,
        ], [
            'segmen' => $this->segment($row['segmen']),
            'realisasi' => $this->amount($row['realisasi'] ?? 0),
            'recurring_des' => $this->amount($row['recurring_des'] ?? 0),
            'baa_open' => $this->amount($row['baa_open'] ?? 0),
            'so_open' => $this->amount($row['so_open'] ?? 0),
        ]);
    }

    public function chunkSize(): int
    {
        return 500;
    }
}
