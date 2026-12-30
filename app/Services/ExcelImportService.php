<?php

namespace App\Services;

use App\Imports\MultiSheetDashboardImport;
use App\Imports\SourceSheetImport;
use App\Models\ImportBatch;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\IReadFilter;
use SimpleXMLElement;
use Throwable;
use ZipArchive;

class ExcelImportService
{
    private const MAX_SHEET_XML_BYTES = 188743680;

    private const MIN_IMPORT_MEMORY_BYTES = 805306368;

    private const MEMORY_OVERHEAD_FACTOR = 5;

    /**
     * @return array{import: ImportBatch, duplicate: bool}
     */
    public function import(UploadedFile $file, User $user): array
    {
        $fileHash = null;
        $startedAt = now();
        $fileSize = (int) $file->getSize();
        $previousMemoryLimit = ini_get('memory_limit') ?: '128M';
        $restoreMemoryLimit = false;

        if (function_exists('set_time_limit')) {
            @set_time_limit(300);
        }

        try {
            $path = $file->getRealPath();
            if (! is_string($path)) {
                throw new \InvalidArgumentException('File workbook sementara tidak dapat dibaca.');
            }

            $fileHash = hash_file('sha256', $path);
            if ($fileHash === false) {
                throw new \InvalidArgumentException('File workbook gagal dibaca untuk verifikasi duplikasi.');
            }

            $extension = strtolower($file->getClientOriginalExtension());
            $workbook = $this->inspectWorkbook($path, $extension);
            $xlsxReader = $extension === 'xlsx' ? new XlsxStreamReader($path) : null;

            try {
                if ($xlsxReader === null) {
                    $restoreMemoryLimit = $this->raiseMemoryLimit($workbook['max_xml_size'], $previousMemoryLimit);
                    $sheetPlan = $this->detectHeaderRows($path, $workbook['sheets']);
                    config(['excel.imports.read_only' => true]);
                } else {
                    $sheetPlan = $this->detectHeaderRowsXlsx($xlsxReader, $workbook['sheets']);
                }

                return DB::transaction(function () use ($file, $fileHash, $fileSize, $startedAt, $user, $sheetPlan, $xlsxReader): array {
                    $duplicate = ImportBatch::query()
                        ->where('file_hash', $fileHash)
                        ->where('status', 'completed')
                        ->latest('id')
                        ->first();

                    if ($duplicate !== null) {
                        return ['import' => $duplicate, 'duplicate' => true];
                    }

                    $batch = ImportBatch::query()->create([
                        'imported_by' => $user->getKey(),
                        'source_filename' => $file->getClientOriginalName(),
                        'file_hash' => $fileHash,
                        'row_counts' => [],
                        'status' => 'processing',
                        'file_size' => $fileSize,
                        'rows_read' => [],
                        'rows_stored' => [],
                        'rows_skipped' => [],
                        'anomalies' => [],
                        'sheet_totals' => [],
                        'started_at' => $startedAt,
                    ]);

                    if ($xlsxReader !== null) {
                        $importSummaries = $this->importXlsxSheets($xlsxReader, (int) $batch->getKey(), $sheetPlan);
                    } else {
                        $workbookImport = new MultiSheetDashboardImport((int) $batch->getKey(), $sheetPlan);
                        Excel::import($workbookImport, $file);
                        $importSummaries = $workbookImport->importSummaries();
                    }
                    $rowCounts = [];
                    $rowsRead = [];
                    $rowsSkipped = [];
                    $sheetTotals = [];
                    $unknownSales = [];

                    foreach ($sheetPlan as $sheetKey => $definition) {
                        $sheetName = $definition['name'];
                        $summary = $importSummaries[$sheetName] ?? [
                            'rows_read' => 0,
                            'rows_stored' => 0,
                            'rows_skipped' => ['empty_or_total' => 0],
                            'unrecognized_sales' => [],
                        ];
                        $stored = DB::table($definition['table'])
                            ->where('import_batch_id', $batch->getKey())
                            ->count();

                        $rowCounts[$sheetName] = $stored;
                        $rowsRead[$sheetName] = $summary['rows_read'];
                        $rowsSkipped[$sheetName] = $summary['rows_skipped'];
                        $unknownSales = array_merge($unknownSales, $summary['unrecognized_sales']);
                        $sheetTotals[$sheetName] = [];

                        foreach ($definition['amount_columns'] as $amountColumn) {
                            $sheetTotals[$sheetName][$amountColumn] = (string) (DB::table($definition['table'])
                                ->where('import_batch_id', $batch->getKey())
                                ->selectRaw('COALESCE(SUM('.DB::getQueryGrammar()->wrap($amountColumn).'), 0) AS total')
                                ->value('total') ?? '0.00');
                        }
                    }

                    $duplicateIds = DB::table('baa_opens as baa')
                        ->join('so_opens as so', 'so.id_pa', '=', 'baa.id_pa')
                        ->where('baa.import_batch_id', $batch->getKey())
                        ->where('so.import_batch_id', $batch->getKey())
                        ->whereNotNull('baa.id_pa')
                        ->where('baa.id_pa', '<>', '')
                        ->distinct()
                        ->pluck('baa.id_pa')
                        ->all();

                    $batch->update([
                        'row_counts' => $rowCounts,
                        'rows_read' => $rowsRead,
                        'rows_stored' => $rowCounts,
                        'rows_skipped' => $rowsSkipped,
                        'anomalies' => [
                            'unrecognized_sales' => array_values(array_unique($unknownSales)),
                            'duplicate_id_pa_baa_so' => $duplicateIds,
                        ],
                        'sheet_totals' => $sheetTotals,
                        'status' => 'completed',
                        'completed_at' => now(),
                    ]);

                    return ['import' => $batch->fresh(), 'duplicate' => false];
                }, attempts: 3);
            } finally {
                $xlsxReader?->close();
            }
        } catch (Throwable $exception) {
            if (is_string($fileHash)) {
                try {
                    ImportBatch::query()->create([
                        'imported_by' => $user->getKey(),
                        'source_filename' => $file->getClientOriginalName(),
                        'file_hash' => $fileHash,
                        'row_counts' => [],
                        'status' => 'failed',
                        'file_size' => $fileSize,
                        'rows_read' => [],
                        'rows_stored' => [],
                        'rows_skipped' => [],
                        'anomalies' => [
                            'failure_type' => class_basename($exception),
                            'message' => $exception instanceof \InvalidArgumentException
                                ? $exception->getMessage()
                                : 'Import dibatalkan; periksa log aplikasi untuk detail.',
                        ],
                        'sheet_totals' => [],
                        'started_at' => $startedAt,
                        'completed_at' => now(),
                    ]);
                } catch (Throwable $recordException) {
                    Log::error('Failed to persist failed workbook batch.', [
                        'exception' => $recordException,
                        'original_exception' => $exception,
                    ]);
                }
            }

            throw $exception;
        } finally {
            if ($restoreMemoryLimit && ini_set('memory_limit', $previousMemoryLimit) === false) {
                Log::warning('Unable to restore PHP memory_limit after workbook import.', [
                    'memory_limit' => $previousMemoryLimit,
                ]);
            }
        }
    }

    /**
     * @return array{max_xml_size: int, sheets: array<string, array{name: string, importer: class-string<SourceSheetImport>, table: string, amount_columns: list<string>, heading_row: int, xml_size: int}>}
     */
    private function inspectWorkbook(string $path, string $extension): array
    {
        $metadata = $extension === 'xlsx'
            ? $this->xlsxSheetMetadata($path)
            : $this->legacySheetMetadata($path);

        $byNormalizedName = [];
        foreach ($metadata as $sheet) {
            $normalized = $this->normalizeSheetName($sheet['name']);
            if (isset($byNormalizedName[$normalized])) {
                throw new \InvalidArgumentException(
                    'Nama sheet workbook tidak unik setelah normalisasi: '.$sheet['name'].'.',
                );
            }

            $byNormalizedName[$normalized] = $sheet;
        }

        $sheetPlan = [];
        $maxXmlSize = 0;
        foreach (config('excel_mapping.sheets', []) as $requiredName => $definition) {
            $sheetMatches = [];
            if (isset($definition['prefix'])) {
                $prefix = $this->normalizeSheetName(rtrim($definition['prefix']));
                $sheetMatches = array_filter(
                    $metadata,
                    fn (array $sheet): bool => preg_match(
                        '/^'.preg_quote($prefix, '/').'\s+\S/u',
                        $this->normalizeSheetName($sheet['name']),
                    ) === 1,
                );
            } else {
                foreach ($definition['aliases'] as $alias) {
                    $normalizedAlias = $this->normalizeSheetName($alias);
                    if (isset($byNormalizedName[$normalizedAlias])) {
                        $sheetMatches[] = $byNormalizedName[$normalizedAlias];
                    }
                }
            }

            if (count($sheetMatches) !== 1) {
                $found = array_map(static fn (array $sheet): string => $sheet['name'], $metadata);
                $expectedName = $definition['prefix'] ?? $definition['name'];

                throw new \InvalidArgumentException(
                    "Sheet wajib \"{$expectedName}\" tidak ditemukan atau namanya ambigu. Sheet terbaca: ".
                    ($found === [] ? '(tidak ada)' : implode(', ', $found)).'.',
                );
            }

            $sheet = array_values($sheetMatches)[0];
            if ($sheet['xml_size'] > self::MAX_SHEET_XML_BYTES) {
                throw new \InvalidArgumentException(
                    'Sheet "'.$sheet['name'].'" terlalu besar untuk dibaca dengan aman ('.
                    number_format($sheet['xml_size'] / 1048576, 1).' MiB XML).',
                );
            }

            $maxXmlSize = max($maxXmlSize, $sheet['xml_size']);
            $sheetPlan[$requiredName] = [
                'name' => $sheet['name'],
                'member' => $sheet['member'],
                'importer' => $definition['importer'],
                'table' => $definition['table'],
                'amount_columns' => $definition['amount_columns'],
                'heading_row' => 1,
                'xml_size' => $sheet['xml_size'],
            ];
        }

        return ['max_xml_size' => $maxXmlSize, 'sheets' => $sheetPlan];
    }

    /**
     * @return list<array{name: string, member: string, xml_size: int}>
     */
    private function xlsxSheetMetadata(string $path): array
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new \InvalidArgumentException('File bukan workbook XLSX yang valid atau arsipnya rusak.');
        }

        try {
            $workbookContents = $zip->getFromName('xl/workbook.xml');
            $relationshipContents = $zip->getFromName('xl/_rels/workbook.xml.rels');
            if (! is_string($workbookContents) || ! is_string($relationshipContents)) {
                throw new \InvalidArgumentException('Workbook XLSX tidak memiliki daftar sheet yang dapat dibaca.');
            }

            $workbook = $this->parseXml($workbookContents, 'workbook');
            $relationships = $this->parseXml($relationshipContents, 'relasi sheet');
            $targets = [];
            foreach ($relationships->children('http://schemas.openxmlformats.org/package/2006/relationships')->Relationship as $relationship) {
                $attributes = $relationship->attributes();
                $targets[(string) $attributes['Id']] = (string) $attributes['Target'];
            }

            $result = [];
            foreach ($workbook->children('http://schemas.openxmlformats.org/spreadsheetml/2006/main')->sheets->sheet ?? [] as $sheet) {
                $attributes = $sheet->attributes();
                $relationAttributes = $sheet->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships');
                $name = trim((string) $attributes['name']);
                $target = $targets[(string) $relationAttributes['id']] ?? null;

                if ($name === '' || ! is_string($target) || $target === '') {
                    throw new \InvalidArgumentException('Workbook XLSX memiliki metadata sheet yang tidak valid.');
                }

                $member = $this->worksheetMemberPath($target);
                $stat = $zip->statName($member, ZipArchive::FL_NOCASE);
                if ($stat === false) {
                    throw new \InvalidArgumentException("Data XML untuk sheet \"{$name}\" tidak ditemukan.");
                }

                $result[] = ['name' => $name, 'member' => $member, 'xml_size' => (int) $stat['size']];
            }

            return $result;
        } finally {
            $zip->close();
        }
    }

    /**
     * @return list<array{name: string, member: string, xml_size: int}>
     */
    private function legacySheetMetadata(string $path): array
    {
        try {
            $names = IOFactory::createReaderForFile($path)->listWorksheetNames($path);
        } catch (Throwable $exception) {
            throw new \InvalidArgumentException('File bukan workbook XLS yang valid atau arsipnya rusak.', previous: $exception);
        }

        return array_map(static fn (string $name): array => [
            'name' => $name,
            'member' => '',
            'xml_size' => 0,
        ], $names);
    }

    private function parseXml(string $contents, string $description): SimpleXMLElement
    {
        $previousErrorMode = libxml_use_internal_errors(true);
        try {
            $xml = simplexml_load_string($contents, SimpleXMLElement::class, LIBXML_NONET | LIBXML_COMPACT);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousErrorMode);
        }

        if (! $xml instanceof SimpleXMLElement) {
            throw new \InvalidArgumentException("Metadata {$description} pada workbook rusak.");
        }

        return $xml;
    }

    private function worksheetMemberPath(string $target): string
    {
        $target = str_replace('\\', '/', $target);
        if (str_starts_with($target, '/')) {
            return ltrim($target, '/');
        }

        return str_starts_with($target, 'xl/') ? $target : 'xl/'.$target;
    }

    private function normalizeSheetName(string $name): string
    {
        return mb_strtolower(preg_replace('/\s+/u', ' ', trim($name)) ?? trim($name));
    }

    /**
     * @param  array<string, array{name: string, member: string, importer: class-string<SourceSheetImport>, table: string, amount_columns: list<string>, heading_row: int, xml_size: int}>  $sheets
     * @return array<string, array{name: string, member: string, importer: class-string<SourceSheetImport>, table: string, amount_columns: list<string>, heading_row: int, xml_size: int}>
     */
    private function detectHeaderRowsXlsx(XlsxStreamReader $reader, array $sheets): array
    {
        $headerScanRows = (int) config('excel_mapping.header_scan_rows', 30);

        foreach ($sheets as $requiredName => &$definition) {
            $importer = $definition['importer'];
            $expectedHeaders = $importer::requiredHeaderAliases();
            $bestRow = 0;
            $bestMatches = -1;
            $bestHeaders = [];
            $matchedRow = null;

            $reader->eachRow($definition['member'], function (int $rowNumber, array $cells) use (
                $expectedHeaders,
                &$bestRow,
                &$bestMatches,
                &$bestHeaders,
                &$matchedRow,
            ): bool {
                $foundHeaders = [];
                $normalizedHeaders = [];

                foreach ($cells as $value) {
                    if (! is_scalar($value) || trim((string) $value) === '') {
                        continue;
                    }

                    $header = trim((string) $value);
                    $foundHeaders[] = $header;
                    $normalizedHeaders[] = Str::slug($header, '_');
                }

                $matched = 0;
                foreach ($expectedHeaders as $aliases) {
                    foreach ($aliases as $alias) {
                        if (in_array(Str::slug($alias, '_'), $normalizedHeaders, true)) {
                            $matched++;
                            break;
                        }
                    }
                }

                if ($matched > $bestMatches) {
                    $bestRow = $rowNumber;
                    $bestMatches = $matched;
                    $bestHeaders = $foundHeaders;
                }

                if ($matched === count($expectedHeaders)) {
                    $matchedRow = $rowNumber;

                    return false;
                }

                return true;
            }, $headerScanRows);

            if ($matchedRow === null) {
                throw new \InvalidArgumentException(
                    'Header tidak sesuai pada sheet "'.$definition['name'].'" dalam 1-'.$headerScanRows.
                    '. Diharapkan: '.implode('; ', array_map(
                        static fn (array $aliases): string => implode(' / ', $aliases),
                        $expectedHeaders,
                    )).'. Baris kandidat '.$bestRow.' terbaca: '.
                    ($bestHeaders === [] ? '(kosong)' : implode(', ', $bestHeaders)).'.',
                );
            }

            $definition['heading_row'] = $matchedRow;
        }
        unset($definition);

        return $sheets;
    }

    /**
     * @param  array<string, array{name: string, member: string, importer: class-string<SourceSheetImport>, table: string, amount_columns: list<string>, heading_row: int, xml_size: int}>  $sheetPlan
     * @return array<string, array{rows_read: int, rows_stored: int, rows_skipped: array{empty_or_total: int}, unrecognized_sales: list<string>}>
     */
    private function importXlsxSheets(XlsxStreamReader $reader, int $batchId, array $sheetPlan): array
    {
        $summaries = [];
        $insertChunkSize = min(500, max(100, (int) config('excel_mapping.batch_size', 500)));
        $timestamp = now()->format('Y-m-d H:i:s');

        foreach ($sheetPlan as $definition) {
            $importerClass = $definition['importer'];
            /** @var SourceSheetImport $importer */
            $importer = new $importerClass($batchId, $definition['heading_row']);
            $headingRow = $definition['heading_row'];
            $table = $definition['table'];

            /** @var array<int, string> $headersByCol */
            $headersByCol = [];
            /** @var list<array<string, mixed>> $buffer */
            $buffer = [];

            $reader->eachRow($definition['member'], function (int $rowNumber, array $cells) use (
                $headingRow,
                $importer,
                $table,
                $insertChunkSize,
                $timestamp,
                &$headersByCol,
                &$buffer,
            ): void {
                if ($rowNumber < $headingRow) {
                    return;
                }

                if ($rowNumber === $headingRow) {
                    $usedKeys = [];
                    foreach ($cells as $colIndex => $value) {
                        if (! is_scalar($value)) {
                            continue;
                        }

                        $slug = Str::slug(trim((string) $value), '_');
                        if ($slug === '') {
                            continue;
                        }

                        $key = $slug;
                        $suffix = 1;
                        while (isset($usedKeys[$key])) {
                            $key = $slug.'_'.$suffix;
                            $suffix++;
                        }

                        $usedKeys[$key] = true;
                        $headersByCol[$colIndex] = $key;
                    }

                    return;
                }

                if ($headersByCol === []) {
                    return;
                }

                $row = [];
                foreach ($headersByCol as $colIndex => $headerKey) {
                    $row[$headerKey] = $cells[$colIndex] ?? null;
                }

                $record = $importer->transformRowForInsert($row, $rowNumber, $timestamp);
                if ($record === null) {
                    return;
                }

                $buffer[] = $record;
                if (count($buffer) >= $insertChunkSize) {
                    DB::table($table)->insert($buffer);
                    $buffer = [];
                }
            });

            if ($buffer !== []) {
                DB::table($table)->insert($buffer);
            }

            $summaries[$definition['name']] = $importer->importSummary();
        }

        return $summaries;
    }

    /**
     * @param  array<string, array{name: string, importer: class-string<SourceSheetImport>, heading_row: int, xml_size: int}>  $sheets
     * @return array<string, array{name: string, importer: class-string<SourceSheetImport>, heading_row: int, xml_size: int}>
     */
    private function detectHeaderRows(string $path, array $sheets): array
    {
        $headerScanRows = (int) config('excel_mapping.header_scan_rows', 30);

        try {
            $reader = IOFactory::createReaderForFile($path);
            $reader->setReadDataOnly(true);
            $reader->setReadEmptyCells(false);
            $reader->setLoadSheetsOnly(array_column($sheets, 'name'));
            if (method_exists($reader, 'setMaxLength')) {
                $reader->setMaxLength(self::MAX_SHEET_XML_BYTES);
            }
            $reader->setReadFilter(new class($headerScanRows) implements IReadFilter
            {
                public function __construct(private readonly int $maxRow) {}

                public function readCell(string $columnAddress, int $row, string $worksheetName = ''): bool
                {
                    return $row <= $this->maxRow;
                }
            });

            $spreadsheet = $reader->load($path);
        } catch (Throwable $exception) {
            throw new \InvalidArgumentException(
                'PhpSpreadsheet tidak dapat membaca struktur workbook. Periksa file atau struktur XML-nya.',
                previous: $exception,
            );
        }

        try {
            foreach ($sheets as $requiredName => &$definition) {
                $worksheet = $spreadsheet->getSheetByName($definition['name']);
                if ($worksheet === null) {
                    throw new \InvalidArgumentException("Sheet \"{$definition['name']}\" tidak dapat dibuka.");
                }

                $importer = $definition['importer'];
                $expectedHeaders = $importer::requiredHeaderAliases();
                $bestRow = 0;
                $bestMatches = -1;
                $bestHeaders = [];
                $lastColumn = Coordinate::columnIndexFromString($worksheet->getHighestDataColumn());

                for ($row = 1; $row <= $headerScanRows; $row++) {
                    $foundHeaders = [];
                    $normalizedHeaders = [];
                    for ($column = 1; $column <= $lastColumn; $column++) {
                        $cell = $worksheet->getCell(
                            Coordinate::stringFromColumnIndex($column).$row,
                        );
                        $value = $cell->getValue();
                        if (! is_scalar($value) || trim((string) $value) === '') {
                            continue;
                        }

                        $header = trim((string) $value);
                        $foundHeaders[] = $header;
                        $normalizedHeaders[] = Str::slug($header, '_');
                    }

                    $matched = 0;
                    foreach ($expectedHeaders as $aliases) {
                        foreach ($aliases as $alias) {
                            if (in_array(Str::slug($alias, '_'), $normalizedHeaders, true)) {
                                $matched++;
                                break;
                            }
                        }
                    }

                    if ($matched > $bestMatches) {
                        $bestRow = $row;
                        $bestMatches = $matched;
                        $bestHeaders = $foundHeaders;
                    }

                    if ($matched === count($expectedHeaders)) {
                        $definition['heading_row'] = $row;

                        continue 2;
                    }
                }

                throw new \InvalidArgumentException(
                    'Header tidak sesuai pada sheet "'.$definition['name'].'" dalam 1-'.$headerScanRows.
                    '. Diharapkan: '.implode('; ', array_map(
                        static fn (array $aliases): string => implode(' / ', $aliases),
                        $expectedHeaders,
                    )).'. Baris kandidat '.$bestRow.' terbaca: '.
                    ($bestHeaders === [] ? '(kosong)' : implode(', ', $bestHeaders)).'.',
                );
            }
        } finally {
            unset($definition);
            $spreadsheet->disconnectWorksheets();
        }

        return $sheets;
    }

    private function raiseMemoryLimit(int $maxXmlSize, string $previousMemoryLimit): bool
    {
        $currentBytes = $this->memoryLimitBytes($previousMemoryLimit);
        $requiredBytes = max(self::MIN_IMPORT_MEMORY_BYTES, $maxXmlSize * self::MEMORY_OVERHEAD_FACTOR);
        if ($currentBytes !== 0 && $currentBytes >= $requiredBytes) {
            return false;
        }

        $newMemoryLimit = (string) (int) ceil($requiredBytes / 1048576).'M';
        if (ini_set('memory_limit', $newMemoryLimit) === false) {
            throw new \InvalidArgumentException(
                'Konfigurasi PHP tidak dapat menyediakan memori yang cukup untuk membaca sheet besar secara aman.',
            );
        }

        return true;
    }

    private function memoryLimitBytes(string $limit): int
    {
        if (trim($limit) === '-1') {
            return 0;
        }

        if (! preg_match('/^\s*(\d+)\s*([KMG]?)\s*$/i', $limit, $matches)) {
            return 0;
        }

        $multiplier = match (strtoupper($matches[2])) {
            'G' => 1073741824,
            'M' => 1048576,
            'K' => 1024,
            default => 1,
        };

        return (int) $matches[1] * $multiplier;
    }
}
