<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRevenueTargetRequest;
use App\Models\RevenueTarget;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class TargetController extends Controller
{
    public function index(): View
    {
        return view('admin.targets', [
            'targets' => RevenueTarget::query()
                ->orderByDesc('periode_mulai')
                ->orderBy('segmen')
                ->paginate(20),
        ]);
    }

    public function store(StoreRevenueTargetRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $periodStart = CarbonImmutable::parse($validated['periode_mulai']);

        $periodStart = match ($validated['frekuensi']) {
            'mingguan' => $periodStart->startOfWeek(),
            'bulanan' => $periodStart->startOfMonth(),
            'tahunan' => $periodStart->startOfYear(),
        };

        $now = now();

        RevenueTarget::query()->upsert(
            [[
                'frekuensi' => $validated['frekuensi'],
                'periode_mulai' => $periodStart->toDateString(),
                'segmen' => $validated['segmen'],
                'tahun' => (int) $periodStart->format('Y'),
                'bulan' => $validated['frekuensi'] === 'tahunan'
                    ? null
                    : (int) $periodStart->format('n'),
                'target_nominal' => $validated['target_nominal'],
                'created_at' => $now,
                'updated_at' => $now,
            ]],
            ['frekuensi', 'periode_mulai', 'segmen'],
            ['tahun', 'bulan', 'target_nominal', 'updated_at'],
        );

        return back()->with('success', 'Target RKAP berhasil disimpan.');
    }
}
