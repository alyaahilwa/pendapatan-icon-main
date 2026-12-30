<?php

namespace App\Imports;

use App\Models\SalesAlias;
use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Maatwebsite\Excel\Concerns\RemembersRowNumber;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithBatchInserts;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Events\BeforeSheet;
use PhpOffice\PhpSpreadsheet\Shared\Date;

abstract class SourceSheetImport implements SkipsEmptyRows, ToModel, WithBatchInserts, WithChunkReading, WithEvents, WithHeadingRow
{
    use RemembersRowNumber;

    private int $rowsRead = 0;

    private int $rowsStored = 0;

    private int $rowsSkipped = 0;

    /**
     * @var array<string, string>|null
     */
    private ?array $salesAliases = null;

    /**
     * @var array<string, true>
     */
    private array $unrecognizedSales = [];

    /**
     * @var array<string, string>
     */
    private array $carriedValues = [];

    /**
     * @var array<string, string>
     */
    private static array $slugCache = [];

    /**
     * @var array<string, array<string, list<string>>>
     */
    private static array $headerConfigCache = [];

    /**
     * @var array<string, true>|null
     */
    private ?array $carryForwardMap = null;

    /**
     * @var array<string, mixed>|null
     */
    private ?array $currentNormalizedRow = null;

    private bool $columnsValidated = false;

    public function __construct(
        private readonly int $importBatchId,
        private readonly int $headingRow = 1,
    ) {}

    /**
     * @return list<list<string>>
     */
    abstract public static function requiredHeaderAliases(): array;

    final public function model(array $row): ?Model
    {
        $attributes = $this->processRow($row, $this->getRowNumber());
        if ($attributes === null) {
            return null;
        }

        return $this->modelClass()::make($attributes);
    }

    /**
     * Transform a row into a plain database-ready array for fast bulk insert.
     *
     * @param  array<array-key, mixed>  $row
     * @return array<string, mixed>|null
     */
    final public function transformRowForInsert(array $row, int $rowNumber, string $timestamp): ?array
    {
        $attributes = $this->processRow($row, $rowNumber);
        if ($attributes === null) {
            return null;
        }

        if (isset($attributes['raw_data']) && is_array($attributes['raw_data'])) {
            $attributes['raw_data'] = json_encode(
                $attributes['raw_data'],
                JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE,
            );
        }

        $attributes['created_at'] = $timestamp;
        $attributes['updated_at'] = $timestamp;

        return $attributes;
    }

    /**
     * @param  array<array-key, mixed>  $row
     * @return array<string, mixed>|null
     */
    private function processRow(array $row, ?int $rowNumber): ?array
    {
        $this->rowsRead++;

        if ($this->isEmptyOrTotal($row)) {
            $this->rowsSkipped++;

            return null;
        }

        $row = $this->carryForwardValues($row);
        $this->currentNormalizedRow = $this->normalizeRowKeys($row);

        try {
            $attributes = $this->attributes($row);
        } catch (InvalidArgumentException $exception) {
            throw new InvalidArgumentException(
                "Sheet {$this->sheetName()}, baris ".($rowNumber ?? '?').": {$exception->getMessage()}",
                previous: $exception,
            );
        } finally {
            $this->currentNormalizedRow = null;
        }

        $attributes['import_batch_id'] = $this->importBatchId;
        $this->rowsStored++;

        return $attributes;
    }

    /**
     * @return array{rows_read: int, rows_stored: int, rows_skipped: array{empty_or_total: int}, unrecognized_sales: list<string>}
     */
    final public function importSummary(): array
    {
        return [
            'rows_read' => $this->rowsRead,
            'rows_stored' => $this->rowsStored,
            'rows_skipped' => ['empty_or_total' => $this->rowsSkipped],
            'unrecognized_sales' => array_keys($this->unrecognizedSales),
        ];
    }

    public function headingRow(): int
    {
        return $this->headingRow;
    }

    /**
     * @return array<class-string, callable>
     */
    public function registerEvents(): array
    {
        return [
            BeforeSheet::class => function (BeforeSheet $event): void {
                if (! $this->usesCachedFormulaResults()) {
                    return;
                }

                foreach ($event->getSheet()->getDelegate()->getRowIterator($this->headingRow + 1) as $row) {
                    foreach ($row->getCellIterator('A', null, true) as $cell) {
                        if ($cell->isFormula()) {
                            $cell->setValue($cell->getOldCalculatedValue());
                        }
                    }
                }
            },
        ];
    }

    /**
     * @param  array<array-key, mixed>  $row
     * @return array<string, mixed>
     */
    abstract protected function attributes(array $row): array;

    /**
     * @return class-string<Model>
     */
    abstract protected function modelClass(): string;

    abstract protected function sheetName(): string;

    /**
     * @return array<string, list<string>>
     */
    protected static function configuredHeaders(string $group): array
    {
        if (isset(self::$headerConfigCache[$group])) {
            return self::$headerConfigCache[$group];
        }

        $headers = config('excel_mapping.headers.'.$group);
        if (! is_array($headers)) {
            throw new InvalidArgumentException("Konfigurasi header Excel untuk \"{$group}\" tidak tersedia.");
        }

        return self::$headerConfigCache[$group] = $headers;
    }

    public function batchSize(): int
    {
        return (int) config('excel_mapping.batch_size', 1000);
    }

    public function chunkSize(): int
    {
        return (int) config('excel_mapping.chunk_size', 10000);
    }

    /**
     * @param  array<array-key, mixed>  $row
     */
    protected function isEmptyOrTotal(array $row): bool
    {
        $hasValue = false;

        foreach ($row as $value) {
            if ($value === null) {
                continue;
            }

            if (is_string($value)) {
                $trimmed = trim($value);
                if ($trimmed === '') {
                    continue;
                }

                if (preg_match('/^(?:GRAND\s+)?(?:SUB)?TOTAL(?:\s|$)/i', $trimmed) === 1) {
                    return true;
                }

                $hasValue = true;
            } elseif (trim((string) $value) !== '') {
                $hasValue = true;
            }
        }

        return ! $hasValue;
    }

    /**
     * @param  array<array-key, mixed>  $row
     * @param  list<string>  $keys
     */
    protected function value(array $row, array $keys, mixed $default = null): mixed
    {
        $normalized = $this->currentNormalizedRow ?? $this->normalizeRowKeys($row);

        foreach ($keys as $key) {
            $normalizedKey = self::slugKey($key);
            if (array_key_exists($normalizedKey, $normalized)) {
                return $normalized[$normalizedKey];
            }
        }

        return $default;
    }

    /**
     * @param  array<array-key, mixed>  $row
     * @param  list<string>  $keys
     */
    protected function required(array $row, array $keys, string $sheet): mixed
    {
        $value = $this->value($row, $keys);

        if ($this->isExcelError($value)) {
            throw new InvalidArgumentException("Data wajib ({$keys[0]}) berisi error Excel pada sheet {$sheet}.");
        }

        if ($value === null || trim((string) $value) === '') {
            throw new InvalidArgumentException("Data wajib ({$keys[0]}) kosong pada sheet {$sheet}.");
        }

        return $value;
    }

    /**
     * @param  array<array-key, mixed>  $row
     * @param  list<string>  $keys
     */
    protected function hasColumn(array $row, array $keys): bool
    {
        $normalized = $this->currentNormalizedRow ?? $this->normalizeRowKeys($row);

        foreach ($keys as $candidate) {
            if (array_key_exists(self::slugKey($candidate), $normalized)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<array-key, mixed>  $row
     * @param  list<list<string>>  $columns
     */
    protected function requireColumns(array $row, array $columns, string $sheet): void
    {
        if ($this->columnsValidated) {
            return;
        }

        $missing = [];

        foreach ($columns as $aliases) {
            if (! $this->hasColumn($row, $aliases)) {
                $missing[] = implode(' / ', $aliases);
            }
        }

        if ($missing !== []) {
            $found = array_slice(array_map('strval', array_keys($row)), 0, 40);

            throw new InvalidArgumentException(
                'Header wajib tidak ditemukan pada sheet '.$sheet.'. Diharapkan: '.
                implode('; ', $missing).'. Ditemukan: '.($found === [] ? '(tidak ada)' : implode(', ', $found)).'.',
            );
        }

        $this->columnsValidated = true;
    }

    protected function text(mixed $value): ?string
    {
        if ($value === null || $this->isExcelError($value)) {
            return null;
        }

        $text = trim((string) $value);

        return $text === '' ? null : $text;
    }

    protected function money(mixed $value, string $column): string
    {
        if ($value === null || trim((string) $value) === '') {
            return '0.00';
        }

        if ($this->isExcelError($value)) {
            throw new InvalidArgumentException("Kolom {$column} berisi error Excel {$value}.");
        }

        $amount = is_float($value) ? rtrim(rtrim(sprintf('%.14F', $value), '0'), '.') : trim((string) $value);
        $negative = (str_starts_with($amount, '(') && str_ends_with($amount, ')')) || str_starts_with($amount, '-');
        $amount = preg_replace('/[^0-9,.]/u', '', $amount) ?? '';

        if (str_contains($amount, ',') && str_contains($amount, '.')) {
            if (strrpos($amount, ',') > strrpos($amount, '.')) {
                $amount = str_replace('.', '', $amount);
                $amount = str_replace(',', '.', $amount);
            } else {
                $amount = str_replace(',', '', $amount);
            }
        } elseif (str_contains($amount, ',')) {
            $amount = preg_match('/,\d{1,2}$/', $amount)
                ? str_replace(',', '.', $amount)
                : str_replace(',', '', $amount);
        } elseif (substr_count($amount, '.') > 1 || preg_match('/\.\d{3}$/', $amount)) {
            $amount = str_replace('.', '', $amount);
        }

        if (! preg_match('/^\d+(?:\.\d+)?$/', $amount)) {
            throw new InvalidArgumentException("Format nilai nominal kolom {$column} tidak valid.");
        }

        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '');
        $whole = ltrim($whole, '0') ?: '0';
        $cents = (int) str_pad(substr($fraction, 0, 2), 2, '0');

        if (isset($fraction[2]) && $fraction[2] >= '5') {
            $cents++;
        }

        if ($cents === 100) {
            $whole = (string) ((int) $whole + 1);
            $cents = 0;
        }

        if (strlen($whole) > 16) {
            throw new InvalidArgumentException("Nilai nominal kolom {$column} melebihi batas DECIMAL(18,2).");
        }

        return ($negative && ($whole !== '0' || $cents !== 0) ? '-' : '').$whole.'.'.str_pad((string) $cents, 2, '0', STR_PAD_LEFT);
    }

    protected function segment(mixed $value, string $column): string
    {
        if ($this->isExcelError($value)) {
            throw new InvalidArgumentException("Kolom {$column} berisi error Excel {$value}.");
        }

        $segment = Str::upper(trim((string) $value));

        if (Str::contains($segment, 'PLN')) {
            return 'PLN';
        }

        if (Str::contains($segment, ['PUBLIK', 'PUBLIC'])) {
            return 'PUBLIK';
        }

        throw new InvalidArgumentException("Kolom {$column} harus dapat dikenali sebagai PLN atau Publik.");
    }

    protected function salesName(mixed $value): ?string
    {
        $name = $this->text($value);
        if ($name === null || trim($name) === '-') {
            return null;
        }

        $normalized = Str::upper(preg_replace('/\s+/u', ' ', trim($name)) ?? trim($name));
        $this->salesAliases ??= SalesAlias::query()
            ->where('aktif', true)
            ->get(['alias', 'nama_kanonis'])
            ->mapWithKeys(static fn (SalesAlias $alias): array => [
                Str::upper(trim($alias->alias)) => Str::upper(trim($alias->nama_kanonis)),
            ])
            ->union(collect(config('excel_mapping.default_sales_aliases', []))
                ->mapWithKeys(static fn (string $canonicalName, string $alias): array => [
                    Str::upper(trim($alias)) => Str::upper(trim($canonicalName)),
                ]))
            ->all();

        if (isset($this->salesAliases[$normalized])) {
            return $this->salesAliases[$normalized];
        }

        $this->unrecognizedSales[$normalized] = true;

        return $normalized;
    }

    protected function date(mixed $value, string $column): ?string
    {
        if ($value === null || $this->isExcelError($value)) {
            return null;
        }

        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        $text = trim((string) $value);
        if (
            $text === ''
            || preg_match('/^[\s\-\/.]+$/u', $text) === 1
            || in_array(Str::upper($text), ['N/A', 'N.A.', 'NA', 'NULL', 'NONE'], true)
        ) {
            return null;
        }

        if (is_numeric($value)) {
            return (float) $value <= 0 ? null : Date::excelToDateTimeObject((float) $value)->format('Y-m-d');
        }

        try {
            return Carbon::parse($text)->toDateString();
        } catch (\Throwable $exception) {
            throw new InvalidArgumentException("Format tanggal pada kolom {$column} tidak valid.", previous: $exception);
        }
    }

    /**
     * @return array{tahun: int, bulan: int}
     */
    protected function period(mixed $value, string $column): array
    {
        if ($this->isExcelError($value)) {
            throw new InvalidArgumentException("Kolom {$column} berisi error Excel {$value}.");
        }

        if ($value instanceof DateTimeInterface) {
            return ['tahun' => (int) $value->format('Y'), 'bulan' => (int) $value->format('n')];
        }

        if (is_numeric($value)) {
            $number = (int) $value;
            if ($number >= 200001 && $number <= 210012) {
                return ['tahun' => intdiv($number, 100), 'bulan' => $number % 100];
            }
            if ($number >= 30000) {
                $date = Date::excelToDateTimeObject((float) $value);

                return ['tahun' => (int) $date->format('Y'), 'bulan' => (int) $date->format('n')];
            }
            if ($number >= 1 && $number <= 12) {
                return ['tahun' => 2026, 'bulan' => $number];
            }
        }

        $period = Str::lower(trim((string) $value));
        $months = [
            'jan' => 1, 'januari' => 1, 'january' => 1,
            'feb' => 2, 'februari' => 2, 'february' => 2,
            'mar' => 3, 'maret' => 3, 'march' => 3,
            'apr' => 4, 'april' => 4,
            'mei' => 5, 'may' => 5,
            'jun' => 6, 'juni' => 6, 'june' => 6,
            'jul' => 7, 'juli' => 7, 'july' => 7,
            'agu' => 8, 'ags' => 8, 'agustus' => 8, 'aug' => 8, 'august' => 8,
            'sep' => 9, 'september' => 9,
            'okt' => 10, 'oktober' => 10, 'oct' => 10, 'october' => 10,
            'nov' => 11, 'november' => 11,
            'des' => 12, 'desember' => 12, 'dec' => 12, 'december' => 12,
        ];

        foreach ($months as $name => $month) {
            if (preg_match('/(?<![a-z])'.preg_quote($name, '/').'(?=[^a-z]|$)/i', $period)) {
                preg_match('/(?:19|20)\d{2}|\b\d{2}\b/', $period, $yearMatch);
                $year = isset($yearMatch[0]) ? (int) $yearMatch[0] : 2026;
                if ($year < 100) {
                    $year += 2000;
                }

                return ['tahun' => $year, 'bulan' => $month];
            }
        }

        try {
            $date = Carbon::parse($period);

            return ['tahun' => (int) $date->format('Y'), 'bulan' => (int) $date->format('n')];
        } catch (\Throwable $exception) {
            throw new InvalidArgumentException("Kolom {$column} tidak dapat dibaca sebagai periode bulan/tahun.", previous: $exception);
        }
    }

    protected function usesCachedFormulaResults(): bool
    {
        return true;
    }

    private function isExcelError(mixed $value): bool
    {
        return is_string($value)
            && preg_match('/^#(?:N\/A|REF!|VALUE!|DIV\/0!|NAME\?|NUM!|NULL!|SPILL!|CALC!|GETTING_DATA)$/i', trim($value)) === 1;
    }

    /**
     * @param  array<array-key, mixed>  $row
     * @return array<array-key, mixed>
     */
    private function carryForwardValues(array $row): array
    {
        if ($this->carryForwardMap === null) {
            $this->carryForwardMap = [];
            foreach (config('excel_mapping.carry_forward_columns', []) as $column) {
                $this->carryForwardMap[self::slugKey((string) $column)] = true;
            }
        }

        foreach ($row as $key => $value) {
            $normalizedKey = self::slugKey((string) $key);
            if (! isset($this->carryForwardMap[$normalizedKey])) {
                continue;
            }

            if ($value === null || trim((string) $value) === '') {
                if (array_key_exists($normalizedKey, $this->carriedValues)) {
                    $row[$key] = $this->carriedValues[$normalizedKey];
                }

                continue;
            }

            $this->carriedValues[$normalizedKey] = (string) $value;
        }

        return $row;
    }

    /**
     * @param  array<array-key, mixed>  $row
     * @return array<string, mixed>
     */
    private function normalizeRowKeys(array $row): array
    {
        $normalized = [];
        foreach ($row as $key => $value) {
            $normalized[self::slugKey((string) $key)] = $value;
        }

        return $normalized;
    }

    private static function slugKey(string $key): string
    {
        return self::$slugCache[$key] ??= Str::slug($key, '_');
    }

    /**
     * @param  array<array-key, mixed>  $row
     * @return array<string, mixed>
     */
    protected function rawData(array $row): array
    {
        $data = [];
        foreach ($row as $key => $value) {
            $data[(string) $key] = $value instanceof DateTimeInterface
                ? $value->format('Y-m-d H:i:s')
                : $value;
        }

        return $data;
    }
}
