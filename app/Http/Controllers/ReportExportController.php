<?php

namespace App\Http\Controllers;

use App\Services\DashboardMetricService;
use App\Services\ReportExportService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportExportController extends Controller
{
    public function __invoke(
        Request $request,
        DashboardMetricService $metrics,
        ReportExportService $exports,
    ): StreamedResponse {
        $validated = $request->validate([
            'tahun' => ['nullable', 'integer', 'between:2000,2100'],
            'bulan' => ['nullable', 'integer', 'between:1,12'],
            'minggu' => ['nullable', 'integer', 'between:1,53'],
            'frekuensi' => ['nullable', 'in:mingguan,bulanan,tahunan'],
            'segmen' => ['nullable', 'in:SEMUA,PLN,PUBLIK'],
        ]);
        $years = $metrics->availableYears();
        $filters = [
            'tahun' => (int) ($validated['tahun'] ?? $years[0] ?? now()->year),
            'bulan' => isset($validated['bulan']) ? (int) $validated['bulan'] : null,
            'minggu' => isset($validated['minggu']) ? (int) $validated['minggu'] : null,
            'frekuensi' => $validated['frekuensi'] ?? 'tahunan',
            'segmen' => $validated['segmen'] ?? 'SEMUA',
        ];

        return $exports->csv($filters);
    }
}
