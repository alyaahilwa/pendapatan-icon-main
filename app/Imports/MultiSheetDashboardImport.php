<?php

namespace App\Imports;

use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\Import;
use Maatwebsite\Excel\Concerns\SkipsUnknownSheets;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Events\ImportFailed;

class MultiSheetDashboardImport implements Import, SkipsUnknownSheets, WithChunkReading, WithEvents, WithMultipleSheets
{
    /**
     * @var array<string, SourceSheetImport>
     */
    private array $sheetImports = [];

    /**
     * @param  array<string, array{name: string, importer: class-string<SourceSheetImport>, heading_row: int}>  $sheetPlan
     */
    public function __construct(
        private readonly int $importBatchId,
        private readonly array $sheetPlan,
    ) {}

    public function sheets(): array
    {
        foreach ($this->sheetPlan as $definition) {
            $importer = $definition['importer'];
            $this->sheetImports[$definition['name']] ??= new $importer(
                $this->importBatchId,
                $definition['heading_row'],
            );
        }

        return $this->sheetImports;
    }

    /**
     * @return array<string, array{rows_read: int, rows_stored: int, rows_skipped: array{empty_or_total: int}, unrecognized_sales: list<string>}>
     */
    public function importSummaries(): array
    {
        $summaries = [];
        foreach ($this->sheetImports as $sheetName => $importer) {
            $summaries[$sheetName] = $importer->importSummary();
        }

        return $summaries;
    }

    public function onUnknownSheet(string|int $sheetName): void {}

    public function chunkSize(): int
    {
        return (int) config('excel_mapping.chunk_size', 10000);
    }

    public function registerEvents(): array
    {
        return [
            ImportFailed::class => function (ImportFailed $event): void {
                Log::error('Excel reader failed before temporary-file cleanup.', [
                    'exception' => $event->getException(),
                ]);
            },
        ];
    }
}
