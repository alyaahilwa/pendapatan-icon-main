<?php

namespace App\Imports;

use App\Imports\Concerns\ParsesDashboardRows;
use App\Models\WeeklyRevenue;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class WeeklyRevenueImport implements SkipsEmptyRows, ToModel, WithChunkReading, WithHeadingRow
{
    use ParsesDashboardRows;

    public function __construct(private readonly string $segmen)
    {
        $this->segment($segmen);
    }

    public function model(array $row): ?Model
    {
        if ($this->isBlankOrTotal($row)) {
            return null;
        }

        foreach (['tahun', 'bulan', 'minggu_ke', 'tanggal_cutoff'] as $required) {
            if (! isset($row[$required]) || $row[$required] === '') {
                throw new InvalidArgumentException("Kolom {$required} wajib diisi pada sheet {$this->segmen}.");
            }
        }

        $month = (int) $row['bulan'];
        $week = (int) $row['minggu_ke'];

        if ($month < 1 || $month > 12 || $week < 1 || $week > 5) {
            throw new InvalidArgumentException('Bulan harus 1-12 dan minggu_ke harus 1-5.');
        }

        $identity = [
            'tahun' => (int) $row['tahun'],
            'bulan' => $month,
            'minggu_ke' => $week,
            'segmen' => $this->segmen,
        ];

        return WeeklyRevenue::updateOrCreate($identity, [
            'tanggal_cutoff' => $this->date($row['tanggal_cutoff']),
            'carry_over' => $this->amount($row['carry_over'] ?? 0),
            'new_revenue' => $this->amount($row['new_revenue'] ?? 0),
            'recurring_des' => $this->amount($row['recurring_des'] ?? 0),
            'baa_open' => $this->amount($row['baa_open'] ?? 0),
            'so_open' => $this->amount($row['so_open'] ?? 0),
            'catatan' => filled($row['catatan'] ?? null) ? trim((string) $row['catatan']) : null,
        ]);
    }

    public function chunkSize(): int
    {
        return 500;
    }
}
