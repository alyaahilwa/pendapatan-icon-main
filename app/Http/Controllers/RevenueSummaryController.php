<?php

namespace App\Http\Controllers;

use App\Services\DashboardMetricService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RevenueSummaryController extends Controller
{
    public function show(Request $request, DashboardMetricService $metrics): JsonResponse
    {
        $validated = $request->validate([
            'year' => ['sometimes', 'integer', 'between:2000,2100'],
        ]);

        return response()->json($metrics->revenueSummary((int) ($validated['year'] ?? 2026)));
    }
}
