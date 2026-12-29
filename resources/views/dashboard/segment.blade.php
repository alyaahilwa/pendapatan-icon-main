@extends('layouts.app')

@section('title', 'Segmen '.$segment)
@section('page-heading', 'Dashboard Segmen '.$segment)

@section('content')
    @php
        $projection = $details['projection'];
        $projectionValue = static fn (mixed $value): string => $value === null
            ? 'Belum ada sumber data'
            : \App\Support\Currency::format($value);
    @endphp

    <div class="space-y-5">
        <section class="flex flex-col gap-4 xl:flex-row xl:items-end xl:justify-between">
            <div>
                <p class="text-sm font-semibold {{ $segment === 'PLN' ? 'text-blue-700' : 'text-violet-700' }}">
                    SBU Regional Sumbagsel · Tahun {{ $filters['tahun'] }}
                </p>
                <h2 class="mt-1 text-2xl font-bold tracking-tight text-slate-900">Segmen {{ $segment }}</h2>
                <p class="mt-1 text-sm text-slate-600">Realisasi {{ $periodLabel }}, recurring, pipeline, dan proyeksi segmen.</p>
            </div>
            <form method="GET" action="{{ route('segment.'.strtolower($segment)) }}" class="grid grid-cols-2 gap-3 rounded-2xl border border-slate-200 bg-white p-3 sm:grid-cols-3 xl:grid-cols-5">
                <label class="text-xs font-medium text-slate-600">Tahun
                    <select name="tahun" class="filter-select">
                        @foreach(array_unique(array_merge($years, [$filters['tahun']])) as $year)
                            <option value="{{ $year }}" @selected($filters['tahun'] === (int) $year)>{{ $year }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="text-xs font-medium text-slate-600">Rekap
                    <select name="frekuensi" class="filter-select">
                        <option value="mingguan" @selected($filters['frekuensi'] === 'mingguan')>Mingguan</option>
                        <option value="bulanan" @selected($filters['frekuensi'] === 'bulanan')>Bulanan</option>
                        <option value="tahunan" @selected($filters['frekuensi'] === 'tahunan')>Tahunan</option>
                    </select>
                </label>
                <label class="text-xs font-medium text-slate-600">Bulan
                    <select name="bulan" class="filter-select">
                        <option value="">Semua bulan</option>
                        @foreach($months as $number => $month)
                            <option value="{{ $number }}" @selected($filters['bulan'] === $number)>{{ $month }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="text-xs font-medium text-slate-600">Minggu ke
                    <select name="minggu" class="filter-select">
                        <option value="">Semua minggu</option>
                        @foreach(range(1, 53) as $number)
                            <option value="{{ $number }}" @selected($filters['minggu'] === $number)>Minggu {{ $number }}</option>
                        @endforeach
                    </select>
                </label>
                <button class="col-span-2 self-end rounded-xl bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-800 sm:col-span-1">Terapkan Filter</button>
            </form>
        </section>

        <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4" aria-label="KPI segmen {{ $segment }}">
            @foreach([
                ['Realisasi '.$periodLabel, $metric['realisasi']],
                ['Recurring', $metric['recurring']],
                ['As Is', $metric['as_is']],
                ['Target RKAP', $metric['target']],
                ['BAA Open', $metric['baa_open']],
                ['SO Open', $metric['so_open']],
                ['Prognosa '.$filters['tahun'], $metric['prognosa']],
                ['Pencapaian Prognosa', number_format($metric['persen_pencapaian'], 2, ',', '.').'%'],
            ] as [$label, $value])
                <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-600">{{ $label }}</p>
                    <p class="mt-2 break-words text-lg font-bold text-slate-900">
                        {{ is_string($value) && str_ends_with($value, '%') ? $value : \App\Support\Currency::format($value) }}
                    </p>
                </article>
            @endforeach
        </section>

        <section class="grid gap-4 xl:grid-cols-2">
            <article class="panel">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h3 class="text-lg font-semibold text-slate-900">Tren Pendapatan Bulanan {{ $filters['tahun'] }}</h3>
                        <p class="mt-1 text-sm text-slate-600">Realisasi dan recurring sesudah cutoff segmen.</p>
                    </div>
                    <span class="rounded-full {{ $segment === 'PLN' ? 'bg-blue-50 text-blue-800' : 'bg-violet-50 text-violet-800' }} px-3 py-1 text-xs font-semibold">Segmen {{ $segment }}</span>
                </div>
                <div class="mt-4 h-72">
                    <canvas id="segmentMonthlyChart" role="img" aria-label="Grafik bulanan segmen {{ $segment }}"></canvas>
                </div>
                <script>
                    window.segmentMonthlyLabel = {{ \Illuminate\Support\Js::from($segment) }};
                    window.segmentMonthlyData = (() => {
                        const s = {{ \Illuminate\Support\Js::from($monthlySummary ?? []) }};
                        const nested = s && typeof s === 'object' ? (s.series || s.data || {}) : {};
                        const toArr = (v) => Array.isArray(v) ? v.map((n) => Number(n ?? 0)) : [];
                        return {
                            labels: Array.isArray(s?.labels)
                                ? s.labels
                                : (Array.isArray(s?.months) ? s.months : (Array.isArray(nested?.labels) ? nested.labels : [])),
                            actuals: toArr(s?.actuals ?? s?.actual ?? s?.actualSeries ?? s?.actual_series ?? s?.realisasi ?? nested?.actuals ?? nested?.actual ?? nested?.actualSeries ?? nested?.actual_series ?? []),
                            recurring: toArr(s?.recurring ?? s?.recurringSeries ?? s?.recurring_series ?? nested?.recurring ?? nested?.recurringSeries ?? nested?.recurring_series ?? []),
                            projection: toArr(s?.projection ?? s?.projections ?? s?.projectionSeries ?? s?.projection_series ?? s?.prognosa ?? s?.prognosaSeries ?? s?.prognosa_series ?? nested?.projection ?? nested?.projections ?? nested?.projectionSeries ?? nested?.projection_series ?? []),
                        };
                    })();
                </script>
                <p class="mt-3 text-xs text-slate-600">
                    @if($cutoff['month_name'])
                        Cutoff bulan posting terakhir segmen {{ $segment }}: {{ $cutoff['month_name'] }}. Kelengkapan bulan tidak dapat dipastikan dari data sumber.
                    @else
                        Belum ada realisasi LK untuk segmen {{ $segment }} pada tahun ini.
                    @endif
                </p>
            </article>

            <article class="panel">
                <h3 class="text-lg font-semibold text-slate-900">Proyeksi {{ $projection['year'] }}</h3>
                <p class="mt-1 text-sm text-slate-600">Estimasi CO menggunakan run-rate recurring Desember dan retensi yang dikonfigurasi admin.</p>
                <div class="mt-4 grid gap-3 {{ $segment === 'PUBLIK' ? 'sm:grid-cols-3' : 'sm:grid-cols-1' }}">
                    <div class="rounded-xl bg-slate-50 p-4">
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-600">Estimasi CO {{ $segment }} {{ $projection['year'] }}</p>
                        <p class="mt-2 break-words font-bold text-slate-900">{{ $projectionValue($projection['estimasi_co']) }}</p>
                    </div>
                    @if($segment === 'PUBLIK')
                        <div class="rounded-xl bg-violet-50 p-4">
                            <p class="text-xs font-semibold uppercase tracking-wide text-violet-800">Potensi NR Publik {{ $projection['year'] }}</p>
                            <p class="mt-2 break-words font-bold text-slate-900">{{ $projectionValue($projection['potensi_nr']) }}</p>
                        </div>
                        <div class="rounded-xl bg-blue-50 p-4">
                            <p class="text-xs font-semibold uppercase tracking-wide text-blue-800">Total Proyeksi Publik {{ $projection['year'] }}</p>
                            <p class="mt-2 break-words font-bold text-slate-900">{{ $projectionValue($projection['total']) }}</p>
                        </div>
                    @endif
                </div>
            </article>
        </section>

        @if($segment === 'PLN')
            <section class="grid gap-4 xl:grid-cols-3">
                @foreach([
                    ['Top Unit / Entitas PLN · SEGMENICON', $details['units'], 'segmenicon', 'total'],
                    ['Komposisi CO / NR', $details['co_nr'], 'kategori', 'total'],
                    ['Top Layanan', $details['services'], 'icon_product', 'total'],
                ] as [$title, $rows, $labelColumn, $amountColumn])
                    <article class="panel">
                        <h3 class="text-base font-semibold text-slate-900">{{ $title }}</h3>
                        @if($rows->isEmpty())
                            <p class="mt-4 rounded-xl bg-slate-50 px-4 py-6 text-center text-sm text-slate-600">Belum ada data pada periode ini.</p>
                        @else
                            <div class="mt-3 overflow-x-auto">
                                <table class="data-table">
                                    <thead><tr><th>Nama</th><th>Nilai</th></tr></thead>
                                    <tbody>
                                        @foreach($rows as $row)
                                            <tr>
                                                <td>{{ $row->{$labelColumn} }}</td>
                                                <td>{{ \App\Support\Currency::format($row->{$amountColumn}) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </article>
                @endforeach
            </section>
        @else
            @php
                $potentialSummary = $potentialData['summary'];
                $priorityCards = [
                    ['key' => 'high', 'value' => 'High', 'label' => 'High', 'count' => $potentialSummary['high']['project_count'], 'amount' => $potentialSummary['high']['estimasi_revenue_2027']],
                    ['key' => 'medium', 'value' => 'Medium', 'label' => 'Medium', 'count' => $potentialSummary['medium']['project_count'], 'amount' => $potentialSummary['medium']['estimasi_revenue_2027']],
                    ['key' => 'low', 'value' => 'Low', 'label' => 'Low', 'count' => $potentialSummary['low']['project_count'], 'amount' => $potentialSummary['low']['estimasi_revenue_2027']],
                    ['key' => 'total', 'value' => 'all', 'label' => 'Total Potensi 2027', 'count' => $potentialSummary['total']['project_count'], 'amount' => $potentialSummary['total']['estimasi_revenue_2027']],
                ];
            @endphp

            <style>
                #public-potential-root { display: flex; flex-direction: column; gap: 18px; }
                #public-potential-root .pp-hidden { display: none !important; }
                #public-potential-root .pp-sr-only {
                    position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px;
                    overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; border: 0;
                }
                #public-potential-root .pp-header { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: flex-start; gap: 12px; }
                #public-potential-root .pp-title { margin: 0; font-size: 18px; font-weight: 700; color: #0f172a; line-height: 1.3; }
                #public-potential-root .pp-subtitle { margin: 4px 0 0; font-size: 13px; color: #475569; }
                #public-potential-root .pp-tag-proyeksi {
                    display: inline-flex; align-items: center; padding: 4px 10px; border-radius: 6px;
                    border: 1px dashed #f59e0b; background: #fffbeb; color: #b45309;
                    font-size: 11px; font-weight: 700; letter-spacing: 0.04em;
                }
                #public-potential-root .pp-cards { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; }
                @media (max-width: 1024px) { #public-potential-root .pp-cards { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
                @media (max-width: 520px) { #public-potential-root .pp-cards { grid-template-columns: 1fr; } }
                #public-potential-root .pp-card {
                    background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px 16px;
                    text-align: left; cursor: pointer; transition: border-color .15s, box-shadow .15s;
                }
                #public-potential-root .pp-card:hover { box-shadow: 0 2px 8px rgba(15, 23, 42, 0.06); }
                #public-potential-root .pp-card-high:hover, #public-potential-root .pp-card-high.is-active { border-color: #fda4af; }
                #public-potential-root .pp-card-high.is-active { box-shadow: 0 0 0 2px #fecdd3; }
                #public-potential-root .pp-card-medium:hover, #public-potential-root .pp-card-medium.is-active { border-color: #fcd34d; }
                #public-potential-root .pp-card-medium.is-active { box-shadow: 0 0 0 2px #fde68a; }
                #public-potential-root .pp-card-low:hover, #public-potential-root .pp-card-low.is-active { border-color: #7dd3fc; }
                #public-potential-root .pp-card-low.is-active { box-shadow: 0 0 0 2px #bae6fd; }
                #public-potential-root .pp-card-total:hover, #public-potential-root .pp-card-total.is-active { border-color: #93c5fd; }
                #public-potential-root .pp-card-total.is-active { box-shadow: 0 0 0 2px #bfdbfe; }
                #public-potential-root .pp-card-top { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
                #public-potential-root .pp-card-count { font-size: 12px; color: #64748b; white-space: nowrap; }
                #public-potential-root .pp-card-val { margin: 12px 0 0; font-size: 17px; font-weight: 700; color: #0f172a; font-variant-numeric: tabular-nums; white-space: nowrap; }
                #public-potential-root .pp-note { margin: -8px 0 0; font-size: 12px; color: #64748b; }

                #public-potential-root .pp-pill {
                    display: inline-flex; align-items: center; padding: 3px 10px; border-radius: 9999px;
                    font-size: 11px; font-weight: 600; white-space: nowrap; line-height: 1.4;
                }
                #public-potential-root .pp-prio-high { background: #fff1f2; color: #be123c; border: 1px solid #fecdd3; }
                #public-potential-root .pp-prio-medium { background: #fffbeb; color: #b45309; border: 1px solid #fde68a; }
                #public-potential-root .pp-prio-low { background: #f0f9ff; color: #0369a1; border: 1px solid #bae6fd; }
                #public-potential-root .pp-prio-total { background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; }
                #public-potential-root .pp-prio-default { background: #f1f5f9; color: #475569; border: 1px solid #e2e8f0; }
                #public-potential-root .pp-period-year { background: #eef2ff; color: #4338ca; }
                #public-potential-root .pp-period-month { background: #ecfeff; color: #0e7490; }
                #public-potential-root .pp-period-default { background: #f1f5f9; color: #475569; }
                #public-potential-root .pp-issue-badge {
                    display: inline-flex; padding: 2px 8px; border-radius: 9999px;
                    background: #fffbeb; color: #b45309; border: 1px solid #fde68a;
                    font-size: 10px; font-weight: 700; margin-bottom: 4px;
                }

                #public-potential-root .pp-toolbar { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px; }
                #public-potential-root .pp-search-wrap { position: relative; flex: 1 1 280px; min-width: 220px; display: block; }
                #public-potential-root .pp-search-icon {
                    position: absolute; left: 12px; top: 50%; transform: translateY(-50%);
                    width: 16px; height: 16px; color: #94a3b8; pointer-events: none;
                }
                #public-potential-root .pp-search-input {
                    width: 100%; height: 40px; padding: 0 12px 0 38px; border-radius: 10px;
                    border: 1px solid #cbd5e1; background: #fff; font-size: 13px; color: #1e293b; outline: none;
                    box-sizing: border-box;
                }
                #public-potential-root .pp-search-input:focus { border-color: #3b82f6; box-shadow: 0 0 0 3px #dbeafe; }
                #public-potential-root .pp-controls { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
                #public-potential-root .pp-control {
                    height: 40px; padding: 0 12px; border-radius: 10px; border: 1px solid #cbd5e1;
                    background: #fff; font-size: 13px; font-weight: 500; color: #334155;
                    cursor: pointer; display: inline-flex; align-items: center; gap: 7px; white-space: nowrap;
                    transition: background-color .15s, border-color .15s;
                }
                #public-potential-root .pp-control:hover { background: #f8fafc; }
                #public-potential-root .pp-control.is-active { background: #fffbeb; border-color: #fcd34d; color: #92400e; }
                #public-potential-root .pp-count-pill {
                    display: inline-flex; align-items: center; justify-content: center;
                    min-width: 22px; padding: 1px 7px; border-radius: 9999px;
                    background: #fef3c7; color: #92400e; font-size: 11px; font-weight: 700;
                }
                #public-potential-root .pp-error {
                    padding: 10px 14px; border-radius: 10px; border: 1px solid #fecdd3;
                    background: #fff1f2; color: #be123c; font-size: 13px;
                }

                #public-potential-root .pp-table-wrap { overflow-x: auto; border: 1px solid #e2e8f0; border-radius: 12px; background: #fff; }
                #public-potential-root .pp-table { width: 100%; min-width: 1180px; border-collapse: collapse; text-align: left; font-size: 13px; }
                #public-potential-root .pp-table thead tr { background: #f8fafc; border-bottom: 1px solid #e2e8f0; }
                #public-potential-root .pp-table th {
                    padding: 11px 12px; font-size: 11px; font-weight: 700; text-transform: uppercase;
                    letter-spacing: 0.04em; color: #64748b; white-space: nowrap;
                }
                #public-potential-root .pp-table th.pp-right, #public-potential-root .pp-table td.pp-right { text-align: right; }
                #public-potential-root .pp-sort-btn {
                    background: transparent; border: 0; padding: 0; font: inherit; color: inherit;
                    display: inline-flex; align-items: center; gap: 4px; cursor: pointer;
                }
                #public-potential-root .pp-sort-btn:hover { color: #1d4ed8; }
                #public-potential-root .pp-table tbody tr { border-bottom: 1px solid #f1f5f9; transition: background-color .12s; cursor: pointer; }
                #public-potential-root .pp-table tbody tr:last-child { border-bottom: 0; }
                #public-potential-root .pp-table tbody tr:hover { background: #f0f7ff; }
                #public-potential-root .pp-table td { padding: 12px; vertical-align: middle; color: #334155; }
                #public-potential-root .pp-project-cell { min-width: 210px; max-width: 260px; }
                #public-potential-root .pp-project-name { margin: 0; font-weight: 600; color: #0f172a; line-height: 1.35; }
                #public-potential-root .pp-project-sub { margin: 3px 0 0; font-size: 11px; color: #64748b; }
                #public-potential-root .pp-pic-wrap { display: inline-flex; align-items: center; gap: 8px; white-space: nowrap; }
                #public-potential-root .pp-avatar {
                    width: 28px; height: 28px; border-radius: 9999px; flex-shrink: 0;
                    display: inline-flex; align-items: center; justify-content: center;
                    background: #eff6ff; color: #1d4ed8; border: 1px solid #dbeafe;
                    font-size: 10px; font-weight: 700;
                }
                #public-potential-root .pp-num { font-variant-numeric: tabular-nums; white-space: nowrap; }
                #public-potential-root .pp-num-strong { font-variant-numeric: tabular-nums; white-space: nowrap; font-weight: 700; color: #0f172a; }
                #public-potential-root .pp-progress-wrap { display: flex; align-items: center; gap: 8px; min-width: 155px; white-space: nowrap; }
                #public-potential-root .pp-progress-track { width: 68px; height: 6px; border-radius: 9999px; background: #e2e8f0; overflow: hidden; flex-shrink: 0; }
                #public-potential-root .pp-progress-fill { height: 100%; border-radius: 9999px; background: #10b981; }
                #public-potential-root .pp-progress-label { font-size: 12px; color: #475569; }
                #public-potential-root .pp-issue-cell { min-width: 190px; max-width: 250px; }
                #public-potential-root .pp-next-cell { min-width: 150px; max-width: 210px; font-size: 12px; }
                #public-potential-root .pp-clamp-2 {
                    margin: 0; font-size: 12px; line-height: 1.45; color: #475569;
                    display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;
                }
                #public-potential-root .pp-muted { color: #94a3b8; }
                #public-potential-root .pp-empty { padding: 36px 16px !important; text-align: center; color: #64748b; }
                #public-potential-root .pp-chevron { font-size: 18px; color: #94a3b8; line-height: 1; }

                #public-potential-root .pp-footer { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; }
                #public-potential-root .pp-footer-info { display: flex; flex-wrap: wrap; align-items: center; gap: 12px; font-size: 13px; color: #64748b; }
                #public-potential-root .pp-footer-info strong { color: #0f172a; font-weight: 600; }
                #public-potential-root .pp-reset { background: none; border: 0; padding: 0; font-size: 13px; font-weight: 600; color: #1d4ed8; cursor: pointer; }
                #public-potential-root .pp-reset:hover { text-decoration: underline; }
                #public-potential-root .pp-loading { font-size: 12px; color: #2563eb; }
                #public-potential-root .pp-pages { display: flex; align-items: center; gap: 4px; }
                #public-potential-root .pp-page-btn {
                    min-width: 34px; height: 34px; padding: 0 10px; border-radius: 8px;
                    border: 1px solid #e2e8f0; background: #fff; color: #334155;
                    font-size: 13px; font-weight: 500; cursor: pointer;
                    display: inline-flex; align-items: center; justify-content: center;
                }
                #public-potential-root .pp-page-btn:hover:not(:disabled) { background: #f8fafc; }
                #public-potential-root .pp-page-btn.is-active { background: #1d4ed8; border-color: #1d4ed8; color: #fff; font-weight: 600; }
                #public-potential-root .pp-page-btn.is-ellipsis { border-color: transparent; background: transparent; cursor: default; color: #94a3b8; }
                #public-potential-root .pp-page-btn:disabled { opacity: 0.45; cursor: not-allowed; }

                #public-potential-root .pp-drawer { position: fixed; inset: 0; z-index: 60; }
                #public-potential-root .pp-drawer-backdrop { position: absolute; inset: 0; background: rgba(15, 23, 42, 0.45); backdrop-filter: blur(2px); }
                #public-potential-root .pp-drawer-panel {
                    position: absolute; top: 0; right: 0; width: 100%; max-width: 500px; height: 100%;
                    background: #fff; box-shadow: -10px 0 30px rgba(15, 23, 42, 0.16);
                    display: flex; flex-direction: column;
                }
                #public-potential-root .pp-drawer-head {
                    display: flex; align-items: flex-start; justify-content: space-between; gap: 12px;
                    padding: 18px 20px; border-bottom: 1px solid #e2e8f0;
                }
                #public-potential-root .pp-drawer-title { margin: 8px 0 0; font-size: 18px; font-weight: 700; color: #0f172a; line-height: 1.3; word-break: break-word; }
                #public-potential-root .pp-drawer-sub { margin: 4px 0 0; font-size: 12px; color: #64748b; }
                #public-potential-root .pp-drawer-close {
                    background: transparent; border: 0; width: 32px; height: 32px; border-radius: 8px;
                    font-size: 16px; color: #64748b; cursor: pointer; flex-shrink: 0;
                }
                #public-potential-root .pp-drawer-close:hover { background: #f1f5f9; color: #0f172a; }
                #public-potential-root .pp-drawer-body { flex: 1; overflow-y: auto; padding: 20px; display: flex; flex-direction: column; gap: 16px; font-size: 13px; }
                #public-potential-root .pp-drawer-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
                #public-potential-root .pp-drawer-box { padding: 14px; border-radius: 12px; border: 1px solid #e2e8f0; background: #f8fafc; }
                #public-potential-root .pp-drawer-box-blue { padding: 14px; border-radius: 12px; border: 1px solid #bfdbfe; background: #eff6ff; }
                #public-potential-root .pp-box-label { margin: 0; font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: #64748b; }
                #public-potential-root .pp-box-label-blue { color: #1d4ed8; }
                #public-potential-root .pp-box-value { margin: 6px 0 0; font-size: 15px; font-weight: 700; color: #0f172a; font-variant-numeric: tabular-nums; }
                #public-potential-root .pp-box-sub { margin: 3px 0 0; font-size: 12px; color: #64748b; }
                #public-potential-root .pp-drawer-section-head { display: flex; align-items: center; justify-content: space-between; margin-bottom: 8px; }
                #public-potential-root .pp-drawer-h5 { margin: 0 0 8px; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: #475569; }
                #public-potential-root .pp-drawer-section-head .pp-drawer-h5 { margin-bottom: 0; }
                #public-potential-root .pp-checklist { margin: 0; padding: 14px; list-style: none; border-radius: 12px; border: 1px solid #e2e8f0; background: #f8fafc; display: flex; flex-direction: column; gap: 10px; }
                #public-potential-root .pp-check-item { display: flex; align-items: flex-start; gap: 10px; font-size: 12.5px; color: #334155; line-height: 1.45; }
                #public-potential-root .pp-check-dot {
                    width: 18px; height: 18px; border-radius: 9999px; flex-shrink: 0; margin-top: 1px;
                    display: inline-flex; align-items: center; justify-content: center; font-size: 10px; font-weight: 700;
                }
                #public-potential-root .pp-check-done { background: #d1fae5; color: #047857; }
                #public-potential-root .pp-check-todo { background: #fff; border: 1px solid #cbd5e1; }
                #public-potential-root .pp-note-amber { padding: 12px 14px; border-radius: 12px; border: 1px solid #fde68a; background: #fffbeb; color: #78350f; font-size: 12.5px; line-height: 1.5; white-space: pre-line; }
                #public-potential-root .pp-note-blue { padding: 12px 14px; border-radius: 12px; border: 1px solid #bfdbfe; background: #eff6ff; color: #1e3a8a; font-size: 12.5px; line-height: 1.5; white-space: pre-line; }
                #public-potential-root .pp-meta-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; padding: 12px 14px; border-radius: 12px; border: 1px solid #e2e8f0; background: #fff; }
            </style>

            @if(!empty($coBreakdown))
                <section class="grid gap-4 xl:grid-cols-2">
                    {{-- Kartu Kiri: Konsentrasi Segmen CO 2027 --}}
                    <article class="panel">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <h3 class="text-base font-semibold text-slate-900">Konsentrasi Segmen CO {{ $filters['tahun'] + 1 }}</h3>
                                <span class="rounded border border-dashed border-amber-400 bg-amber-50 px-2 py-0.5 text-[10px] font-bold tracking-wide text-amber-700">PROYEKSI</span>
                            </div>
                        </div>

                        <div class="mt-3 rounded-lg bg-blue-50 px-3 py-2 text-xs font-semibold text-blue-800">
                            Top 3 Segmen: {{ number_format($coBreakdown['top3_share'], 2, ',', '.') }}%
                            ({{ \App\Support\Currency::formatShort($coBreakdown['top3_amount']) }})
                        </div>

                        <div class="mt-4 h-64">
                            <canvas id="coSegmentBarChart" role="img" aria-label="Konsentrasi Segmen CO {{ $filters['tahun'] + 1 }}"></canvas>
                        </div>
                    </article>

                    {{-- Kartu Kanan: Bauran Layanan CO 2027 --}}
                    <article class="panel">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <h3 class="text-base font-semibold text-slate-900">Bauran Layanan CO {{ $filters['tahun'] + 1 }}</h3>
                                <span class="rounded border border-dashed border-amber-400 bg-amber-50 px-2 py-0.5 text-[10px] font-bold tracking-wide text-amber-700">PROYEKSI</span>
                            </div>
                        </div>

                        <div class="mt-4 grid items-center gap-4 sm:grid-cols-2">
                            <div class="relative mx-auto h-56 w-56">
                                <canvas id="coServiceDonutChart" role="img" aria-label="Bauran Layanan CO {{ $filters['tahun'] + 1 }}"></canvas>
                                <div class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center text-center">
                                    <span class="text-sm font-bold text-slate-900">{{ \App\Support\Currency::formatShort($coBreakdown['total_co']) }}</span>
                                    <span class="text-[11px] text-slate-500">Total CO {{ $filters['tahun'] + 1 }}</span>
                                </div>
                            </div>
                            <ul class="space-y-2.5 text-sm">
                                @php $donutColors = ['#1D6FD8', '#00AEEF', '#F59E0B', '#94A3B8']; @endphp
                                @foreach($coBreakdown['services_donut'] as $idx => $svc)
                                    <li class="flex items-center justify-between gap-2">
                                        <span class="flex items-center gap-2 text-slate-700">
                                            <span class="h-2.5 w-2.5 rounded-full" style="background: {{ $donutColors[$idx % count($donutColors)] }}"></span>
                                            <span class="truncate">{{ $svc['label'] }}</span>
                                        </span>
                                        <span class="whitespace-nowrap font-semibold text-slate-900">{{ number_format($svc['share'], 1, ',', '.') }}%</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </article>
                </section>

                <script>
                    window.coBreakdownData = {{ \Illuminate\Support\Js::from($coBreakdown) }};
                </script>
            @endif

            <style>
                .pub-tabs-bar { display: flex; flex-wrap: wrap; gap: 6px; border-bottom: 1px solid #e2e8f0; padding-bottom: 0; margin-bottom: 16px; }
                .pub-tab-btn {
                    background: transparent; border: 0; border-bottom: 2px solid transparent;
                    padding: 10px 14px; font-size: 13px; font-weight: 600; color: #64748b;
                    cursor: pointer; white-space: nowrap; transition: color .15s, border-color .15s;
                }
                .pub-tab-btn:hover { color: #0f172a; }
                .pub-tab-btn.is-active { color: #1d4ed8; border-bottom-color: #1d4ed8; }
                .pub-tab-panel.is-hidden { display: none !important; }
                .pub-detail-table { width: 100%; border-collapse: collapse; font-size: 13px; text-align: left; }
                .pub-detail-table thead tr { background: #f8fafc; border-bottom: 1px solid #e2e8f0; }
                .pub-detail-table th { padding: 10px 12px; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; color: #64748b; white-space: nowrap; }
                .pub-detail-table td { padding: 10px 12px; border-bottom: 1px solid #f1f5f9; color: #334155; }
                .pub-detail-table th.num, .pub-detail-table td.num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
                .pub-inline-bar { height: 5px; border-radius: 9999px; background: #e2e8f0; margin-top: 5px; overflow: hidden; max-width: 140px; margin-left: auto; }
                .pub-inline-bar > span { display: block; height: 100%; border-radius: 9999px; background: #1d4ed8; }
            </style>

            <section class="panel" style="padding-bottom: 16px;">
                <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:8px; margin-bottom:10px;">
                    <h3 style="margin:0; font-size:16px; font-weight:700; color:#0f172a;">Eksplorasi Data Detail Segmen Publik</h3>
                </div>

                <nav class="pub-tabs-bar" role="tablist" aria-label="Eksplorasi data segmen publik">
                    <button type="button" role="tab" data-pub-tab="potensi" class="pub-tab-btn is-active" aria-selected="true">
                        Potensi NR {{ $filters['tahun'] + 1 }} ({{ $potentialData['summary']['total']['project_count'] ?? 0 }})
                    </button>
                    <button type="button" role="tab" data-pub-tab="top15" class="pub-tab-btn" aria-selected="false">
                        Top 15 Premium CO
                    </button>
                    <button type="button" role="tab" data-pub-tab="segmen" class="pub-tab-btn" aria-selected="false">
                        {{ count($coBreakdown['segments_all'] ?? []) }} Segmen CO
                    </button>
                    <button type="button" role="tab" data-pub-tab="layanan" class="pub-tab-btn" aria-selected="false">
                        {{ count($coBreakdown['services_all'] ?? []) }} Layanan CO
                    </button>
                    <button type="button" role="tab" data-pub-tab="baaso" class="pub-tab-btn" aria-selected="false">
                        BAA / SO Open ({{ $details['baa_open']->count() + $details['so_open']->count() }})
                    </button>
                </nav>

                {{-- TAB 1: Daftar Potensi Proyek Publik (ASLI, TIDAK DIUBAH) --}}
                <div data-pub-tab-panel="potensi" class="pub-tab-panel">

            <section id="public-potential-root" class="panel">
                <header class="pp-header">
                    <div>
                        <h3 class="pp-title">Daftar Potensi Proyek Publik</h3>
                        <p class="pp-subtitle">
                            Snapshot peluang dari impor terbaru{{ $potentialData['snapshot_date'] ? ' ('.$potentialData['snapshot_date'].')' : '' }} · Estimasi revenue 2027
                        </p>
                    </div>
                    <span class="pp-tag-proyeksi">PROYEKSI</span>
                </header>

                <div class="pp-cards">
                    @foreach($priorityCards as $card)
                        <button
                            type="button"
                            data-pp-card="{{ $card['key'] }}"
                            data-pp-priority="{{ $card['value'] }}"
                            class="pp-card pp-card-{{ $card['key'] }} {{ $card['key'] === 'total' ? 'is-active' : '' }}"
                        >
                            <div class="pp-card-top">
                                <span class="pp-pill pp-prio-{{ $card['key'] }}">{{ $card['label'] }}</span>
                                <span class="pp-card-count"><span data-pp-card-count="{{ $card['key'] }}">{{ $card['count'] }}</span> proyek</span>
                            </div>
                            <p
                                data-pp-card-amount="{{ $card['key'] }}"
                                title="{{ \App\Support\Currency::format($card['amount']) }}"
                                class="pp-card-val"
                            >{{ \App\Support\Currency::formatShort($card['amount']) }}</p>
                        </button>
                    @endforeach
                </div>

                <p class="pp-note">
                    Ringkasan seluruh batch aktif. <span id="pp-other-count">{{ $potentialSummary['other_count'] }}</span> proyek dengan priority lain/tanpa priority tetap masuk dalam Total.
                </p>

                <div class="pp-toolbar">
                    <label class="pp-search-wrap">
                        <span class="pp-sr-only">Cari potensi proyek</span>
                        <svg class="pp-search-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                            <circle cx="11" cy="11" r="7" stroke-width="2"></circle>
                            <path d="m16 16 4 4" stroke-width="2" stroke-linecap="round"></path>
                        </svg>
                        <input
                            id="pp-search"
                            type="search"
                            class="pp-search-input"
                            placeholder="Cari proyek, PIC, lokasi, atau issue..."
                        >
                    </label>
                    <div class="pp-controls">
                        <label>
                            <span class="pp-sr-only">Filter PIC</span>
                            <select id="pp-pic" class="pp-control">
                                <option value="all">Semua PIC</option>
                                @foreach($potentialData['options']['pics'] as $pic)
                                    <option value="{{ $pic }}">{{ $pic }}</option>
                                @endforeach
                            </select>
                        </label>
                        <button id="pp-issue-toggle" type="button" aria-pressed="false" class="pp-control">
                            Hanya Ada Issue
                            <span id="pp-issue-count" class="pp-count-pill">{{ $potentialSummary['issue_count'] }}</span>
                        </button>
                        <button id="pp-currency-toggle" type="button" class="pp-control">Rp Ringkas</button>
                        <label>
                            <span class="pp-sr-only">Jumlah baris per halaman</span>
                            <select id="pp-per-page" class="pp-control">
                                <option value="5">5 / hal</option>
                                <option value="10">10 / hal</option>
                                <option value="25">25 / hal</option>
                                <option value="all">Semua</option>
                            </select>
                        </label>
                    </div>
                </div>

                <div id="pp-error" role="alert" class="pp-error pp-hidden"></div>

                <div class="pp-table-wrap">
                    <table class="pp-table">
                        <thead>
                            <tr>
                                @foreach([
                                    'project' => 'Project',
                                    'pic' => 'PIC',
                                    'priority' => 'Priority',
                                    'nominal_revenue' => 'Nominal Revenue',
                                    'satuan_periode' => 'Satuan Periode',
                                    'estimasi_revenue_2027' => 'Estimasi Revenue 2027',
                                ] as $column => $label)
                                    <th scope="col" class="{{ in_array($column, ['nominal_revenue', 'estimasi_revenue_2027'], true) ? 'pp-right' : '' }}">
                                        <button type="button" data-pp-sort="{{ $column }}" class="pp-sort-btn">
                                            {{ $label }}
                                            <span data-pp-sort-icon="{{ $column }}">{{ $column === 'project' ? '▲' : '↕' }}</span>
                                        </button>
                                    </th>
                                @endforeach
                                <th scope="col">Progress Status</th>
                                <th scope="col">Issue</th>
                                <th scope="col">Next to Do</th>
                                <th scope="col"><span class="pp-sr-only">Detail</span></th>
                            </tr>
                        </thead>
                        <tbody id="pp-tbody">
                            @forelse($potentialData['data'] as $potential)
                                @php
                                    $segRaw = trim((string) (!empty($potential['segmen_lokasi']) ? $potential['segmen_lokasi'] : ($potential['segmen'] ?? '')));
                                    $segLabel = $segRaw === '' ? '—' : (str_starts_with(mb_strtolower($segRaw), 'segmen:') ? $segRaw : 'Segmen: '.$segRaw);
                                    $picInitials = collect(explode(' ', trim((string) ($potential['pic'] ?? ''))))
                                        ->filter()
                                        ->take(2)
                                        ->map(fn (string $word): string => mb_strtoupper(mb_substr($word, 0, 1)))
                                        ->implode('') ?: '—';
                                    $prioClass = match($potential['priority'] ?? null) {
                                        'High' => 'pp-prio-high',
                                        'Medium' => 'pp-prio-medium',
                                        'Low' => 'pp-prio-low',
                                        default => 'pp-prio-default',
                                    };
                                    $periodRaw = trim((string) ($potential['satuan_periode'] ?? ''));
                                    $hasPeriod = $periodRaw !== '' && $periodRaw !== '-' && $periodRaw !== '—';
                                    $periodLower = mb_strtolower($periodRaw);
                                    $periodClass = str_contains($periodLower, 'tahun')
                                        ? 'pp-period-year'
                                        : (str_contains($periodLower, 'bulan') ? 'pp-period-month' : 'pp-period-default');
                                @endphp
                                <tr data-pp-row-id="{{ $potential['id'] }}">
                                    <td class="pp-project-cell">
                                        <p class="pp-project-name">{{ $potential['project'] ?: '—' }}</p>
                                        <p class="pp-project-sub">{{ $segLabel }}</p>
                                    </td>
                                    <td>
                                        <div class="pp-pic-wrap">
                                            <span class="pp-avatar">{{ $picInitials }}</span>
                                            <span>{{ $potential['pic'] ?: '—' }}</span>
                                        </div>
                                    </td>
                                    <td><span class="pp-pill {{ $prioClass }}">{{ $potential['priority'] ?: '—' }}</span></td>
                                    <td class="pp-right pp-num" title="{{ \App\Support\Currency::format($potential['nominal_revenue']) }}">{{ \App\Support\Currency::formatShort($potential['nominal_revenue']) }}</td>
                                    <td>
                                        @if($hasPeriod)
                                            <span class="pp-pill {{ $periodClass }}">{{ $periodRaw }}</span>
                                        @else
                                            <span class="pp-muted">—</span>
                                        @endif
                                    </td>
                                    <td class="pp-right pp-num-strong" title="{{ \App\Support\Currency::format($potential['estimasi_revenue_2027']) }}">{{ \App\Support\Currency::formatShort($potential['estimasi_revenue_2027']) }}</td>
                                    <td>
                                        @if(($potential['total_count'] ?? 0) > 0)
                                            <div class="pp-progress-wrap">
                                                <div class="pp-progress-track">
                                                    <div class="pp-progress-fill" style="width: {{ min(100, round(($potential['done_count'] / $potential['total_count']) * 100)) }}%"></div>
                                                </div>
                                                <span class="pp-progress-label">{{ $potential['done_count'] }}/{{ $potential['total_count'] }} item [DONE]</span>
                                            </div>
                                        @else
                                            <span class="pp-muted">—</span>
                                        @endif
                                    </td>
                                    <td class="pp-issue-cell">
                                        @if(!empty($potential['has_issue']))
                                            <span class="pp-issue-badge">Ada Issue</span>
                                            <p class="pp-clamp-2">{{ $potential['issue'] }}</p>
                                        @else
                                            <span class="pp-muted">—</span>
                                        @endif
                                    </td>
                                    <td class="pp-next-cell">
                                        @if(!empty($potential['has_next_to_do']))
                                            <p class="pp-clamp-2">{{ $potential['next_to_do'] }}</p>
                                        @else
                                            <span class="pp-muted">—</span>
                                        @endif
                                    </td>
                                    <td class="pp-right"><span class="pp-chevron" aria-hidden="true">›</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="10" class="pp-empty">Belum ada data impor potensi publik.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <footer class="pp-footer">
                    <div class="pp-footer-info">
                        <span>
                            Menampilkan <strong id="pp-from">{{ $potentialData['pagination']['from'] }}</strong>–<strong id="pp-to">{{ $potentialData['pagination']['to'] }}</strong>
                            dari <strong id="pp-total">{{ $potentialData['pagination']['total'] }}</strong> data
                        </span>
                        <button id="pp-reset" type="button" class="pp-reset pp-hidden">Reset Filter</button>
                        <span id="pp-loading" class="pp-loading pp-hidden" role="status">Memperbarui daftar…</span>
                    </div>
                    <nav id="pp-pagination" aria-label="Paginasi potensi publik" class="pp-pages"></nav>
                </footer>

                <div id="pp-drawer" class="pp-drawer pp-hidden" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="pp-drawer-title">
                    <div id="pp-drawer-backdrop" class="pp-drawer-backdrop"></div>
                    <aside class="pp-drawer-panel">
                        <div class="pp-drawer-head">
                            <div style="min-width: 0;">
                                <span id="pp-drawer-priority" class="pp-pill pp-prio-default"></span>
                                <h4 id="pp-drawer-title" class="pp-drawer-title"></h4>
                                <p id="pp-drawer-subtitle" class="pp-drawer-sub"></p>
                            </div>
                            <button id="pp-drawer-close" type="button" aria-label="Tutup detail" class="pp-drawer-close">✕</button>
                        </div>
                        <div class="pp-drawer-body">
                            <div class="pp-drawer-grid">
                                <div class="pp-drawer-box">
                                    <p class="pp-box-label">Nominal Revenue</p>
                                    <p id="pp-drawer-nominal" class="pp-box-value"></p>
                                    <p id="pp-drawer-period" class="pp-box-sub"></p>
                                </div>
                                <div class="pp-drawer-box-blue">
                                    <p class="pp-box-label pp-box-label-blue">Estimasi Revenue 2027</p>
                                    <p id="pp-drawer-estimasi" class="pp-box-value" style="color: #1e3a8a;"></p>
                                </div>
                            </div>

                            <div id="pp-drawer-meta" class="pp-meta-grid pp-hidden"></div>

                            <div>
                                <div class="pp-drawer-section-head">
                                    <h5 class="pp-drawer-h5">Progress Status</h5>
                                    <span id="pp-drawer-progress-badge" style="font-size: 12px; font-weight: 600; color: #047857;"></span>
                                </div>
                                <ul id="pp-drawer-progress" class="pp-checklist"></ul>
                            </div>

                            <div>
                                <h5 class="pp-drawer-h5" style="color: #b45309;">Issue</h5>
                                <div id="pp-drawer-issue" class="pp-note-amber"></div>
                            </div>

                            <div>
                                <h5 class="pp-drawer-h5" style="color: #1d4ed8;">Next to Do</h5>
                                <div id="pp-drawer-next" class="pp-note-blue"></div>
                            </div>
                        </div>
                    </aside>
                </div>
            </section>

            <script>
                (() => {
                    const initPublicPotential = () => {
                        const root = document.getElementById('public-potential-root');
                        if (!root || root.dataset.ppInitialized === '1') return;
                        root.dataset.ppInitialized = '1';

                        const initial = {{ \Illuminate\Support\Js::from($potentialData) }};
                        const apiUrl = {{ \Illuminate\Support\Js::from($potentialDataUrl) }};

                        const state = {
                            data: initial.data || [],
                            summary: initial.summary || {},
                            pagination: initial.pagination || { from: 0, to: 0, total: 0, current_page: 1, last_page: 1, pages: [] },
                            filters: { search: '', priority: 'all', pic: 'all', has_issue: 'all', per_page: '5', sort_by: 'project', sort_dir: 'asc', page: 1 },
                            compactCurrency: true,
                            loading: false,
                            controller: null,
                        };

                        const el = (id) => document.getElementById(id);
                        const els = {
                            search: el('pp-search'), pic: el('pp-pic'), issueToggle: el('pp-issue-toggle'),
                            issueCount: el('pp-issue-count'), currencyToggle: el('pp-currency-toggle'),
                            perPage: el('pp-per-page'), otherCount: el('pp-other-count'), error: el('pp-error'),
                            tbody: el('pp-tbody'), from: el('pp-from'), to: el('pp-to'), total: el('pp-total'),
                            reset: el('pp-reset'), loading: el('pp-loading'), pagination: el('pp-pagination'),
                            drawer: el('pp-drawer'), drawerBackdrop: el('pp-drawer-backdrop'), drawerClose: el('pp-drawer-close'),
                            drawerPriority: el('pp-drawer-priority'), drawerTitle: el('pp-drawer-title'),
                            drawerSubtitle: el('pp-drawer-subtitle'), drawerNominal: el('pp-drawer-nominal'),
                            drawerPeriod: el('pp-drawer-period'), drawerEstimasi: el('pp-drawer-estimasi'),
                            drawerMeta: el('pp-drawer-meta'), drawerProgressBadge: el('pp-drawer-progress-badge'),
                            drawerProgress: el('pp-drawer-progress'), drawerIssue: el('pp-drawer-issue'), drawerNext: el('pp-drawer-next'),
                        };

                        const formatFull = (value) => {
                            const num = Number(value ?? 0);
                            if (!Number.isFinite(num)) return 'Rp 0,00';
                            return `${num < 0 ? '-' : ''}Rp ${Math.abs(num).toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
                        };

                        const formatShort = (value) => {
                            const num = Number(value ?? 0);
                            if (!Number.isFinite(num)) return 'Rp 0,00';
                            const sign = num < 0 ? '-' : '';
                            const abs = Math.abs(num);
                            const fmt = (n) => n.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                            if (abs >= 1e12) return `${sign}Rp ${fmt(abs / 1e12)} T`;
                            if (abs >= 1e9) return `${sign}Rp ${fmt(abs / 1e9)} M`;
                            if (abs >= 1e6) return `${sign}Rp ${fmt(abs / 1e6)} Jt`;
                            if (abs >= 1e3) return `${sign}Rp ${fmt(abs / 1e3)} Rb`;
                            return formatFull(num);
                        };

                        const formatAmount = (v) => state.compactCurrency ? formatShort(v) : formatFull(v);
                        const formatSegment = (p) => {
                            const raw = String(p.segmen_lokasi || p.segmen || '').trim();
                            return !raw ? '—' : (/^segmen:/i.test(raw) ? raw : `Segmen: ${raw}`);
                        };
                        const initials = (name) => {
                            const words = String(name || '').trim().split(/\s+/).filter(Boolean);
                            return words.length ? words.slice(0, 2).map((w) => w.charAt(0).toUpperCase()).join('') : '—';
                        };
                        const prioClass = (p) => p === 'High' ? 'pp-prio-high' : (p === 'Medium' ? 'pp-prio-medium' : (p === 'Low' ? 'pp-prio-low' : 'pp-prio-default'));
                        const periodClass = (v) => {
                            const l = String(v || '').toLowerCase();
                            return l.includes('tahun') ? 'pp-period-year' : (l.includes('bulan') ? 'pp-period-month' : 'pp-period-default');
                        };
                        const make = (tag, cls, text) => {
                            const node = document.createElement(tag);
                            if (cls) node.className = cls;
                            if (text !== undefined) node.textContent = text;
                            return node;
                        };
                        const getProgressItems = (p) => {
                            const pre = p.progress_items || p.progress_steps || p.steps || p.checklist;
                            if (Array.isArray(pre) && pre.length) {
                                return pre.map((it) => ({
                                    label: String(it.label ?? it.text ?? it.title ?? '').trim(),
                                    done: Boolean(it.done ?? it.is_done ?? false),
                                })).filter((it) => it.label !== '');
                            }
                            const raw = String(p.progress_status || '').trim();
                            if (!raw || raw === '-' || raw === '—') return [];
                            return raw.split(/\r?\n|(?:\s+-\s+)|(?:^-\s+)/)
                                .map((s) => s.replace(/^-\s*/, '').trim())
                                .filter((s) => s !== '' && s !== '-' && s !== '—')
                                .map((s) => ({ done: /\[done\]/i.test(s), label: s.replace(/\s*\[done\]\s*/ig, '').trim() || s }));
                        };
                        const hasActiveFilters = () =>
                            state.filters.search.trim() !== '' || state.filters.priority !== 'all' ||
                            state.filters.pic !== 'all' || state.filters.has_issue === '1' || state.filters.per_page !== '5';

                        const renderSummary = () => {
                            ['high', 'medium', 'low', 'total'].forEach((key) => {
                                const info = state.summary[key];
                                if (!info) return;
                                const countEl = root.querySelector(`[data-pp-card-count="${key}"]`);
                                const amountEl = root.querySelector(`[data-pp-card-amount="${key}"]`);
                                if (countEl) countEl.textContent = String(info.project_count ?? 0);
                                if (amountEl) {
                                    amountEl.textContent = formatShort(info.estimasi_revenue_2027);
                                    amountEl.title = formatFull(info.estimasi_revenue_2027);
                                }
                            });
                            if (els.otherCount && state.summary.other_count !== undefined) els.otherCount.textContent = String(state.summary.other_count);
                            if (els.issueCount && state.summary.issue_count !== undefined) els.issueCount.textContent = String(state.summary.issue_count);
                            root.querySelectorAll('[data-pp-card]').forEach((btn) => {
                                btn.classList.toggle('is-active', btn.dataset.ppPriority === state.filters.priority);
                            });
                        };

                        const renderSortIcons = () => {
                            root.querySelectorAll('[data-pp-sort-icon]').forEach((span) => {
                                const col = span.dataset.ppSortIcon;
                                span.textContent = col === state.filters.sort_by ? (state.filters.sort_dir === 'asc' ? '▲' : '▼') : '↕';
                            });
                        };

                        const renderTable = () => {
                            els.tbody.replaceChildren();
                            if (!state.data.length) {
                                const tr = make('tr');
                                const totalProjects = Number(state.summary?.total?.project_count ?? 0);
                                const td = make('td', 'pp-empty', totalProjects === 0 ? 'Belum ada data impor potensi publik.' : 'Tidak ada proyek yang sesuai dengan filter.');
                                td.colSpan = 10;
                                tr.appendChild(td);
                                els.tbody.appendChild(tr);
                                return;
                            }

                            state.data.forEach((p) => {
                                const tr = make('tr');
                                tr.addEventListener('click', () => openDetail(p));

                                const tdProj = make('td', 'pp-project-cell');
                                tdProj.appendChild(make('p', 'pp-project-name', p.project || '—'));
                                tdProj.appendChild(make('p', 'pp-project-sub', formatSegment(p)));
                                tr.appendChild(tdProj);

                                const tdPic = make('td');
                                const picWrap = make('div', 'pp-pic-wrap');
                                picWrap.appendChild(make('span', 'pp-avatar', initials(p.pic)));
                                picWrap.appendChild(make('span', '', p.pic || '—'));
                                tdPic.appendChild(picWrap);
                                tr.appendChild(tdPic);

                                const tdPrio = make('td');
                                tdPrio.appendChild(make('span', `pp-pill ${prioClass(p.priority)}`, p.priority || '—'));
                                tr.appendChild(tdPrio);

                                const tdNom = make('td', 'pp-right pp-num', formatAmount(p.nominal_revenue));
                                tdNom.title = formatFull(p.nominal_revenue);
                                tr.appendChild(tdNom);

                                const tdPer = make('td');
                                const periodRaw = String(p.satuan_periode || '').trim();
                                if (periodRaw && periodRaw !== '-' && periodRaw !== '—') {
                                    tdPer.appendChild(make('span', `pp-pill ${periodClass(periodRaw)}`, periodRaw));
                                } else {
                                    tdPer.appendChild(make('span', 'pp-muted', '—'));
                                }
                                tr.appendChild(tdPer);

                                const tdEst = make('td', 'pp-right pp-num-strong', formatAmount(p.estimasi_revenue_2027));
                                tdEst.title = formatFull(p.estimasi_revenue_2027);
                                tr.appendChild(tdEst);

                                const tdProg = make('td');
                                const totalCount = Number(p.total_count ?? 0);
                                const doneCount = Number(p.done_count ?? 0);
                                if (totalCount > 0) {
                                    const wrap = make('div', 'pp-progress-wrap');
                                    const track = make('div', 'pp-progress-track');
                                    const fill = make('div', 'pp-progress-fill');
                                    fill.style.width = `${Math.min(100, Math.round((doneCount / totalCount) * 100))}%`;
                                    track.appendChild(fill);
                                    wrap.appendChild(track);
                                    wrap.appendChild(make('span', 'pp-progress-label', `${doneCount}/${totalCount} item [DONE]`));
                                    tdProg.appendChild(wrap);
                                } else {
                                    tdProg.appendChild(make('span', 'pp-muted', '—'));
                                }
                                tr.appendChild(tdProg);

                                const tdIssue = make('td', 'pp-issue-cell');
                                if (p.has_issue) {
                                    tdIssue.appendChild(make('span', 'pp-issue-badge', 'Ada Issue'));
                                    tdIssue.appendChild(make('p', 'pp-clamp-2', p.issue || ''));
                                } else {
                                    tdIssue.appendChild(make('span', 'pp-muted', '—'));
                                }
                                tr.appendChild(tdIssue);

                                const tdNext = make('td', 'pp-next-cell');
                                if (p.has_next_to_do) {
                                    tdNext.appendChild(make('p', 'pp-clamp-2', p.next_to_do || '—'));
                                } else {
                                    tdNext.appendChild(make('span', 'pp-muted', '—'));
                                }
                                tr.appendChild(tdNext);

                                const tdAct = make('td', 'pp-right');
                                tdAct.appendChild(make('span', 'pp-chevron', '›'));
                                tr.appendChild(tdAct);

                                els.tbody.appendChild(tr);
                            });
                        };

                        const renderPagination = () => {
                            const pg = state.pagination || {};
                            const total = Number(pg.total ?? 0);
                            const current = Number(pg.current_page ?? 1);
                            const last = Number(pg.last_page ?? 1);
                            const pages = total === 0 ? [] : (Array.isArray(pg.pages) && pg.pages.length ? pg.pages : Array.from({ length: last }, (_, idx) => idx + 1));

                            els.from.textContent = String(pg.from ?? 0);
                            els.to.textContent = String(pg.to ?? 0);
                            els.total.textContent = String(total);
                            els.reset.classList.toggle('pp-hidden', !hasActiveFilters());

                            els.pagination.replaceChildren();
                            const prevBtn = make('button', 'pp-page-btn', '‹');
                            prevBtn.type = 'button';
                            prevBtn.disabled = total === 0 || current <= 1 || state.loading;
                            prevBtn.setAttribute('aria-label', 'Halaman sebelumnya');
                            prevBtn.addEventListener('click', () => goToPage(current - 1));
                            els.pagination.appendChild(prevBtn);

                            pages.forEach((item) => {
                                const isEllipsis = item === '...' || item === '…';
                                const btn = make('button', `pp-page-btn ${isEllipsis ? 'is-ellipsis' : (Number(item) === current ? 'is-active' : '')}`, String(item));
                                btn.type = 'button';
                                btn.disabled = isEllipsis || state.loading;
                                if (!isEllipsis) btn.addEventListener('click', () => goToPage(Number(item)));
                                els.pagination.appendChild(btn);
                            });

                            const nextBtn = make('button', 'pp-page-btn', '›');
                            nextBtn.type = 'button';
                            nextBtn.disabled = total === 0 || current >= last || state.loading;
                            nextBtn.setAttribute('aria-label', 'Halaman berikutnya');
                            nextBtn.addEventListener('click', () => goToPage(current + 1));
                            els.pagination.appendChild(nextBtn);
                        };

                        const openDetail = (p) => {
                            els.drawerPriority.className = `pp-pill ${prioClass(p.priority)}`;
                            els.drawerPriority.textContent = p.priority || 'Tanpa Priority';
                            els.drawerTitle.textContent = p.project || '—';
                            els.drawerSubtitle.textContent = `PIC: ${p.pic || '—'} · ${formatSegment(p)}`;
                            els.drawerNominal.textContent = formatFull(p.nominal_revenue);
                            els.drawerPeriod.textContent = p.satuan_periode && p.satuan_periode !== '-' ? p.satuan_periode : '—';
                            els.drawerEstimasi.textContent = formatFull(p.estimasi_revenue_2027);

                            const metaPairs = [['Target', p.target], ['Report Date', p.report_date], ['Next Report', p.next_report]]
                                .filter(([, val]) => val !== undefined && val !== null && String(val).trim() !== '');
                            els.drawerMeta.replaceChildren();
                            els.drawerMeta.classList.toggle('pp-hidden', metaPairs.length === 0);
                            metaPairs.forEach(([k, v]) => {
                                const box = make('div');
                                box.appendChild(make('p', 'pp-box-label', k));
                                box.appendChild(make('p', 'pp-box-sub', String(v)));
                                els.drawerMeta.appendChild(box);
                            });

                            const items = getProgressItems(p);
                            const totalCount = Number(p.total_count ?? items.length);
                            const doneCount = Number(p.done_count ?? items.filter((i) => i.done).length);
                            els.drawerProgressBadge.textContent = totalCount > 0 ? `${doneCount}/${totalCount} item [DONE]` : '';
                            els.drawerProgress.replaceChildren();
                            if (items.length) {
                                items.forEach((it) => {
                                    const li = make('li', 'pp-check-item');
                                    li.appendChild(make('span', `pp-check-dot ${it.done ? 'pp-check-done' : 'pp-check-todo'}`, it.done ? '✓' : ''));
                                    li.appendChild(make('span', '', it.label));
                                    els.drawerProgress.appendChild(li);
                                });
                            } else {
                                els.drawerProgress.appendChild(make('li', 'pp-muted', 'Belum ada catatan progress status.'));
                            }

                            els.drawerIssue.textContent = p.has_issue ? String(p.issue || '—') : 'Tidak ada issue tercatat.';
                            els.drawerNext.textContent = p.has_next_to_do ? String(p.next_to_do || '—') : 'Belum ada next to do tercatat.';

                            els.drawer.classList.remove('pp-hidden');
                            els.drawer.setAttribute('aria-hidden', 'false');
                        };

                        const closeDetail = () => {
                            els.drawer.classList.add('pp-hidden');
                            els.drawer.setAttribute('aria-hidden', 'true');
                        };

                        const fetchData = async () => {
                            if (state.controller) state.controller.abort();
                            state.controller = new AbortController();
                            state.loading = true;
                            els.loading.classList.remove('pp-hidden');
                            els.error.classList.add('pp-hidden');
                            renderPagination();

                            const params = new URLSearchParams({
                                search: state.filters.search.trim(),
                                priority: state.filters.priority,
                                pic: state.filters.pic,
                                has_issue: state.filters.has_issue,
                                per_page: state.filters.per_page,
                                sort_by: state.filters.sort_by,
                                sort_dir: state.filters.sort_dir,
                                page: String(state.filters.page),
                            });

                            try {
                                const res = await fetch(`${apiUrl}?${params.toString()}`, {
                                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                                    credentials: 'same-origin',
                                    signal: state.controller.signal,
                                });
                                if (!res.ok) throw new Error(`HTTP ${res.status}`);
                                const payload = await res.json();
                                state.data = Array.isArray(payload.data) ? payload.data : [];
                                if (payload.summary) state.summary = payload.summary;
                                if (payload.pagination) state.pagination = payload.pagination;
                                renderSummary();
                                renderTable();
                                renderSortIcons();
                            } catch (err) {
                                if (err && err.name === 'AbortError') return;
                                els.error.textContent = 'Gagal memuat data potensi publik. Silakan coba lagi.';
                                els.error.classList.remove('pp-hidden');
                            } finally {
                                state.loading = false;
                                els.loading.classList.add('pp-hidden');
                                renderPagination();
                            }
                        };

                        const goToPage = (page) => {
                            state.filters.page = Math.max(1, page);
                            fetchData();
                        };

                        let searchTimer = null;
                        els.search.addEventListener('input', (e) => {
                            state.filters.search = e.target.value;
                            clearTimeout(searchTimer);
                            searchTimer = setTimeout(() => { state.filters.page = 1; fetchData(); }, 250);
                        });
                        els.pic.addEventListener('change', (e) => {
                            state.filters.pic = e.target.value;
                            state.filters.page = 1;
                            fetchData();
                        });
                        els.issueToggle.addEventListener('click', () => {
                            const nextActive = state.filters.has_issue !== '1';
                            state.filters.has_issue = nextActive ? '1' : 'all';
                            els.issueToggle.setAttribute('aria-pressed', String(nextActive));
                            els.issueToggle.classList.toggle('is-active', nextActive);
                            state.filters.page = 1;
                            fetchData();
                        });
                        els.currencyToggle.addEventListener('click', () => {
                            state.compactCurrency = !state.compactCurrency;
                            els.currencyToggle.textContent = state.compactCurrency ? 'Rp Ringkas' : 'Rp Penuh';
                            renderTable();
                        });
                        els.perPage.addEventListener('change', (e) => {
                            state.filters.per_page = e.target.value;
                            state.filters.page = 1;
                            fetchData();
                        });
                        root.querySelectorAll('[data-pp-card]').forEach((btn) => {
                            btn.addEventListener('click', () => {
                                const target = btn.dataset.ppPriority || 'all';
                                state.filters.priority = (target !== 'all' && state.filters.priority === target) ? 'all' : target;
                                state.filters.page = 1;
                                renderSummary();
                                fetchData();
                            });
                        });
                        root.querySelectorAll('[data-pp-sort]').forEach((btn) => {
                            btn.addEventListener('click', () => {
                                const col = btn.dataset.ppSort;
                                if (state.filters.sort_by === col) {
                                    state.filters.sort_dir = state.filters.sort_dir === 'asc' ? 'desc' : 'asc';
                                } else {
                                    state.filters.sort_by = col;
                                    state.filters.sort_dir = 'asc';
                                }
                                state.filters.page = 1;
                                renderSortIcons();
                                fetchData();
                            });
                        });
                        els.reset.addEventListener('click', () => {
                            state.filters = { search: '', priority: 'all', pic: 'all', has_issue: 'all', per_page: '5', sort_by: 'project', sort_dir: 'asc', page: 1 };
                            els.search.value = '';
                            els.pic.value = 'all';
                            els.perPage.value = '5';
                            els.issueToggle.setAttribute('aria-pressed', 'false');
                            els.issueToggle.classList.remove('is-active');
                            renderSummary();
                            renderSortIcons();
                            fetchData();
                        });
                        els.drawerClose.addEventListener('click', closeDetail);
                        els.drawerBackdrop.addEventListener('click', closeDetail);
                        document.addEventListener('keydown', (e) => {
                            if (e.key === 'Escape' && !els.drawer.classList.contains('pp-hidden')) closeDetail();
                        });

                        renderSummary();
                        renderTable();
                        renderSortIcons();
                        renderPagination();
                    };

                    if (document.readyState === 'loading') {
                        document.addEventListener('DOMContentLoaded', initPublicPotential);
                    } else {
                        initPublicPotential();
                    }
                })();
            </script>

                            </div> {{-- Tutup TAB 1 --}}

                {{-- TAB 2: Top 15 Premium CO --}}
                <div data-pub-tab-panel="top15" class="pub-tab-panel is-hidden">
                    <div style="overflow-x:auto; border:1px solid #e2e8f0; border-radius:12px;">
                        <table class="pub-detail-table">
                            <thead>
                                <tr>
                                    <th style="width:48px;">No</th>
                                    <th>Nama Pelanggan Premium</th>
                                    <th class="num">Recurring / Bulan</th>
                                    <th class="num">Estimasi Setahun {{ $filters['tahun'] + 1 }}</th>
                                    <th class="num">Porsi CO (%)</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse(($coBreakdown['top15_customers'] ?? []) as $i => $cust)
                                    <tr>
                                        <td>{{ $i + 1 }}</td>
                                        <td style="font-weight:600; color:#0f172a;">{{ $cust['label'] }}</td>
                                        <td class="num">{{ \App\Support\Currency::format($cust['monthly']) }}</td>
                                        <td class="num" style="font-weight:700; color:#0f172a;">
                                            {{ \App\Support\Currency::format($cust['amount']) }}
                                            <div class="pub-inline-bar"><span style="width: {{ min(100, $cust['share'] * 4) }}%"></span></div>
                                        </td>
                                        <td class="num">{{ number_format($cust['share'], 2, ',', '.') }}%</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" style="text-align:center; padding:24px; color:#64748b;">Belum ada data pelanggan CO.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- TAB 3: 18 Segmen CO --}}
                <div data-pub-tab-panel="segmen" class="pub-tab-panel is-hidden">
                    <div style="overflow-x:auto; border:1px solid #e2e8f0; border-radius:12px;">
                        <table class="pub-detail-table">
                            <thead>
                                <tr>
                                    <th style="width:48px;">No</th>
                                    <th>Segmen Pelanggan</th>
                                    <th class="num">Recurring / Bulan</th>
                                    <th class="num">Estimasi Setahun {{ $filters['tahun'] + 1 }}</th>
                                    <th class="num">Porsi (%)</th>
                                    <th class="num">Akumulasi (%)</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse(($coBreakdown['segments_all'] ?? []) as $i => $seg)
                                    <tr>
                                        <td>{{ $i + 1 }}</td>
                                        <td style="font-weight:600; color:#0f172a;">{{ $seg['label'] }}</td>
                                        <td class="num">{{ \App\Support\Currency::format($seg['monthly']) }}</td>
                                        <td class="num" style="font-weight:700; color:#0f172a;">{{ \App\Support\Currency::format($seg['amount']) }}</td>
                                        <td class="num">{{ number_format($seg['share'], 2, ',', '.') }}%</td>
                                        <td class="num" style="color:#475569;">{{ number_format($seg['cumulative'], 2, ',', '.') }}%</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" style="text-align:center; padding:24px; color:#64748b;">Belum ada data segmen CO.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- TAB 4: 20 Layanan CO --}}
                <div data-pub-tab-panel="layanan" class="pub-tab-panel is-hidden">
                    <div style="overflow-x:auto; border:1px solid #e2e8f0; border-radius:12px;">
                        <table class="pub-detail-table">
                            <thead>
                                <tr>
                                    <th style="width:48px;">No</th>
                                    <th>Nama Layanan / Produk</th>
                                    <th class="num">Recurring / Bulan</th>
                                    <th class="num">Estimasi Setahun {{ $filters['tahun'] + 1 }}</th>
                                    <th class="num">Kontribusi (%)</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse(($coBreakdown['services_all'] ?? []) as $i => $svc)
                                    <tr>
                                        <td>{{ $i + 1 }}</td>
                                        <td style="font-weight:600; color:#0f172a;">{{ $svc['label'] }}</td>
                                        <td class="num">{{ \App\Support\Currency::format($svc['monthly']) }}</td>
                                        <td class="num" style="font-weight:700; color:#0f172a;">
                                            {{ \App\Support\Currency::format($svc['amount']) }}
                                            <div class="pub-inline-bar"><span style="width: {{ min(100, $svc['share'] * 2) }}%; background:#0284c7;"></span></div>
                                        </td>
                                        <td class="num">{{ number_format($svc['share'], 2, ',', '.') }}%</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" style="text-align:center; padding:24px; color:#64748b;">Belum ada data layanan CO.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- TAB 5: BAA Open & SO Open --}}
                <div data-pub-tab-panel="baaso" class="pub-tab-panel is-hidden">
                    @php $valCol = $details['pipeline_value_column'] ?? 'selisih'; @endphp
                    <div style="display:grid; gap:16px; grid-template-columns:repeat(auto-fit, minmax(340px, 1fr));">
                        <div style="border:1px solid #e2e8f0; border-radius:12px; overflow:hidden;">
                            <div style="padding:12px 14px; background:#f8fafc; border-bottom:1px solid #e2e8f0; font-weight:700; font-size:13px; color:#0f172a;">
                                Rincian BAA Open ({{ $details['baa_open']->count() }})
                            </div>
                            <div style="overflow-x:auto;">
                                <table class="pub-detail-table">
                                    <thead><tr><th>No</th><th>Pelanggan</th><th>Layanan</th><th class="num">Nilai</th></tr></thead>
                                    <tbody>
                                        @forelse($details['baa_open'] as $i => $row)
                                            <tr>
                                                <td>{{ $i + 1 }}</td>
                                                <td style="font-weight:600; color:#0f172a;">{{ $row->nama_pelanggan }}</td>
                                                <td>{{ $row->layanan ?: '—' }}</td>
                                                <td class="num">{{ \App\Support\Currency::format($row->{$valCol}) }}</td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="4" style="text-align:center; padding:20px; color:#64748b;">Tidak ada BAA Open.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div style="border:1px solid #e2e8f0; border-radius:12px; overflow:hidden;">
                            <div style="padding:12px 14px; background:#f8fafc; border-bottom:1px solid #e2e8f0; font-weight:700; font-size:13px; color:#0f172a;">
                                Rincian SO Open ({{ $details['so_open']->count() }})
                            </div>
                            <div style="overflow-x:auto;">
                                <table class="pub-detail-table">
                                    <thead><tr><th>No</th><th>Pelanggan</th><th>Layanan</th><th class="num">Nilai</th></tr></thead>
                                    <tbody>
                                        @forelse($details['so_open'] as $i => $row)
                                            <tr>
                                                <td>{{ $i + 1 }}</td>
                                                <td style="font-weight:600; color:#0f172a;">{{ $row->nama_pelanggan }}</td>
                                                <td>{{ $row->layanan ?: '—' }}</td>
                                                <td class="num">{{ \App\Support\Currency::format($row->{$valCol}) }}</td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="4" style="text-align:center; padding:20px; color:#64748b;">Tidak ada SO Open.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <script>
                document.querySelectorAll('[data-pub-tab]').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        const target = btn.dataset.pubTab;
                        document.querySelectorAll('[data-pub-tab]').forEach((b) => {
                            const active = b.dataset.pubTab === target;
                            b.classList.toggle('is-active', active);
                            b.setAttribute('aria-selected', String(active));
                        });
                        document.querySelectorAll('[data-pub-tab-panel]').forEach((panel) => {
                            panel.classList.toggle('is-hidden', panel.dataset.pubTabPanel !== target);
                        });
                    });
                });
            </script>
        @endif
    </div>
@endsection
