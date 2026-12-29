<?php

namespace App\Imports;

use App\Imports\Concerns\ParsesDashboardRows;
use App\Models\Sale;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class SalesImport implements SkipsEmptyRows, ToModel, WithChunkReading, WithHeadingRow
{
    use ParsesDashboardRows;

    public function model(array $row): ?Model
    {
        if ($this->isBlankOrTotal($row)) {
            return null;
        }

        $name = trim((string) ($row['nama_sales'] ?? ''));

        if ($name === '') {
            throw new InvalidArgumentException('Kolom nama_sales wajib diisi.');
        }

        $status = strtoupper(trim((string) ($row['status'] ?? 'AKTIF')));

        if (! in_array($status, ['AKTIF', 'NONAKTIF'], true)) {
            throw new InvalidArgumentException("Status sales {$name} harus AKTIF atau NONAKTIF.");
        }

        return Sale::updateOrCreate(
            ['nama_sales' => $name],
            ['status' => $status],
        );
    }

    public function chunkSize(): int
    {
        return 500;
    }
}
