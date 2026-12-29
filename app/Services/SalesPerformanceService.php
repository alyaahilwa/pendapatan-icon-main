<?php

namespace App\Services;

use App\Models\AppSetting;
use App\Models\BaaOpen;
use App\Models\ImportBatch;
use App\Models\LkTransaction;
use App\Models\PlnAktif;
use App\Models\PublikAktif;
use App\Models\SalesPerformance;
use App\Models\SoOpen;
use App\Support\Decimal;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class SalesPerformanceService
{
    private const MONTHS = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    private bool $importBatchResolved = false;

    private ?int $latestImportBatchId = null;

    /**
     * @param  array{tahun: int, bulan: ?int, minggu: ?int, frekuensi: string, segmen: string, sales: ?string, scenario?: string}  $filters
     * @return array<string, mixed>
     */
    public function performance(array $filters): array
    {
        $scenario = $filters['scenario'] ?? 'as_is';
        if (! in_array($scenario, ['as_is', 'most_likely', 'optimism'], true)) {
            throw new InvalidArgumentException('Skenario Sales Performance tidak valid.');
        }

        $sales = [];
        foreach (config('excel_mapping.canonical_sales', []) as $name) {
            $sales[Str::upper(trim($name))] = $this->emptyRow($name);
        }

        if ($filters['frekuensi'] === 'mingguan') {
            $this->appendWeeklyActuals($sales, $filters);
        } else {
            $this->appendActuals($sales, $filters);
        }

        $cutoff = sprintf('%04d-12-31', $filters['tahun']);
        $this->appendActiveRecurring($sales, PlnAktif::class, 'PLN', $cutoff, $filters['segmen']);
        $this->appendActiveRecurring($sales, PublikAktif::class, 'PUBLIK', $cutoff, $filters['segmen']);

        $pipelineColumn = AppSetting::query()
            ->whereKey('pipeline_value_column')
            ->value('value');
        $pipelineColumn = in_array($pipelineColumn, ['selisih', 'harga_baru'], true)
            ? $pipelineColumn
            : 'selisih';

        $this->appendPipeline($sales, BaaOpen::class, 'baa_open', $pipelineColumn, $filters['segmen']);
        $this->appendPipeline($sales, SoOpen::class, 'so_open', $pipelineColumn, $filters['segmen']);

        foreach ($sales as &$row) {
            $row['as_is'] = Decimal::add($row['realisasi']);
            $row['most_likely'] = Decimal::add($row['realisasi'], $row['baa_open']);
            $row['optimism'] = Decimal::add($row['realisasi'], $row['baa_open'], $row['so_open']);
            $row['peringkat'] = 0;
            $row['kontribusi'] = 0.0;
        }
        unset($row);

        $allRows = collect(array_values($sales))
            ->sort(static fn (array $left, array $right): int => Decimal::compare($right['optimism'], $left['optimism']))
            ->values();
        $optimismTotal = $allRows->reduce(
            static fn (string $total, array $row): string => Decimal::add($total, $row['optimism']),
            '0.00',
        );

        foreach ($allRows as $index => $row) {
            $row['peringkat'] = $index + 1;
            $row['kontribusi'] = Decimal::compare($optimismTotal, '0') > 0
                ? (float) $row['optimism'] / (float) $optimismTotal * 100
                : 0.0;
            $allRows[$index] = $row;
        }

        $topSales = $allRows->take(5)->values();
        $selectedSalesRank = null;

        if ($filters['sales'] !== null) {
            $selectedRow = $allRows->first(
                fn (array $row): bool => Str::upper(trim($row['nama_sales'])) === $filters['sales'],
            );

            if ($selectedRow !== null && $selectedRow['peringkat'] > 5) {
                $selectedSalesRank = [
                    'rank' => $selectedRow['peringkat'],
                    'nama_sales' => $selectedRow['nama_sales'],
                    'optimism' => $selectedRow['optimism'],
                    'as_is' => $selectedRow['as_is'],
                ];
            }
        }

        $filteredRows = $allRows
            ->when($filters['sales'] !== null, fn (Collection $rows): Collection => $rows
                ->filter(fn (array $row): bool => $row['nama_sales'] === $filters['sales']))
            ->values();
        $totals = $this->totals($filteredRows);
        $composition = $filteredRows
            ->map(fn (array $row): array => $this->compositionRow($row, $scenario))
            ->sort(static fn (array $left, array $right): int => Decimal::compare(
                $right['total_'.$scenario],
                $left['total_'.$scenario],
            ))
            ->values();
        $compositionTotals = $this->compositionTotals($totals, $scenario);

        return [
            'rows' => $filteredRows,
            'topSales' => $topSales,
            'top_sales' => $topSales,
            'selected_sales_rank' => $selectedSalesRank,
            'totals' => $totals,
            'scenario' => $scenario,
            'composition' => $composition->all(),
            'composition_totals' => $compositionTotals,
            'pipeline_open' => [
                'baa_open' => $totals['baa_open'],
                'so_open' => $totals['so_open'],
            ],
            'trend' => $this->trend($filters),
            'chart' => [
                'labels' => $filteredRows->map(static fn (array $row): string => $row['nama_sales'])->all(),
                'datasets' => [
                    ['label' => 'As Is', 'data' => $filteredRows->map(static fn (array $row): float => (float) $row['as_is'] / 1_000_000_000)->all()],
                    ['label' => 'Most Likely', 'data' => $filteredRows->map(static fn (array $row): float => (float) $row['most_likely'] / 1_000_000_000)->all()],
                    ['label' => 'Optimism', 'data' => $filteredRows->map(static fn (array $row): float => (float) $row['optimism'] / 1_000_000_000)->all()],
                ],
            ],
        ];
    }

    /**
     * @param  array<string, string|float|int>  $row
     * @return array<string, mixed>
     */
    private function compositionRow(array $row, string $scenario): array
    {
        $amounts = [
            'realisasi' => (string) $row['realisasi'],
            'baa_open' => (string) $row['baa_open'],
            'so_open' => (string) $row['so_open'],
            'total_as_is' => (string) $row['as_is'],
            'total_most_likely' => (string) $row['most_likely'],
            'total_optimism' => (string) $row['optimism'],
        ];

        return [
            'nama_sales' => (string) $row['nama_sales'],
            ...$amounts,
            'shares' => $this->componentShares($amounts, $scenario),
        ];
    }

    /**
     * @param  array<string, string>  $totals
     * @return array<string, mixed>
     */
    private function compositionTotals(array $totals, string $scenario): array
    {
        $amounts = [
            'realisasi' => $totals['realisasi'],
            'baa_open' => $totals['baa_open'],
            'so_open' => $totals['so_open'],
            'total_as_is' => $totals['as_is'],
            'total_most_likely' => $totals['most_likely'],
            'total_optimism' => $totals['optimism'],
        ];

        return [
            ...$amounts,
            'shares' => $this->componentShares($amounts, $scenario),
        ];
    }

    /**
     * @param  array<string, string>  $amounts
     * @return array{realisasi: ?float, baa_open: ?float, so_open: ?float}
     */
    private function componentShares(array $amounts, string $scenario): array
    {
        $scenarioTotal = $amounts['total_'.$scenario];
        $included = match ($scenario) {
            'as_is' => ['realisasi'],
            'most_likely' => ['realisasi', 'baa_open'],
            'optimism' => ['realisasi', 'baa_open', 'so_open'],
        };
        $shares = [];

        foreach (['realisasi', 'baa_open', 'so_open'] as $component) {
            if (! in_array($component, $included, true)) {
                $shares[$component] = null;
            } elseif (Decimal::compare($scenarioTotal, '0.00') <= 0) {
                $shares[$component] = null;
            } else {
                $shares[$component] = round((float) $amounts[$component] / (float) $scenarioTotal * 100, 4);
            }
        }

        return $shares;
    }

    /**
     * @param  array{tahun: int, bulan: ?int, minggu: ?int, frekuensi: string, segmen: string, sales: ?string, scenario?: string}  $filters
     * @return array{
     *     period: string,
     *     periods: list<array{period: string, label: string, realisasi: string, delta_nominal: ?string, delta_pct: ?float, direction: string}>,
     *     highest_period: ?array{period: string, label: string, realisasi: string},
     *     lowest_period: ?array{period: string, label: string, realisasi: string},
     *     last_change: ?array{period: string, label: string, realisasi: string, delta_nominal: ?string, delta_pct: ?float, direction: string}
     * }
     */
    private function trend(array $filters): array
    {
        $isWeekly = $filters['frekuensi'] === 'mingguan';
        $sourceRows = $isWeekly
            ? $this->weeklyTrendRows($filters)
            : $this->monthlyTrendRows($filters);
        $periods = [];
        $previousAmount = null;

        foreach ($sourceRows as $sourceRow) {
            $amount = (string) $sourceRow['realisasi'];
            $deltaNominal = $previousAmount === null
                ? null
                : Decimal::add($amount, Decimal::multiplyByInteger($previousAmount, -1));
            $direction = match (true) {
                $deltaNominal === null => 'na',
                Decimal::compare($deltaNominal, '0.00') > 0 => 'up',
                Decimal::compare($deltaNominal, '0.00') < 0 => 'down',
                default => 'flat',
            };
            $deltaPct = $previousAmount !== null && Decimal::compare($previousAmount, '0.00') > 0
                ? round((float) $deltaNominal / (float) $previousAmount * 100, 4)
                : null;

            $periods[] = [
                'period' => $sourceRow['period'],
                'label' => $sourceRow['label'],
                'realisasi' => $amount,
                'delta_nominal' => $deltaNominal,
                'delta_pct' => $deltaPct,
                'direction' => $direction,
            ];
            $previousAmount = $amount;
        }

        return [
            'period' => $isWeekly ? 'mingguan' : 'bulanan',
            'periods' => $periods,
            'highest_period' => $this->extremePeriod($periods, true),
            'lowest_period' => $this->extremePeriod($periods, false),
            'last_change' => $periods === [] ? null : $periods[array_key_last($periods)],
        ];
    }

    /**
     * @param  array{tahun: int, bulan: ?int, minggu: ?int, frekuensi: string, segmen: string, sales: ?string, scenario?: string}  $filters
     * @return list<array{period: string, label: string, realisasi: string}>
     */
    private function monthlyTrendRows(array $filters): array
    {
        $rows = $this->sourceQuery(LkTransaction::class)
            ->where('tahun', $filters['tahun'])
            ->when($filters['segmen'] !== 'SEMUA', fn (Builder $query) => $query->where('segmen', $filters['segmen']))
            ->when($filters['sales'] !== null, fn (Builder $query) => $query->where('sales', $filters['sales']))
            ->when($filters['sales'] === null, fn (Builder $query) => $query->whereIn(
                'sales',
                array_map(static fn (string $name): string => Str::upper(trim($name)), config('excel_mapping.canonical_sales', [])),
            ))
            ->select('bulan')
            ->selectRaw('SUM(grand_total) AS total')
            ->groupBy('bulan')
            ->orderBy('bulan')
            ->get()
            ->mapWithKeys(fn (object $row): array => [(int) $row->bulan => (string) $row->total]);

        if ($rows->isEmpty()) {
            return [];
        }

        $result = [];
        for ($month = 1; $month <= (int) $rows->keys()->max(); $month++) {
            $result[] = [
                'period' => sprintf('%04d-%02d', $filters['tahun'], $month),
                'label' => self::MONTHS[$month],
                'realisasi' => $rows->get($month, '0.00'),
            ];
        }

        return $result;
    }

    /**
     * @param  array{tahun: int, bulan: ?int, minggu: ?int, frekuensi: string, segmen: string, sales: ?string, scenario?: string}  $filters
     * @return list<array{period: string, label: string, realisasi: string}>
     */
    private function weeklyTrendRows(array $filters): array
    {
        $rows = SalesPerformance::query()
            ->where('sales_performances.tahun', $filters['tahun'])
            ->when($filters['bulan'] !== null, fn (Builder $query) => $query->where('sales_performances.bulan', $filters['bulan']))
            ->when($filters['segmen'] !== 'SEMUA', fn (Builder $query) => $query->where('sales_performances.segmen', $filters['segmen']))
            ->join('sales', 'sales_performances.sale_id', '=', 'sales.id')
            ->when($filters['sales'] !== null, fn (Builder $query) => $query->where('sales.nama_sales', $filters['sales']))
            ->when($filters['sales'] === null, fn (Builder $query) => $query->whereIn(
                'sales.nama_sales',
                array_map(static fn (string $name): string => Str::upper(trim($name)), config('excel_mapping.canonical_sales', [])),
            ))
            ->select('sales_performances.bulan', 'sales_performances.minggu_ke')
            ->selectRaw('SUM(sales_performances.realisasi) AS total')
            ->groupBy('sales_performances.bulan', 'sales_performances.minggu_ke')
            ->orderBy('sales_performances.bulan')
            ->orderBy('sales_performances.minggu_ke')
            ->get();

        return $rows
            ->map(fn (object $row): array => [
                'period' => sprintf('%04d-%02d-W%02d', $filters['tahun'], $row->bulan, $row->minggu_ke),
                'label' => self::MONTHS[(int) $row->bulan].' · Minggu '.$row->minggu_ke,
                'realisasi' => (string) $row->total,
            ])
            ->all();
    }

    /**
     * @param  list<array{period: string, label: string, realisasi: string, delta_nominal: ?string, delta_pct: ?float, direction: string}>  $periods
     * @return ?array{period: string, label: string, realisasi: string}
     */
    private function extremePeriod(array $periods, bool $highest): ?array
    {
        if ($periods === []) {
            return null;
        }

        $extreme = collect($periods)->sort(
            static fn (array $left, array $right): int => Decimal::compare(
                $left['realisasi'],
                $right['realisasi'],
            ) * ($highest ? -1 : 1),
        )->first();

        return [
            'period' => $extreme['period'],
            'label' => $extreme['label'],
            'realisasi' => $extreme['realisasi'],
        ];
    }

    /**
     * @param  array<string, array<string, string|float|int>>  $sales
     * @param  array{tahun: int, bulan: ?int, minggu: ?int, frekuensi: string, segmen: string, sales: ?string}  $filters
     */
    private function appendActuals(array &$sales, array $filters): void
    {
        $rows = $this->sourceQuery(LkTransaction::class)
            ->where('tahun', $filters['tahun'])
            ->when($filters['bulan'] !== null, fn (Builder $query) => $filters['frekuensi'] === 'bulanan'
                ? $query->where('bulan', $filters['bulan'])
                : $query->where('bulan', '<=', $filters['bulan']))
            ->when($filters['segmen'] !== 'SEMUA', fn (Builder $query) => $query->where('segmen', $filters['segmen']))
            ->whereNotNull('sales')
            ->select('sales')
            ->selectRaw('SUM(grand_total) AS total')
            ->groupBy('sales')
            ->get();

        foreach ($rows as $row) {
            $this->add($sales, $row->sales, 'realisasi', $row->total);
        }
    }

    /**
     * @param  array<string, array<string, string|float|int>>  $sales
     * @param  array{tahun: int, bulan: ?int, minggu: ?int, frekuensi: string, segmen: string, sales: ?string}  $filters
     */
    private function appendWeeklyActuals(array &$sales, array $filters): void
    {
        $rows = SalesPerformance::query()
            ->where('sales_performances.tahun', $filters['tahun'])
            ->when($filters['bulan'] !== null, fn (Builder $query) => $query->where('sales_performances.bulan', $filters['bulan']))
            ->when($filters['minggu'] !== null, fn (Builder $query) => $query->where('sales_performances.minggu_ke', $filters['minggu']))
            ->when($filters['segmen'] !== 'SEMUA', fn (Builder $query) => $query->where('sales_performances.segmen', $filters['segmen']))
            ->join('sales', 'sales_performances.sale_id', '=', 'sales.id')
            ->select('sales.nama_sales')
            ->selectRaw('SUM(sales_performances.realisasi) AS total')
            ->groupBy('sales.nama_sales')
            ->get();

        foreach ($rows as $row) {
            $this->add($sales, $row->nama_sales, 'realisasi', $row->total);
        }
    }

    /**
     * @param  array<string, array<string, string|float|int>>  $sales
     */
    private function appendActiveRecurring(array &$sales, string $model, string $segment, string $cutoff, string $selectedSegment): void
    {
        if ($selectedSegment !== 'SEMUA' && $selectedSegment !== $segment) {
            return;
        }

        $rows = $this->sourceQuery($model)
            ->where(fn (Builder $query) => $query->whereNull('tanggal_akhir_kontrak')->orWhereDate('tanggal_akhir_kontrak', '>=', $cutoff))
            ->where(fn (Builder $query) => $query->whereNull('tanggal_aktivasi')->orWhereDate('tanggal_aktivasi', '<=', $cutoff))
            ->whereNotNull('sales')
            ->select('sales')
            ->selectRaw('SUM(harga_pelanggan) AS total')
            ->groupBy('sales')
            ->get();

        foreach ($rows as $row) {
            $this->add($sales, $row->sales, 'recurring', $row->total);
        }
    }

    /**
     * @param  array<string, array<string, string|float|int>>  $sales
     */
    private function appendPipeline(array &$sales, string $model, string $field, string $amountColumn, string $segment): void
    {
        $rows = $this->sourceQuery($model)
            ->when($segment !== 'SEMUA', fn (Builder $query) => $query->where('segmen', $segment))
            ->whereNotNull('sales')
            ->select('sales')
            ->selectRaw('SUM('.DB::getQueryGrammar()->wrap($amountColumn).') AS total')
            ->groupBy('sales')
            ->get();

        foreach ($rows as $row) {
            $this->add($sales, $row->sales, $field, $row->total);
        }
    }

    /**
     * @param  array<string, array<string, string|float|int>>  $sales
     */
    private function add(array &$sales, mixed $name, string $field, mixed $amount): void
    {
        $name = Str::upper(trim((string) $name));
        if ($name === '' || ! array_key_exists($name, $sales)) {
            return;
        }

        $sales[$name][$field] = Decimal::add((string) $sales[$name][$field], (string) $amount);
    }

    /**
     * @return array<string, string|float|int>
     */
    private function emptyRow(string $name): array
    {
        return [
            'nama_sales' => strtoupper(trim($name)),
            'realisasi' => '0.00',
            'recurring' => '0.00',
            'baa_open' => '0.00',
            'so_open' => '0.00',
            'as_is' => '0.00',
            'most_likely' => '0.00',
            'optimism' => '0.00',
            'peringkat' => 0,
            'kontribusi' => 0.0,
        ];
    }

    /**
     * @param  Collection<int, array<string, string|float|int>>  $rows
     * @return array<string, string>
     */
    private function totals(Collection $rows): array
    {
        $totals = [
            'realisasi' => '0.00',
            'recurring' => '0.00',
            'baa_open' => '0.00',
            'so_open' => '0.00',
            'as_is' => '0.00',
            'most_likely' => '0.00',
            'optimism' => '0.00',
        ];

        foreach ($rows as $row) {
            foreach (array_keys($totals) as $field) {
                $totals[$field] = Decimal::add($totals[$field], (string) $row[$field]);
            }
        }

        return $totals;
    }

    /**
     * @param  class-string  $model
     */
    private function sourceQuery(string $model): Builder
    {
        if (! $this->importBatchResolved) {
            $this->latestImportBatchId = ImportBatch::query()
                ->where('status', 'completed')
                ->latest('id')
                ->value('id');
            $this->importBatchResolved = true;
        }

        $query = $model::query();

        return $this->latestImportBatchId === null
            ? $query->whereNull('import_batch_id')
            : $query->where('import_batch_id', $this->latestImportBatchId);
    }
}
