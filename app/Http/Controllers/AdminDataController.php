<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCanonicalSalesRequest;
use App\Http\Requests\UpdateProjectionSettingsRequest;
use App\Http\Requests\UpsertSalesAliasRequest;
use App\Models\AppSetting;
use App\Models\SalesAlias;
use App\Support\CanonicalSales;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AdminDataController extends Controller
{
    public function index(): View
    {
        return view('admin.data', [
            'canonicalSalesRecords' => SalesAlias::query()
                ->whereColumn('alias', 'nama_kanonis')
                ->orderBy('nama_kanonis')
                ->get(),
            'aliases' => SalesAlias::query()->orderBy('nama_kanonis')->orderBy('alias')->paginate(30),
            'canonicalSales' => CanonicalSales::all(),
            'settings' => AppSetting::query()->get()->keyBy('key'),
        ]);
    }

    public function storeCanonicalSales(StoreCanonicalSalesRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $canonicalName = CanonicalSales::normalize($validated['nama_sales']);

        SalesAlias::query()->updateOrCreate(
            ['alias' => $canonicalName],
            [
                'nama_kanonis' => $canonicalName,
                'pic' => $validated['pic'] ?? null,
                'aktif' => true,
            ],
        );

        return back()->with('success', "Nama sales {$canonicalName} berhasil disimpan.");
    }

    public function destroyCanonicalSales(SalesAlias $salesAlias): RedirectResponse
    {
        abort_unless($salesAlias->alias === $salesAlias->nama_kanonis, 422, 'Data bukan merupakan nama sales kanonis.');

        $hasDependentAliases = SalesAlias::query()
            ->where('nama_kanonis', $salesAlias->nama_kanonis)
            ->whereColumn('alias', '<>', 'nama_kanonis')
            ->exists();

        if ($hasDependentAliases) {
            return back()->withErrors([
                'nama_sales' => "Nama sales {$salesAlias->nama_kanonis} masih memiliki alias terkait. Hapus aliasnya terlebih dahulu.",
            ]);
        }

        $salesAlias->delete();

        return back()->with('success', "Nama sales {$salesAlias->nama_kanonis} berhasil dihapus.");
    }

    public function storeAlias(UpsertSalesAliasRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $alias = CanonicalSales::normalize($validated['alias']);

        SalesAlias::query()->updateOrCreate(
            ['alias' => $alias],
            [
                'nama_kanonis' => CanonicalSales::normalize($validated['nama_kanonis']),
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
