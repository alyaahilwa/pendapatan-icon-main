<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateProjectionSettingsRequest;
use App\Http\Requests\UpsertSalesAliasRequest;
use App\Models\AppSetting;
use App\Models\SalesAlias;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminDataController extends Controller
{
    public function index(): View
    {
        return view('admin.data', [
            'aliases' => SalesAlias::query()->orderBy('nama_kanonis')->orderBy('alias')->paginate(30),
            'canonicalSales' => config('excel_mapping.canonical_sales', []),
            'settings' => AppSetting::query()->get()->keyBy('key'),
        ]);
    }

    public function storeAlias(UpsertSalesAliasRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $alias = Str::upper(preg_replace('/\s+/u', ' ', trim($validated['alias'])) ?? trim($validated['alias']));

        SalesAlias::query()->updateOrCreate(
            ['alias' => $alias],
            [
                'nama_kanonis' => $validated['nama_kanonis'],
                'pic' => $validated['pic'] ?? null,
                'aktif' => true,
            ],
        );

        return back()->with('success', 'Alias sales berhasil disimpan.');
    }

    public function destroyAlias(SalesAlias $salesAlias): RedirectResponse
    {
        abort_unless($salesAlias->alias !== $salesAlias->nama_kanonis, 422, 'Alias kanonis tidak dapat dihapus.');

        $salesAlias->delete();

        return back()->with('success', 'Alias sales berhasil dihapus.');
    }

    public function updateSettings(UpdateProjectionSettingsRequest $request): RedirectResponse
    {
        $now = now();
        $labels = [
            'co_retention_pct' => 'Retensi CO (%)',
            'nr_probability_pct' => 'Probabilitas NR (%)',
            'pipeline_value_column' => 'Kolom nilai BAA/SO Open',
        ];
        $settings = [];

        foreach ($request->validated() as $key => $value) {
            $settings[] = [
                'key' => $key,
                'value' => (string) $value,
                'label' => $labels[$key],
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        AppSetting::query()->upsert($settings, ['key'], ['value', 'label', 'updated_at']);

        return back()->with('success', 'Parameter proyeksi berhasil diperbarui.');
    }
}
