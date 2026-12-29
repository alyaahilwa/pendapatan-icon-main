@extends('layouts.app')

@section('title', 'Dashboard Utama')
@section('breadcrumb', 'Dashboard Utama')
@section('page-heading', 'Dashboard Utama')

@section('content')
    @php
        $year = $summary['year'];
        $projectionYear = $year + 1;
        $cards = $summary['summary_cards'];
        $total = $summary['total'];
    @endphp

    <div
        id="revenue-dashboard"
        class="flex flex-col gap-5"
        data-api-url="{{ $summaryUrl }}"
        aria-busy="false"
    >
        <x-filter-periode :period-label="'Tahun '.$year.' (Jan–Des)'" :export-query="['tahun' => $year]" :latest-import="$latestImport ?? null">
            <div class="flex flex-wrap items-end gap-3">
                <div>
                    <label class="field-label" for="revenue-year-picker">Tahun Laporan</label>
                    <select id="revenue-year-picker" aria-label="Pilih tahun laporan" class="select w-32">
                        @foreach($years as $availableYear)
                            <option value="{{ $availableYear }}" @selected((int) $year === (int) $availableYear)>{{ $availableYear }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="hidden h-10 items-center rounded-xl bg-ice px-3 text-xs text-muted sm:flex">
                    Overview gabungan Segmen Publik + Segmen PLN · Jan–Des <span class="ml-1 font-semibold text-ink" data-summary-year>{{ $year }}</span>
                </div>
            </div>
        </x-filter-periode>

        <section class="flex flex-col gap-1">
            <h2 class="text-xl font-extrabold text-ink">Executive Summary</h2>
            <p class="text-sm text-muted">
                Realisasi &amp; prognosa pendapatan gabungan Segmen Publik dan Segmen PLN — target tahunan mengikuti Input Target Tahunan (Admin).
            </p>
        </section>

        <div id="revenue-loading" class="hidden space-y-5" aria-hidden="true">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
                @foreach(range(1, 6) as $skeleton)
                    <div class="card h-36 animate-pulse p-5">
                        <div class="h-3 w-2/5 rounded bg-ice"></div>
                        <div class="mt-5 h-7 w-3/5 rounded bg-ice"></div>
                    </div>
                @endforeach
            </div>
        </div>

        <p id="revenue-error" role="alert" class="hidden rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700"></p>

        <div id="revenue-content" class="flex flex-col gap-5">
            {{-- 6 Kartu KPI Utama (Data Gabungan PLN + Publik dari Backend) --}}
            <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3 min-[1680px]:grid-cols-6" aria-label="Ringkasan KPI">
                <x-kpi-card
                    kpi-key="target_gabungan"
                    :label="'TARGET GABUNGAN '.$year.' (RP)'"
                    :value="\App\Support\Currency::formatShort($cards['target_gabungan'])"
                    :title="\App\Support\Currency::format($cards['target_gabungan'])"
                    icon="target"
                    tone="slate"
                    :sub="'Publik '.($cards['target_publik'] === null ? 'Rp —' : \App\Support\Currency::formatShort($cards['target_publik'])).' + PLN '.\App\Support\Currency::formatShort($cards['target_pln'])"
                    :sub-title="'Publik '.($cards['target_publik'] === null ? 'Rp —' : \App\Support\Currency::format($cards['target_publik'])).' + PLN '.\App\Support\Currency::format($cards['target_pln'])"
                />
                <x-kpi-card
                    kpi-key="as_is"
                    :label="'AS IS JAN–DES '.$year.' (RP)'"
                    :value="\App\Support\Currency::formatShort($cards['as_is'])"
                    :title="\App\Support\Currency::format($cards['as_is'])"
                    icon="wallet"
                    tone="emerald"
                    badge="real"
                    :sub="'<b class=\'text-ink\'>'.number_format((float) $total['persen_as_is'], 2, ',', '.').'%</b> dari target · realisasi '.\App\Support\Currency::formatShort($total['realisasi_2026'])"
                />
                <x-kpi-card
                    kpi-key="prognosis"
                    :label="'PROGNOSA PENDAPATAN '.$year.' (RP)'"
                    :value="\App\Support\Currency::formatShort($cards['prognosis'])"
                    :title="\App\Support\Currency::format($cards['prognosis'])"
                    icon="trending-up"
                    tone="amber"
                    badge="proj"
                    :sub="'Pencapaian <b class=\'text-ink\'>'.number_format((float) $total['persen_pencapaian'], 2, ',', '.').'%</b> dari target'"
                />
                <x-kpi-card
                    kpi-key="estimasi_co_2027"
                    :label="'ESTIMASI CO '.$projectionYear.' / SETAHUN (RP)'"
                    :value="$cards['estimasi_co_2027'] === null ? 'Rp —' : \App\Support\Currency::formatShort($cards['estimasi_co_2027'])"
                    :title="$cards['estimasi_co_2027'] === null ? 'Belum ada sumber data' : \App\Support\Currency::format($cards['estimasi_co_2027'])"
                    icon="refresh-cw"
                    tone="sky"
                    badge="proj"
                    sub="Run-rate recurring PLN + Publik × 12 × retensi CO"
                />
                <x-kpi-card
                    kpi-key="potensi_nr_publik_2027"
                    :label="'POTENSI NR PUBLIK '.$projectionYear.' (RP)'"
                    :value="$cards['potensi_nr_publik_2027'] === null ? 'Rp —' : \App\Support\Currency::formatShort($cards['potensi_nr_publik_2027'])"
                    :title="$cards['potensi_nr_publik_2027'] === null ? 'Belum ada sumber data' : \App\Support\Currency::format($cards['potensi_nr_publik_2027'])"
                    icon="sparkles"
                    tone="violet"
                    badge="proj"
                    :sub="'Estimasi revenue '.$projectionYear.' × probabilitas NR'"
                />
                <x-kpi-card
                    kpi-key="total_proyeksi_publik_2027"
                    :label="'TOTAL PROYEKSI '.$projectionYear.' (RP)'"
                    :value="$cards['total_proyeksi_publik_2027'] === null ? 'Rp —' : \App\Support\Currency::formatShort($cards['total_proyeksi_publik_2027'])"
                    :title="$cards['total_proyeksi_publik_2027'] === null ? 'Belum ada sumber data' : \App\Support\Currency::format($cards['total_proyeksi_publik_2027'])"
                    icon="chart-column"
                    tone="brand"
                    badge="proj"
                    sub="Estimasi CO gabungan + potensi NR Publik"
                />
            </section>

            {{-- Grafik Pendapatan Bulanan Gabungan --}}
            <section class="card" aria-label="Grafik pendapatan bulanan">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Grafik Pendapatan Bulanan <span data-summary-year>{{ $year }}</span></h2>
                        <p class="card-sub">Overview gabungan Segmen Publik + Segmen PLN · Januari – Desember</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-3">
                        <div class="hidden flex-wrap items-center gap-x-4 gap-y-2 text-xs font-medium text-muted md:flex">
                            <span class="inline-flex items-center gap-2"><span class="size-3 rounded-[4px] bg-brand"></span>Pendapatan Terealisasi</span>
                            <span class="inline-flex items-center gap-2"><span class="size-3 rounded-[4px] border border-[#4DBFD0] bg-[repeating-linear-gradient(135deg,#4DBFD0_0_1.5px,#E6F6F8_1.5px_4px)]"></span>Recurring Belum Terealisasi</span>
                            <span class="inline-flex items-center gap-2"><span class="h-0 w-5 border-t-2 border-dashed border-amber-600"></span>Nilai Proyeksi</span>
                        </div>
                        <div class="seg" role="group" aria-label="Satuan grafik">
                            <button type="button" class="seg-btn is-active" data-revenue-mode="nominal">Nominal (Rp)</button>
                            <button type="button" class="seg-btn" data-revenue-mode="percentage">%</button>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3 px-5 pt-4 lg:grid-cols-4">
                    <div class="min-w-0 rounded-xl bg-ice/70 px-4 py-3">
                        <p class="text-[11px] font-medium text-muted">Terealisasi</p>
                        <p class="num mt-0.5 truncate text-base font-bold text-ink" data-monthly-total="actual_total" title="{{ \App\Support\Currency::format($monthlySummary['actual_total']) }}">
                            {{ \App\Support\Currency::formatShort($monthlySummary['actual_total']) }}
                        </p>
                        <span class="tag-real mt-1.5">Terealisasi</span>
                    </div>
                    <div class="min-w-0 rounded-xl bg-ice/70 px-4 py-3">
                        <p class="text-[11px] font-medium text-muted">Recurring belum terealisasi</p>
                        <p class="num mt-0.5 truncate text-base font-bold text-ink" data-monthly-total="recurring_total" title="{{ \App\Support\Currency::format($monthlySummary['recurring_total']) }}">
                            {{ \App\Support\Currency::formatShort($monthlySummary['recurring_total']) }}
                        </p>
                        <span class="mt-1.5 inline-block text-[10px] font-semibold uppercase tracking-wider text-brand-700">Setelah cutoff LK</span>
                    </div>
                    <div class="min-w-0 rounded-xl bg-ice/70 px-4 py-3">
                        <p class="text-[11px] font-medium text-muted">Total proyeksi <span data-summary-year>{{ $year }}</span></p>
                        <p class="num mt-0.5 truncate text-base font-bold text-ink" data-monthly-total="projection_total" title="{{ \App\Support\Currency::format($monthlySummary['projection_total']) }}">
                            {{ \App\Support\Currency::formatShort($monthlySummary['projection_total']) }}
                        </p>
                        <span class="tag-proj mt-1.5">Proyeksi</span>
                    </div>
                    <div class="min-w-0 rounded-xl bg-ice/70 px-4 py-3">
                        <p class="text-[11px] font-medium text-muted">Capaian vs target</p>
                        <p class="num mt-0.5 truncate text-base font-bold text-ink" data-monthly-achievement>
                            {{ number_format((float) $monthlySummary['achievement'], 2, ',', '.') }}%
                        </p>
                        <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-soft">
                            <div class="h-full rounded-full bg-brand" data-monthly-progress style="width: {{ min(100, max(0, (float) $monthlySummary['achievement'])) }}%"></div>
                        </div>
                    </div>
                </div>

                <div class="relative h-[320px] px-3 pb-4 pt-3 sm:px-5">
                    <canvas id="revenueMonthlyChart" aria-label="Grafik realisasi, recurring dan proyeksi bulanan" role="img"></canvas>
                </div>

                <p class="flex items-center gap-1.5 border-t border-line px-5 py-3 text-[11px] text-muted" data-cutoff-detail>
                    <x-icon name="info" class="size-3.5 shrink-0" />
                    @if($cutoff['month_name'])
                        Realisasi LK terakhir tersedia sampai {{ $cutoff['month_name'] }} {{ $year }}. Bagian arsir adalah proyeksi recurring bulan setelah cutoff.
                    @else
                        Belum ada data realisasi LK untuk tahun {{ $year }}.
                    @endif
                </p>
            </section>

            {{-- 2 Kartu Rincian Segmen (Publik & PLN) + Mini Chart Bulanan --}}
            <x-dashboard.segment-breakdown :segments="$summary['segments']" :year="$year" />

            {{-- Tabel Rekapitulasi Gabungan --}}
            <x-dashboard.recap-combined :segments="$summary['segments']" :total="$summary['total']" :year="$year" />

            {{-- Sales Performance (8 col) + Top 5 Sales (4 col) --}}
            <x-dashboard.sales-performance
                :sales-performance="$salesPerformance"
                :sales-options="$salesOptions"
                :sales-data-url="$salesDataUrl"
                :year="$year"
                :selected-sales="$filters['sales'] ?? null"
            />
        </div>
    </div>

    <script>
        window.revenueSummary = {{ \Illuminate\Support\Js::from($summary) }};
        window.executiveMonthlyData = {{ \Illuminate\Support\Js::from($monthlySummary) }};
        window.executiveSalesData = {{ \Illuminate\Support\Js::from($salesPerformance) }};
    </script>
@endsection
