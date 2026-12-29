<?php

namespace App\Http\Controllers;

use App\Services\DashboardMetricService;
use App\Services\PublicPotentialService;
use App\Services\SalesPerformanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DashboardController extends Controller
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

    public function index(
        Request $request,
        DashboardMetricService $metrics,
        SalesPerformanceService $sales,
    ): View {
        if ($request->hasAny(['bulan', 'minggu', 'segmen', 'frekuensi'])) {
            return $this->dashboard($request, $metrics);
        }

        $filters = $this->filters($request, $metrics);

        return view('dashboard.executive', [
            'filters' => $filters,
            'years' => $metrics->availableYears(),
            'summary' => $metrics->revenueSummary($filters['tahun']),
            'cutoff' => $metrics->cutoffInfo($filters['tahun']),
            'monthlySummary' => $metrics->monthlySummary($filters['tahun']),
            'summaryUrl' => route('api.v1.revenue-summary'),
            'salesPerformance' => $sales->performance([
                'tahun' => $filters['tahun'],
                'bulan' => null,
                'minggu' => null,
                'frekuensi' => 'bulanan',
                'segmen' => 'SEMUA',
                'sales' => null,
                'scenario' => 'as_is',
            ]),
            'salesOptions' => config('excel_mapping.canonical_sales', []),
            'salesDataUrl' => route('sales.data'),
        ]);
    }

    public function segment(
        Request $request,
        DashboardMetricService $metrics,
        PublicPotentialService $potentials,
        SalesPerformanceService $sales,
        string $segment,
    ): View {
        abort_unless(in_array($segment, ['PLN', 'PUBLIK'], true), 404);

        $filters = $this->filters($request, $metrics, $segment);
        $dashboard = $metrics->segmentDashboard($filters);

        $salesPerformance = $segment === 'PLN'
            ? $sales->performance([
                'tahun' => $filters['tahun'],
                'bulan' => $filters['bulan'],
                'minggu' => $filters['minggu'],
                'frekuensi' => $filters['frekuensi'] === 'mingguan' ? 'mingguan' : 'bulanan',
                'segmen' => 'PLN',
                'sales' => null,
                'scenario' => 'as_is',
            ])
            : null;

        return view('dashboard.segment', [
            'filters' => $filters,
            'months' => self::MONTHS,
            'years' => $metrics->availableYears(),
            'periodLabel' => $dashboard['periodLabel'],
            'segment' => $segment,
            'metric' => $dashboard['metric'],
            'details' => $metrics->segmentDetails($filters),
            'potentialData' => $segment === 'PUBLIK' ? $potentials->listing() : null,
            'potentialDataUrl' => $segment === 'PUBLIK' ? route('api.segment.public.potentials') : null,
            'monthlySummary' => $metrics->monthlySummary($filters['tahun'], $segment),
            'cutoff' => $metrics->cutoffInfo($filters['tahun'], $segment),
            'coBreakdown' => $segment === 'PUBLIK' ? $metrics->publicCoBreakdown((int) $filters['tahun'] + 1) : null,
            'salesPerformance' => $salesPerformance,
            'salesOptions' => $segment === 'PLN' ? config('excel_mapping.canonical_sales', []) : [],
            'salesDataUrl' => $segment === 'PLN' ? route('sales.data') : null,
            'exportUrl' => route('reports.export', array_filter([
                'tahun' => $filters['tahun'],
                'frekuensi' => $filters['frekuensi'],
                'bulan' => $filters['bulan'],
                'minggu' => $filters['minggu'],
                'segmen' => $segment,
            ], static fn (mixed $value): bool => $value !== null && $value !== '')),
        ]);
    }

    public function publicPotentials(Request $request, PublicPotentialService $potentials): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'priority' => ['nullable', 'string', 'max:255'],
            'pic' => ['nullable', 'string', 'max:255'],
            'has_issue' => ['nullable', Rule::in(['all', '1', '0'])],
            'sort_by' => ['nullable', Rule::in([
                'project',
                'pic',
                'priority',
                'nominal_revenue',
                'satuan_periode',
                'estimasi_revenue_2027',
            ])],
            'sort_dir' => ['nullable', Rule::in(['asc', 'desc'])],
            'per_page' => ['nullable', Rule::in(['5', '10', '25', 'all'])],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        return response()->json($potentials->listing($filters));
    }

    public function performance(Request $request, DashboardMetricService $metrics): View
    {
        $filters = $this->filters($request, $metrics);
        $dashboard = $metrics->dashboard($filters);
        $topSales = $dashboard['topSales'];

        return view('sales.performance', [
            'filters' => $filters,
            'months' => self::MONTHS,
            'years' => $metrics->availableYears(),
            'periodLabel' => $dashboard['periodLabel'],
            'rows' => $dashboard['salesRows'],
            'totals' => $dashboard['salesTotals'],
            'topSales' => $topSales,
            'chart' => [
                'labels' => $topSales->map(fn (array $row): string => $row['nama_sales'])->all(),
                'datasets' => [
                    ['label' => 'Realisasi', 'data' => $topSales->map(fn (array $row): float => (float) $row['realisasi'] / 1_000_000_000)->all()],
                    ['label' => 'As Is pendapatan (realisasi + recurring)', 'data' => $topSales->map(fn (array $row): float => (float) $row['as_is'] / 1_000_000_000)->all()],
                    ['label' => 'Prognosa', 'data' => $topSales->map(fn (array $row): float => (float) $row['prognosa'] / 1_000_000_000)->all()],
                ],
            ],
        ]);
    }

    public function reports(Request $request, DashboardMetricService $metrics): View
    {
        $filters = $this->filters($request, $metrics);

        return view('reports.index', [
            'filters' => $filters,
            'type' => $filters['frekuensi'],
            'rows' => $metrics->reportRows($filters),
            'months' => self::MONTHS,
            'years' => $metrics->availableYears(),
        ]);
    }

    public function data(Request $request, DashboardMetricService $metrics): JsonResponse
    {
        $filters = $this->filters($request, $metrics);

        return response()->json($metrics->jsonData($filters));
    }

    private function dashboard(Request $request, DashboardMetricService $metrics, ?string $forcedSegment = null): View
    {
        $filters = $this->filters($request, $metrics, $forcedSegment);
        $dashboard = $metrics->dashboard($filters);
        $segments = $dashboard['segmentRows'];
        $topSales = $dashboard['topSales'];

        return view('dashboard.index', [
            'filters' => $filters,
            'months' => self::MONTHS,
            'years' => $metrics->availableYears(),
            'periodLabel' => $dashboard['periodLabel'],
            'segmentRows' => $segments,
            'totalRow' => $dashboard['totalRow'],
            'topSales' => $topSales,
            'metrics' => $dashboard['metrics'],
            'cutoff' => $dashboard['cutoff'],
            'charts' => [
                'series' => $dashboard['series'],
                'sales' => [
                    'labels' => $topSales->map(fn (array $row): string => $row['nama_sales'])->all(),
                    'data' => $topSales->map(fn (array $row): float => (float) $row['prognosa'] / 1_000_000_000)->all(),
                ],
            ],
        ]);
    }

    /**
     * @return array{tahun: int, bulan: ?int, minggu: ?int, segmen: string, frekuensi: string}
     */
    private function filters(Request $request, DashboardMetricService $metrics, ?string $forcedSegment = null): array
    {
        $validated = $request->validate([
            'tahun' => ['nullable', 'integer', 'between:2000,2100'],
            'bulan' => ['nullable', 'integer', 'between:1,12'],
            'minggu' => ['nullable', 'integer', 'between:1,53'],
            'segmen' => ['nullable', 'in:SEMUA,PUBLIK,PLN'],
            'frekuensi' => ['nullable', 'in:mingguan,bulanan,tahunan'],
        ]);
        $years = $metrics->availableYears();

        return [
            'tahun' => (int) ($validated['tahun'] ?? $years[0] ?? 2026),
            'bulan' => isset($validated['bulan']) ? (int) $validated['bulan'] : null,
            'minggu' => isset($validated['minggu']) ? (int) $validated['minggu'] : null,
            'segmen' => $forcedSegment ?? ($validated['segmen'] ?? 'SEMUA'),
            'frekuensi' => $validated['frekuensi'] ?? 'tahunan',
        ];
    }
}
