<?php

namespace App\Http\Controllers;

use App\Http\Requests\SalesFilterRequest;
use App\Services\DashboardMetricService;
use App\Services\SalesPerformanceService;
use App\Support\CanonicalSales;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class SalesController extends Controller
{
    private const MONTHS = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    public function index(
        SalesFilterRequest $request,
        DashboardMetricService $dashboard,
        SalesPerformanceService $sales,
    ): View {
        $filters = $this->filters($request, $dashboard);
        $performance = $sales->performance($filters);

        return view('sales.index', [
            'filters' => $filters,
            'years' => $dashboard->availableYears(),
            'months' => self::MONTHS,
            'salesOptions' => CanonicalSales::all(),
            ...$performance,
        ]);
    }

    public function data(
        SalesFilterRequest $request,
        DashboardMetricService $dashboard,
        SalesPerformanceService $sales,
    ): JsonResponse {
        return response()->json($sales->performance($this->filters($request, $dashboard)));
    }

    /**
     * @return array{tahun: int, bulan: ?int, minggu: ?int, frekuensi: string, segmen: string, sales: ?string, scenario: string}
     */
    private function filters(SalesFilterRequest $request, DashboardMetricService $dashboard): array
    {
        $validated = $request->validated();
        $years = $dashboard->availableYears();

        return [
            'tahun' => (int) ($validated['tahun'] ?? $years[0] ?? now()->year),
            'bulan' => isset($validated['bulan']) ? (int) $validated['bulan'] : null,
            'minggu' => isset($validated['minggu']) ? (int) $validated['minggu'] : null,
            'frekuensi' => $validated['frekuensi'] ?? 'tahunan',
            'segmen' => $validated['segmen'] ?? 'SEMUA',
            'sales' => isset($validated['sales']) && $validated['sales'] !== ''
                ? strtoupper(trim($validated['sales']))
                : null,
            'scenario' => $validated['scenario'] ?? 'as_is',
        ];
    }
}
