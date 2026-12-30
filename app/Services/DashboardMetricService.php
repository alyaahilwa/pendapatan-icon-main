<?php

namespace App\Services;

use App\Models\AppSetting;
use App\Models\BaaOpen;
use App\Models\ImportBatch;
use App\Models\LkTransaction;
use App\Models\PlnAktif;
use App\Models\PotensiPublik;
use App\Models\PublikAktif;
use App\Models\RevenueTarget;
use App\Models\SalesPerformance;
use App\Models\SoOpen;
use App\Models\WeeklyRevenue;
use App\Support\Decimal;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DashboardMetricService
{
    private const SEGMENTS = ['PLN', 'PUBLIK'];

    private const MONTHS = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    private bool $importBatchIdResolved = false;

    private ?int $latestImportBatchId = null;

    /**
     * @param  array{tahun: int, bulan: ?int, minggu: ?int, segmen: string, frekuensi: string}  $filters
     * @return array<string, mixed>
     */
    public function dashboard(array $filters): array
    {
        $metrics = $this->metrics($filters);
        $segments = $filters['segmen'] === 'SEMUA'
            ? $metrics
            : [$filters['segmen'] => $metrics[$filters['segmen']]];
        $total = $this->totals($segments);
        $sales = $this->salesRows($filters);

        return [
            'segmentRows' => array_values($segments),
            'totalRow' => $total,
            'topSales' => $sales->take(17)->values(),
            'salesRows' => $sales->take(17)->values(),
            'salesTotals' => $this->salesTotals($sales),
            'series' => $this->timeSeries($filters),
            'cutoff' => $this->cutoffInfo($filters['tahun']),
            'metrics' => $metrics,
            'periodLabel' => $this->periodLabel($filters),
        ];
    }

    /**
     * @param  array{tahun: int, bulan: ?int, minggu: ?int, segmen: string, frekuensi: string}  $filters
     * @return array{metric: array<string, string|float>, periodLabel: string}
     */
    public function segmentDashboard(array $filters): array
    {
        return [
            'metric' => $this->metrics($filters)[$filters['segmen']],
            'periodLabel' => $this->periodLabel($filters),
        ];
    }

    /**
     * @param  array{tahun: int, bulan: ?int, minggu: ?int, segmen: string, frekuensi: string}  $filters
     * @return array<string, mixed>
     */
    public function jsonData(array $filters): array
    {
        return [
            'filters' => $filters,
            'summary' => $this->dashboard($filters),
        ];
    }

    /**
     * @return array{
     *     year: int,
     *     summary_cards: array<string, string|null>,
     *     segments: list<array<string, string|float>>,
     *     total: array<string, string|float>,
     *     monthly_summary: array<string, mixed>
     * }
     */
    public function revenueSummary(int $year): array
    {
        $filters = [
            'tahun' => $year,
            'bulan' => null,
            'minggu' => null,
            'segmen' => 'SEMUA',
            'frekuensi' => 'tahunan',
        ];
        $metrics = $this->metrics($filters);
        $totalMetrics = $this->totals($metrics);
        $segments = [];

        foreach (self::SEGMENTS as $segment) {
            $row = $metrics[$segment];
            $gap = Decimal::add((string) $row['target'], '-'.(string) $row['prognosa']);
            $gap = Decimal::compare($gap, '0.00') > 0 ? $gap : '0.00';
            $percentages = [];

            foreach ([
                'realisasi_2026' => 'realisasi',
                'recurring' => 'recurring',
                'as_is' => 'as_is',
                'target_rkap' => 'target',
                'baa_open' => 'baa_open',
                'so_open' => 'so_open',
                'prognosis' => 'prognosa',
            ] as $displayKey => $metricKey) {
                $percentages[$displayKey] = $this->percentage(
                    (string) $row[$metricKey],
                    (string) $row['target'],
                );
            }

            $monthlyData = $this->monthlySummary($year, $segment);
            $monthlySeries = [];
            foreach ($monthlyData['labels'] as $idx => $label) {
                $monthlySeries[] = [
                    'label' => $label,
                    'actual' => $monthlyData['actuals'][$idx] ?? 0,
                    'recurring' => $monthlyData['recurring'][$idx] ?? 0,
                    'projection' => $monthlyData['projection'][$idx] ?? 0,
                ];
            }

            $segments[] = [
                'segmen' => $segment,
                'realisasi_2026' => (string) $row['realisasi'],
                'recurring' => (string) $row['recurring'],
                'as_is' => (string) $row['as_is'],
                'target_rkap' => (string) $row['target'],
                'persen_as_is' => $row['persen_as_is'],
                'baa_open' => (string) $row['baa_open'],
                'so_open' => (string) $row['so_open'],
                'prognosis' => (string) $row['prognosa'],
                'persen_pencapaian' => $row['persen_pencapaian'],
                'gap_target' => $gap,
                'relative_percentages' => $percentages,
                'monthly' => $monthlySeries,
            ];
        }

        $projectionFilters = $filters;
        $projectionFilters['tahun'] = $year + 1;
        $hasActiveServiceData = $this->sourceQuery(PlnAktif::class)->exists()
            || $this->sourceQuery(PublikAktif::class)->exists();
        $hasPotentialData = $this->sourceQuery(PotensiPublik::class)->exists();
        $projectionMetrics = $hasActiveServiceData || $hasPotentialData
            ? $this->metrics($projectionFilters)
            : null;
        $coRetention = AppSetting::query()->whereKey('co_retention_pct')->value('value') ?? '100';
        $nrProbability = AppSetting::query()->whereKey('nr_probability_pct')->value('value') ?? '100';
        $monthlyRecurring = $hasActiveServiceData
            ? Decimal::add($projectionMetrics['PLN']['recurring'], $projectionMetrics['PUBLIK']['recurring'])
            : null;
        $estimatedCo = $monthlyRecurring === null
            ? null
            : Decimal::applyPercentage(Decimal::multiplyByInteger($monthlyRecurring, 12), $coRetention);
        $potentialRevenue = $hasPotentialData
            ? Decimal::applyPercentage($projectionMetrics['PUBLIK']['potensi_publik'], $nrProbability)
            : null;
        $totalPublicProjection = $estimatedCo !== null && $potentialRevenue !== null
            ? Decimal::add($estimatedCo, $potentialRevenue)
            : null;
        $total = [
            'segmen' => 'TOTAL',
            'realisasi_2026' => (string) $totalMetrics['realisasi'],
            'recurring' => (string) $totalMetrics['recurring'],
            'as_is' => (string) $totalMetrics['as_is'],
            'target_rkap' => (string) $totalMetrics['target'],
            'persen_as_is' => $totalMetrics['persen_as_is'],
            'baa_open' => (string) $totalMetrics['baa_open'],
            'so_open' => (string) $totalMetrics['so_open'],
            'prognosis' => (string) $totalMetrics['prognosa'],
            'persen_pencapaian' => $totalMetrics['persen_pencapaian'],
            'gap_target' => Decimal::compare(
                Decimal::add((string) $totalMetrics['target'], '-'.(string) $totalMetrics['prognosa']),
                '0.00',
            ) > 0
                ? Decimal::add((string) $totalMetrics['target'], '-'.(string) $totalMetrics['prognosa'])
                : '0.00',
        ];

        $hasAnnualPublicTarget = RevenueTarget::query()
            ->where('tahun', $year)
            ->where('frekuensi', 'tahunan')
            ->where('segmen', 'PUBLIK')
            ->exists();

        return [
            'year' => $year,
            'summary_cards' => [
                'target_gabungan' => (string) $totalMetrics['target'],
                'target_publik' => $hasAnnualPublicTarget ? (string) $metrics['PUBLIK']['target'] : null,
                'target_pln' => (string) $metrics['PLN']['target'],
                'as_is' => (string) $totalMetrics['as_is'],
                'prognosis' => (string) $totalMetrics['prognosa'],
                'estimasi_co_2027' => $estimatedCo,
                'potensi_nr_publik_2027' => $potentialRevenue,
                'total_proyeksi_publik_2027' => $totalPublicProjection,
            ],
            'segments' => $segments,
            'total' => $total,
            'monthly_summary' => $this->monthlySummary($year),
            'segment_monthly_summaries' => [
                'PUBLIK' => $this->monthlySummary($year, 'PUBLIK'),
                'PLN' => $this->monthlySummary($year, 'PLN'),
            ],
        ];
    }

    /**
     * @return list<int>
     */
    public function availableYears(): array
    {
        $years = LkTransaction::query()->distinct()->pluck('tahun')
            ->merge(RevenueTarget::query()->distinct()->pluck('tahun'))
            ->merge(WeeklyRevenue::query()->distinct()->pluck('tahun'))
            ->map(static fn (mixed $year): int => (int) $year)
            ->unique()
            ->sortDesc()
            ->values()
            ->all();

        return $years === [] ? [(int) now()->format('Y')] : $years;
    }

    /**
     * @return array{month: ?int, month_name: ?string, completeness: string}
     */
    public function cutoffInfo(int $year, string $segment = 'SEMUA'): array
    {
        $month = $this->sourceQuery(LkTransaction::class)
            ->where('tahun', $year)
            ->when($segment !== 'SEMUA', fn (Builder $query) => $query->where('segmen', $segment))
            ->max('bulan');
        $month = $month === null ? null : (int) $month;

        return [
            'month' => $month,
            'month_name' => $month === null ? null : self::MONTHS[$month],
            'completeness' => $month === null ? 'no_data' : 'cannot_be_determined_from_source',
        ];
    }

    /**
     * @return array{
     *     labels: list<string>,
     *     actuals: list<float>,
     *     recurring: list<float>,
     *     projection: list<float>,
     *     actual_total: string,
     *     recurring_total: string,
     *     projection_total: string,
     *     target_total: string,
     *     achievement: float,
     *     cutoff: array{month: ?int, month_name: ?string, completeness: string}
     * }
     */
    public function monthlySummary(int $year, string $segment = 'SEMUA'): array
    {
        $monthlyActuals = array_fill(1, 12, '0.00');
        $rows = $this->sourceQuery(LkTransaction::class)
            ->where('tahun', $year)
            ->when($segment !== 'SEMUA', fn (Builder $query) => $query->where('segmen', $segment))
            ->select('bulan')
            ->selectRaw('SUM(grand_total) AS total')
            ->groupBy('bulan')
            ->get();

        foreach ($rows as $row) {
            $monthlyActuals[(int) $row->bulan] = Decimal::add((string) $row->total);
        }

        $cutoff = $this->cutoffInfo($year, $segment);
        $cutoffMonth = $cutoff['month'] ?? 0;
        $yearEnd = sprintf('%04d-12-31', $year);
        $monthlyRecurring = '0.00';

        if ($segment !== 'PUBLIK') {
            $monthlyRecurring = Decimal::add($monthlyRecurring, (string) $this->activeRecurring(PlnAktif::class, $yearEnd));
        }
        if ($segment !== 'PLN') {
            $monthlyRecurring = Decimal::add($monthlyRecurring, (string) $this->activeRecurring(PublikAktif::class, $yearEnd));
        }

        $targetTotal = '0.00';
        foreach (self::SEGMENTS as $targetSegment) {
            if ($segment === 'SEMUA' || $segment === $targetSegment) {
                $targetTotal = Decimal::add(
                    $targetTotal,
                    $this->targetFor([
                        'tahun' => $year,
                        'bulan' => null,
                        'minggu' => null,
                        'segmen' => $targetSegment,
                        'frekuensi' => 'tahunan',
                    ], $targetSegment),
                );
            }
        }

        $labels = [];
        $actualSeries = [];
        $recurringSeries = [];
        $projectionSeries = [];
        $actualTotal = '0.00';
        $recurringTotal = '0.00';

        foreach (self::MONTHS as $month => $monthName) {
            $actual = $monthlyActuals[$month];
            $recurring = $month > $cutoffMonth ? $monthlyRecurring : '0.00';

            $labels[] = $monthName;
            $actualSeries[] = (float) $actual / 1_000_000_000;
            $recurringSeries[] = (float) $recurring / 1_000_000_000;
            $projectionSeries[] = (float) Decimal::add($actual, $recurring) / 1_000_000_000;
            $actualTotal = Decimal::add($actualTotal, $actual);
            $recurringTotal = Decimal::add($recurringTotal, $recurring);
        }

        $projectionTotal = Decimal::add($actualTotal, $recurringTotal);

        return [
            'labels' => $labels,
            'actuals' => $actualSeries,
            'recurring' => $recurringSeries,
            'projection' => $projectionSeries,
            'actual_total' => $actualTotal,
            'recurring_total' => $recurringTotal,
            'projection_total' => $projectionTotal,
            'target_total' => $targetTotal,
            'achievement' => $this->percentage($projectionTotal, $targetTotal),
            'cutoff' => $cutoff,
        ];
    }

    /**
     * @param  array{tahun: int, bulan: ?int, minggu: ?int, segmen: string, frekuensi: string}  $filters
     * @return array<string, mixed>
     */
    public function segmentDetails(array $filters): array
    {
        $segment = $filters['segmen'];
        $year = $filters['tahun'];
        $transactions = fn (): Builder => $this->sourceQuery(LkTransaction::class)
            ->where('tahun', $year)
            ->where('segmen', $segment)
            ->when($filters['bulan'] !== null, fn (Builder $query) => $query->where('bulan', '<=', $filters['bulan']));
        $pipelineValueColumn = $this->pipelineValueColumn();

        $baaOpen = $this->sourceQuery(BaaOpen::class)
            ->where('segmen', $segment)
            ->select('id', 'id_pa', 'nama_pelanggan', 'layanan', 'harga_lama', 'harga_baru', 'selisih', 'sales')
            ->orderByDesc($pipelineValueColumn)
            ->limit(100)
            ->get();
        $soOpen = $this->sourceQuery(SoOpen::class)
            ->where('segmen', $segment)
            ->select('id', 'id_pa', 'nama_pelanggan', 'layanan', 'harga_lama', 'harga_baru', 'selisih', 'sales')
            ->orderByDesc($pipelineValueColumn)
            ->limit(100)
            ->get();

        $details = [
            'units' => $transactions()
                ->whereNotNull('segmenicon')
                ->where('segmenicon', '<>', '')
                ->select('segmenicon')
                ->selectRaw('SUM(grand_total) AS total')
                ->groupBy('segmenicon')
                ->orderByDesc('total')
                ->limit(10)
                ->get(),
            'co_nr' => $transactions()
                ->selectRaw("COALESCE(NULLIF(TRIM(co_nr), ''), 'Tidak diketahui') AS kategori")
                ->selectRaw('COUNT(*) AS jumlah')
                ->selectRaw('SUM(grand_total) AS total')
                ->groupBy('kategori')
                ->orderBy('kategori')
                ->get(),
            'services' => $transactions()
                ->whereNotNull('icon_product')
                ->where('icon_product', '<>', '')
                ->select('icon_product')
                ->selectRaw('SUM(grand_total) AS total')
                ->groupBy('icon_product')
                ->orderByDesc('total')
                ->limit(10)
                ->get(),
            'baa_open' => $baaOpen,
            'so_open' => $soOpen,
            'pipeline_value_column' => $pipelineValueColumn,
            'potentials' => collect(),
            'potential_optional_columns' => [],
        ];

        $serviceModel = $segment === 'PLN' ? PlnAktif::class : PublikAktif::class;
        $monthlyRecurring = $this->sourceQuery($serviceModel)->exists()
            ? Decimal::add((string) $this->activeRecurring($serviceModel, sprintf('%04d-12-31', $year + 1)))
            : null;
        $coRetention = AppSetting::query()->whereKey('co_retention_pct')->value('value') ?? '100';
        $coEstimate = $monthlyRecurring === null
            ? null
            : Decimal::applyPercentage(Decimal::multiplyByInteger($monthlyRecurring, 12), $coRetention);
        $potentialTotal = $segment === 'PUBLIK'
            ? $this->sourceQuery(PotensiPublik::class)->sum('estimasi_revenue_2027')
            : null;
        $nrProbability = AppSetting::query()->whereKey('nr_probability_pct')->value('value') ?? '100';
        $nrEstimate = $potentialTotal === null || $potentialTotal === 0
            ? null
            : Decimal::applyPercentage((string) $potentialTotal, $nrProbability);

        $details['projection'] = [
            'year' => $year + 1,
            'estimasi_co' => $coEstimate,
            'potensi_nr' => $nrEstimate,
            'total' => $segment === 'PLN'
                ? $coEstimate
                : ($coEstimate !== null && $nrEstimate !== null ? Decimal::add($coEstimate, $nrEstimate) : null),
        ];

        return $details;
    }

    /**
     * @return array{
     *     year: int,
     *     total_co: float,
     *     total_co_formatted: string,
     *     retention_pct: string,
     *     top3_share: float,
     *     top3_amount: float,
     *     segments_top: list<array{label: string, monthly: float, amount: float, share: float, cumulative: float}>,
     *     segments_all: list<array{label: string, monthly: float, amount: float, share: float, cumulative: float}>,
     *     services_donut: list<array{label: string, amount: float, share: float}>,
     *     services_all: list<array{label: string, monthly: float, amount: float, share: float}>,
     *     top15_customers: list<array{label: string, monthly: float, amount: float, share: float}>
     * }
     */
    public function publicCoBreakdown(int $year): array
    {
        $cutoff = sprintf('%04d-12-31', $year);
        $coRetention = (string) (AppSetting::query()->whereKey('co_retention_pct')->value('value') ?? '100');

        $rows = $this->sourceQuery(PublikAktif::class)
            ->where(fn (Builder $query) => $query->whereNull('tanggal_akhir_kontrak')->orWhereDate('tanggal_akhir_kontrak', '>=', $cutoff))
            ->where(fn (Builder $query) => $query->whereNull('tanggal_aktivasi')->orWhereDate('tanggal_aktivasi', '<=', $cutoff))
            ->get(['customer_name', 'harga_pelanggan', 'segmen_customer', 'nama_produk', 'raw_data']);

        $bySegment = [];
        $byService = [];
        $byCustomer = [];
        $totalCo = '0.00';

        foreach ($rows as $row) {
            $monthly = Decimal::add((string) ($row->harga_pelanggan ?? '0.00'));
            $annual = Decimal::applyPercentage(Decimal::multiplyByInteger($monthly, 12), $coRetention);

            $raw = is_array($row->raw_data) ? $row->raw_data : [];
            $segmentName = trim((string) ($row->segmen_customer ?? '')) ?: 'Lainnya';
            $serviceName = trim((string) ($row->nama_produk ?? '')) ?: 'Lain-lain';
            $customerName = trim((string) ($raw['namapelanggan'] ?? $row->customer_name ?? '')) ?: 'Tidak Diketahui';

            $bySegment[$segmentName] = Decimal::add($bySegment[$segmentName] ?? '0.00', $annual);
            $byService[$serviceName] = Decimal::add($byService[$serviceName] ?? '0.00', $annual);
            $byCustomer[$customerName] = Decimal::add($byCustomer[$customerName] ?? '0.00', $annual);
            $totalCo = Decimal::add($totalCo, $annual);
        }

        arsort($bySegment, SORT_NUMERIC);
        arsort($byService, SORT_NUMERIC);
        arsort($byCustomer, SORT_NUMERIC);

        $totalFloat = (float) $totalCo;

        // 1. Semua Segmen CO (untuk Bar Chart Top 6 & Tab Segmen CO)
        $segmentItems = [];
        $cumShare = 0.0;
        foreach ($bySegment as $label => $amount) {
            $amountFloat = (float) $amount;
            $share = $totalFloat > 0 ? round(($amountFloat / $totalFloat) * 100, 2) : 0.0;
            $cumShare = min(100.0, round($cumShare + $share, 2));
            $segmentItems[] = [
                'label' => $label,
                'monthly' => $amountFloat / 12,
                'amount' => $amountFloat,
                'share' => $share,
                'cumulative' => $cumShare,
            ];
        }

        $top3 = array_slice($segmentItems, 0, 3);
        $top3Amount = array_sum(array_column($top3, 'amount'));
        $top3Share = $totalFloat > 0 ? round(($top3Amount / $totalFloat) * 100, 2) : 0.0;

        // 2. Semua Layanan CO (untuk Donut Top 3 & Tab Layanan CO)
        $serviceItems = [];
        foreach ($byService as $label => $amount) {
            $amountFloat = (float) $amount;
            $serviceItems[] = [
                'label' => $label,
                'monthly' => $amountFloat / 12,
                'amount' => $amountFloat,
                'share' => $totalFloat > 0 ? round(($amountFloat / $totalFloat) * 100, 2) : 0.0,
            ];
        }

        $donutItems = array_slice($serviceItems, 0, 3);
        $otherServices = array_slice($serviceItems, 3);
        if (count($otherServices) > 0) {
            $otherAmount = array_sum(array_column($otherServices, 'amount'));
            $donutItems[] = [
                'label' => count($otherServices).' Layanan Lain',
                'amount' => $otherAmount,
                'share' => $totalFloat > 0 ? round(($otherAmount / $totalFloat) * 100, 2) : 0.0,
            ];
        }

        // 3. Top 15 Pelanggan Premium CO
        $top15Customers = [];
        foreach (array_slice($byCustomer, 0, 15, true) as $label => $amount) {
            $amountFloat = (float) $amount;
            $top15Customers[] = [
                'label' => $label,
                'monthly' => $amountFloat / 12,
                'amount' => $amountFloat,
                'share' => $totalFloat > 0 ? round(($amountFloat / $totalFloat) * 100, 2) : 0.0,
            ];
        }

        return [
            'year' => $year,
            'total_co' => $totalFloat,
            'total_co_formatted' => $totalCo,
            'retention_pct' => $coRetention,
            'top3_share' => $top3Share,
            'top3_amount' => $top3Amount,
            'segments_top' => array_slice($segmentItems, 0, 6),
            'segments_all' => $segmentItems,
            'services_donut' => $donutItems,
            'services_all' => $serviceItems,
            'top15_customers' => $top15Customers,
        ];
    }

    /**
     * @param  array{tahun: int, bulan: ?int, minggu: ?int, segmen: string, frekuensi: string}  $filters
     * @return Collection<int, object>
     */
    public function reportRows(array $filters): Collection
    {
        if ($filters['frekuensi'] === 'mingguan') {
            return $this->weeklyQuery($filters)
                ->select('bulan', 'minggu_ke', 'segmen')
                ->selectRaw('SUM(carry_over) as carry_over')
                ->selectRaw('SUM(new_revenue) as new_revenue')
                ->selectRaw('SUM(carry_over + new_revenue) as realisasi')
                ->selectRaw('SUM(recurring_des) as recurring_des')
                ->selectRaw('SUM(baa_open + so_open) as pipeline')
                ->groupBy('bulan', 'minggu_ke', 'segmen')
                ->orderBy('bulan')
                ->orderBy('minggu_ke')
                ->get();
        }

        $query = $this->sourceQuery(LkTransaction::class)
            ->where('tahun', $filters['tahun'])
            ->when($filters['frekuensi'] === 'bulanan', fn (Builder $query) => $query->when(
                $filters['bulan'] !== null,
                fn (Builder $filtered) => $filtered->where('bulan', $filters['bulan']),
            ))
            ->when($filters['segmen'] !== 'SEMUA', fn (Builder $query) => $query->where('segmen', $filters['segmen']))
            ->select('segmen')
            ->selectRaw('0 as carry_over')
            ->selectRaw('SUM(grand_total) as new_revenue')
            ->selectRaw('SUM(grand_total) as realisasi')
            ->selectRaw('0 as recurring_des')
            ->selectRaw('0 as pipeline');

        if ($filters['frekuensi'] === 'bulanan') {
            return $query->addSelect('bulan')
                ->groupBy('bulan', 'segmen')
                ->orderBy('bulan')
                ->get();
        }

        return $query->addSelect('tahun')
            ->groupBy('tahun', 'segmen')
            ->orderBy('tahun')
            ->get();
    }

    /**
     * @param  array{tahun: int, bulan: ?int, minggu: ?int, segmen: string, frekuensi: string}  $filters
     * @return array<string, array<string, string|float>>
     */
    private function metrics(array $filters): array
    {
        $metrics = [];
        foreach (self::SEGMENTS as $segment) {
            $metrics[$segment] = [
                'segmen' => $segment,
                'realisasi' => '0.00',
                'recurring' => '0.00',
                'target' => '0.00',
                'baa_open' => '0.00',
                'so_open' => '0.00',
                'pipeline' => '0.00',
                'potensi_publik' => '0.00',
                'as_is' => '0.00',
                'prognosa' => '0.00',
                'persen_as_is' => 0.0,
                'persen_pencapaian' => 0.0,
            ];
        }

        if ($filters['frekuensi'] === 'mingguan') {
            $weeklyRows = $this->weeklyQuery($filters)
                ->select('segmen')
                ->selectRaw('SUM(carry_over + new_revenue) as total')
                ->groupBy('segmen')
                ->get();

            foreach ($weeklyRows as $row) {
                $metrics[$row->segmen]['realisasi'] = Decimal::add((string) $row->total);
            }
        } else {
            $actuals = $this->sourceQuery(LkTransaction::class)
                ->where('tahun', $filters['tahun'])
                ->when($filters['bulan'] !== null, fn (Builder $query) => $query->where('bulan', '<=', $filters['bulan']))
                ->select('segmen')
                ->selectRaw('SUM(grand_total) as total')
                ->groupBy('segmen')
                ->get();

            foreach ($actuals as $actual) {
                $metrics[$actual->segmen]['realisasi'] = Decimal::add((string) $actual->total);
            }
        }

        $cutoff = sprintf('%04d-12-31', $filters['tahun']);
        $metrics['PLN']['recurring'] = Decimal::add((string) $this->activeRecurring(PlnAktif::class, $cutoff));
        $metrics['PUBLIK']['recurring'] = Decimal::add((string) $this->activeRecurring(PublikAktif::class, $cutoff));

        $pipelineColumn = $this->pipelineValueColumn();
        foreach ([
            BaaOpen::class => 'baa_open',
            SoOpen::class => 'so_open',
        ] as $model => $field) {
            $rows = $this->sourceQuery($model)
                ->select('segmen')
                ->selectRaw('SUM('.DB::getQueryGrammar()->wrap($pipelineColumn).') as total')
                ->groupBy('segmen')
                ->get();

            foreach ($rows as $row) {
                $metrics[$row->segmen][$field] = Decimal::add((string) $row->total);
            }
        }

        $potential = $this->sourceQuery(PotensiPublik::class)
            ->selectRaw('SUM(estimasi_revenue_2027) as total')
            ->value('total');
        $metrics['PUBLIK']['potensi_publik'] = Decimal::add((string) ($potential ?? '0.00'));

        foreach (self::SEGMENTS as $segment) {
            $metrics[$segment]['target'] = Decimal::add($this->targetFor($filters, $segment));
            $metrics[$segment]['pipeline'] = Decimal::add(
                $metrics[$segment]['baa_open'],
                $metrics[$segment]['so_open'],
            );
            $metrics[$segment]['as_is'] = Decimal::add(
                $metrics[$segment]['realisasi'],
                $metrics[$segment]['recurring'],
            );
            $metrics[$segment]['prognosa'] = Decimal::add(
                $metrics[$segment]['as_is'],
                $metrics[$segment]['pipeline'],
            );
            $metrics[$segment]['persen_as_is'] = $this->percentage(
                (string) $metrics[$segment]['as_is'],
                (string) $metrics[$segment]['target'],
            );
            $metrics[$segment]['persen_pencapaian'] = $this->percentage(
                (string) $metrics[$segment]['prognosa'],
                (string) $metrics[$segment]['target'],
            );
        }

        return $metrics;
    }

    /**
     * @param  array{tahun: int, bulan: ?int, minggu: ?int, segmen: string, frekuensi: string}  $filters
     * @return Collection<int, array<string, string>>
     */
    private function salesRows(array $filters): Collection
    {
        $rowsByName = [];
        $append = static function (mixed $name, string $field, mixed $amount) use (&$rowsByName): void {
            $name = trim((string) $name);
            if ($name === '') {
                return;
            }

            $rowsByName[$name] ??= [
                'nama_sales' => $name,
                'realisasi' => '0.00',
                'recurring' => '0.00',
                'as_is' => '0.00',
                'baa_open' => '0.00',
                'so_open' => '0.00',
                'prognosa' => '0.00',
            ];
            $rowsByName[$name][$field] = Decimal::add($rowsByName[$name][$field], (string) $amount);
        };

        if ($filters['frekuensi'] === 'mingguan') {
            $query = SalesPerformance::query()
                ->where('sales_performances.tahun', $filters['tahun'])
                ->when($filters['bulan'] !== null, fn (Builder $query) => $query->where('sales_performances.bulan', $filters['bulan']))
                ->when($filters['minggu'] !== null, fn (Builder $query) => $query->where('sales_performances.minggu_ke', $filters['minggu']))
                ->when($filters['segmen'] !== 'SEMUA', fn (Builder $query) => $query->where('sales_performances.segmen', $filters['segmen']))
                ->join('sales', 'sales_performances.sale_id', '=', 'sales.id')
                ->select('sales.nama_sales')
                ->selectRaw('SUM(sales_performances.realisasi) as total')
                ->groupBy('sales.nama_sales')
                ->get();

            foreach ($query as $row) {
                $append($row->nama_sales, 'realisasi', $row->total);
            }
        } else {
            $actuals = $this->sourceQuery(LkTransaction::class)
                ->where('tahun', $filters['tahun'])
                ->when($filters['bulan'] !== null, fn (Builder $query) => $query->where('bulan', '<=', $filters['bulan']))
                ->when($filters['segmen'] !== 'SEMUA', fn (Builder $query) => $query->where('segmen', $filters['segmen']))
                ->whereNotNull('sales')
                ->select('sales')
                ->selectRaw('SUM(grand_total) as total')
                ->groupBy('sales')
                ->get();

            foreach ($actuals as $row) {
                $append($row->sales, 'realisasi', $row->total);
            }
        }

        $cutoff = sprintf('%04d-12-31', $filters['tahun']);

        if ($filters['segmen'] !== 'PUBLIK') {
            $this->appendActiveSales(PlnAktif::class, $cutoff, $append);
        }
        if ($filters['segmen'] !== 'PLN') {
            $this->appendActiveSales(PublikAktif::class, $cutoff, $append);
        }

        $pipelineColumn = $this->pipelineValueColumn();
        foreach ([
            BaaOpen::class => 'baa_open',
            SoOpen::class => 'so_open',
        ] as $model => $field) {
            $openRows = $this->sourceQuery($model)
                ->when($filters['segmen'] !== 'SEMUA', fn (Builder $query) => $query->where('segmen', $filters['segmen']))
                ->whereNotNull('sales')
                ->select('sales')
                ->selectRaw('SUM('.DB::getQueryGrammar()->wrap($pipelineColumn).') as total')
                ->groupBy('sales')
                ->get();

            foreach ($openRows as $row) {
                $append($row->sales, $field, $row->total);
            }
        }

        foreach ($rowsByName as &$row) {
            $row['recurring'] = Decimal::add($row['recurring']);
            $row['as_is'] = Decimal::add($row['realisasi'], $row['recurring']);
            $row['prognosa'] = Decimal::add(
                $row['as_is'],
                $row['baa_open'],
                $row['so_open'],
            );
        }
        unset($row);

        return collect(array_values($rowsByName))
            ->sort(static fn (array $left, array $right): int => Decimal::compare($right['prognosa'], $left['prognosa']))
            ->values();
    }

    /**
     * @param  callable(mixed, string, mixed): void  $append
     */
    private function appendActiveSales(string $model, string $cutoff, callable $append): void
    {
        $rows = $this->sourceQuery($model)
            ->where(fn (Builder $query) => $query->whereNull('tanggal_akhir_kontrak')->orWhereDate('tanggal_akhir_kontrak', '>=', $cutoff))
            ->where(fn (Builder $query) => $query->whereNull('tanggal_aktivasi')->orWhereDate('tanggal_aktivasi', '<=', $cutoff))
            ->whereNotNull('sales')
            ->select('sales')
            ->selectRaw('SUM(harga_pelanggan) as total')
            ->groupBy('sales')
            ->get();

        foreach ($rows as $row) {
            $append($row->sales, 'recurring', $row->total);
        }
    }

    private function activeRecurring(string $model, string $cutoff): mixed
    {
        return $this->sourceQuery($model)
            ->where(fn (Builder $query) => $query->whereNull('tanggal_akhir_kontrak')->orWhereDate('tanggal_akhir_kontrak', '>=', $cutoff))
            ->where(fn (Builder $query) => $query->whereNull('tanggal_aktivasi')->orWhereDate('tanggal_aktivasi', '<=', $cutoff))
            ->sum('harga_pelanggan');
    }

    /**
     * @param  array{tahun: int, bulan: ?int, minggu: ?int, segmen: string, frekuensi: string}  $filters
     */
    private function targetFor(array $filters, string $segment): string
    {
        $periodStart = match ($filters['frekuensi']) {
            'mingguan' => now()->setDate($filters['tahun'], $filters['bulan'] ?? 1, 1)
                ->addWeeks(max(0, ($filters['minggu'] ?? 1) - 1))->startOfWeek()->toDateString(),
            'bulanan' => sprintf('%04d-%02d-01', $filters['tahun'], $filters['bulan'] ?? 1),
            default => sprintf('%04d-01-01', $filters['tahun']),
        };

        $target = RevenueTarget::query()
            ->where('frekuensi', $filters['frekuensi'])
            ->whereDate('periode_mulai', $periodStart)
            ->where('segmen', $segment)
            ->value('target_nominal');

        if ($target !== null) {
            return (string) $target;
        }

        return (string) (RevenueTarget::query()
            ->where('frekuensi', 'tahunan')
            ->where('tahun', $filters['tahun'])
            ->where('segmen', $segment)
            ->value('target_nominal') ?? '0.00');
    }

    /**
     * @param  array<string, array<string, string|float>>  $rows
     * @return array<string, string|float>
     */
    private function totals(array $rows): array
    {
        $total = [
            'segmen' => 'TOTAL',
            'realisasi' => '0.00',
            'recurring' => '0.00',
            'target' => '0.00',
            'baa_open' => '0.00',
            'so_open' => '0.00',
            'pipeline' => '0.00',
            'potensi_publik' => '0.00',
            'as_is' => '0.00',
            'prognosa' => '0.00',
            'persen_as_is' => 0.0,
            'persen_pencapaian' => 0.0,
        ];

        foreach ($rows as $row) {
            foreach (['realisasi', 'recurring', 'target', 'baa_open', 'so_open', 'pipeline', 'potensi_publik', 'as_is', 'prognosa'] as $field) {
                $total[$field] = Decimal::add((string) $total[$field], (string) $row[$field]);
            }
        }

        $total['persen_pencapaian'] = $this->percentage((string) $total['prognosa'], (string) $total['target']);
        $total['persen_as_is'] = $this->percentage((string) $total['as_is'], (string) $total['target']);

        return $total;
    }

    /**
     * @param  Collection<int, array<string, string>>  $sales
     * @return array<string, string>
     */
    private function salesTotals(Collection $sales): array
    {
        $totals = [
            'realisasi' => '0.00',
            'recurring' => '0.00',
            'as_is' => '0.00',
            'baa_open' => '0.00',
            'so_open' => '0.00',
            'prognosa' => '0.00',
        ];

        foreach ($sales as $row) {
            foreach (array_keys($totals) as $field) {
                $totals[$field] = Decimal::add($totals[$field], $row[$field]);
            }
        }

        return $totals;
    }

    /**
     * @param  array{tahun: int, bulan: ?int, minggu: ?int, segmen: string, frekuensi: string}  $filters
     * @return array{labels: list<string>, datasets: list<array{label: string, data: list<float>}>}
     */
    private function timeSeries(array $filters): array
    {
        $labels = [];
        $values = [];

        if ($filters['frekuensi'] === 'mingguan') {
            $weeklyRows = $this->weeklyQuery($filters)
                ->select('tanggal_cutoff')
                ->selectRaw('SUM(carry_over + new_revenue) as total')
                ->groupBy('tanggal_cutoff')
                ->orderBy('tanggal_cutoff')
                ->get();

            foreach ($weeklyRows as $row) {
                $labels[] = (string) $row->tanggal_cutoff;
                $values[] = (float) $row->total / 1_000_000_000;
            }
        } elseif ($filters['frekuensi'] === 'bulanan') {
            $monthlyRows = $this->sourceQuery(LkTransaction::class)
                ->where('tahun', $filters['tahun'])
                ->when($filters['segmen'] !== 'SEMUA', fn (Builder $query) => $query->where('segmen', $filters['segmen']))
                ->select('bulan')
                ->selectRaw('SUM(grand_total) as total')
                ->groupBy('bulan')
                ->orderBy('bulan')
                ->get();

            foreach ($monthlyRows as $row) {
                $labels[] = self::MONTHS[(int) $row->bulan];
                $values[] = (float) $row->total / 1_000_000_000;
            }
        } else {
            $yearlyRows = $this->sourceQuery(LkTransaction::class)
                ->when($filters['segmen'] !== 'SEMUA', fn (Builder $query) => $query->where('segmen', $filters['segmen']))
                ->select('tahun')
                ->selectRaw('SUM(grand_total) as total')
                ->groupBy('tahun')
                ->orderBy('tahun')
                ->get();

            foreach ($yearlyRows as $row) {
                $labels[] = (string) $row->tahun;
                $values[] = (float) $row->total / 1_000_000_000;
            }
        }

        return [
            'labels' => $labels,
            'datasets' => [['label' => 'Realisasi (Rp Miliar)', 'data' => $values]],
        ];
    }

    /**
     * @param  array{tahun: int, bulan: ?int, minggu: ?int, segmen: string, frekuensi: string}  $filters
     */
    private function weeklyQuery(array $filters): Builder
    {
        return WeeklyRevenue::query()
            ->where('tahun', $filters['tahun'])
            ->when($filters['bulan'] !== null, fn (Builder $query) => $query->where('bulan', $filters['bulan']))
            ->when($filters['minggu'] !== null, fn (Builder $query) => $query->where('minggu_ke', $filters['minggu']))
            ->when($filters['segmen'] !== 'SEMUA', fn (Builder $query) => $query->where('segmen', $filters['segmen']));
    }

    /**
     * @param  class-string  $model
     */
    private function sourceQuery(string $model): Builder
    {
        $query = $model::query();
        if (! $this->importBatchIdResolved) {
            $this->latestImportBatchId = ImportBatch::query()
                ->where('status', 'completed')
                ->latest('id')
                ->value('id');
            $this->importBatchIdResolved = true;
        }

        return $this->latestImportBatchId === null
            ? $query->whereNull('import_batch_id')
            : $query->where('import_batch_id', $this->latestImportBatchId);
    }

    private function pipelineValueColumn(): string
    {
        $column = AppSetting::query()
            ->whereKey('pipeline_value_column')
            ->value('value');

        return in_array($column, ['selisih', 'harga_baru'], true) ? $column : 'selisih';
    }

    /**
     * @param  array<string, string|float>  $metrics
     */
    private function percentage(string $amount, string $target): float
    {
        return Decimal::compare($target, '0') > 0 ? (float) $amount / (float) $target * 100 : 0.0;
    }

    /**
     * @param  array{tahun: int, bulan: ?int, minggu: ?int, segmen: string, frekuensi: string}  $filters
     */
    private function periodLabel(array $filters): string
    {
        if ($filters['bulan'] !== null && $filters['frekuensi'] !== 'mingguan') {
            return 'Jan s.d. '.self::MONTHS[$filters['bulan']];
        }

        return match ($filters['frekuensi']) {
            'mingguan' => 'Minggu '.($filters['minggu'] ?? 'semua'),
            'bulanan' => self::MONTHS[$filters['bulan'] ?? 1],
            default => (string) $filters['tahun'],
        };
    }
}
