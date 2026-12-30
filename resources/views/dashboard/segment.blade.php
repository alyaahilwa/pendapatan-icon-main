@extends('layouts.app')

@section('title', 'Segmen '.$segment)
@section('breadcrumb', 'Segmen '.$segment)
@section('page-heading', 'Dashboard Segmen '.$segment)

@section('content')
    @php
        $projection = $details['projection'];
        $projectionYear = $projection['year'];
        $year = $filters['tahun'];
        $isPln = $segment === 'PLN';
        $segmentLabel = $isPln ? 'PLN' : 'Publik';
        $gap = (float) $metric['target'] - (float) $metric['prognosa'];
        $projectionShort = static fn (mixed $value): string => $value === null
            ? 'Rp —'
            : \App\Support\Currency::formatShort($value);
        $projectionFull = static fn (mixed $value): string => $value === null
            ? 'Belum ada sumber data'
            : \App\Support\Currency::format($value);
    @endphp

    <x-filter-periode :period-label="'Segmen '.$segmentLabel.' · '.$periodLabel.' '.$year" :export-query="array_merge(request()->query(), ['segmen' => $segment])" :latest-import="$latestImport ?? null">
        <form method="GET" action="{{ route('segment.'.strtolower($segment)) }}" class="flex flex-wrap items-end gap-3">
            <div>
                <label class="field-label" for="seg-tahun">Tahun</label>
                <select id="seg-tahun" name="tahun" class="select w-28">
                    @foreach(array_unique(array_merge($years, [$year])) as $availableYear)
                        <option value="{{ $availableYear }}" @selected($year === (int) $availableYear)>{{ $availableYear }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="field-label" for="seg-frekuensi">Rekap</label>
                <select id="seg-frekuensi" name="frekuensi" class="select w-36">
                    <option value="mingguan" @selected($filters['frekuensi'] === 'mingguan')>Mingguan</option>
                    <option value="bulanan" @selected($filters['frekuensi'] === 'bulanan')>Bulanan</option>
                    <option value="tahunan" @selected($filters['frekuensi'] === 'tahunan')>Tahunan</option>
                </select>
            </div>
            <div>
                <label class="field-label" for="seg-bulan">Bulan</label>
                <select id="seg-bulan" name="bulan" class="select w-40">
                    <option value="">Semua bulan</option>
                    @foreach($months as $number => $month)
                        <option value="{{ $number }}" @selected($filters['bulan'] === $number)>{{ $month }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="field-label" for="seg-minggu">Minggu ke</label>
                <select id="seg-minggu" name="minggu" class="select w-36">
                    <option value="">Semua minggu</option>
                    @foreach(range(1, 53) as $number)
                        <option value="{{ $number }}" @selected($filters['minggu'] === $number)>Minggu {{ $number }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn btn-primary">
                <x-icon name="filter" class="size-4" />
                Terapkan Filter
            </button>
        </form>
    </x-filter-periode>

    {{-- 6 Kartu KPI Ringkasan Segmen (Grid 3x2 bergaya Figma) --}}
    <section class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3" aria-label="KPI Segmen {{ $segmentLabel }}">
        <x-kpi-card
            :label="'TARGET '.$segment.' '.$year.' (RP)'"
            :value="\App\Support\Currency::formatShort($metric['target'])"
            :title="\App\Support\Currency::format($metric['target'])"
            icon="target"
            tone="slate"
            :sub="'Target RKAP Segmen '.$segmentLabel"
        />
        <x-kpi-card
            :label="'AS IS '.$segment.' JAN–DES '.$year.' (RP)'"
            :value="\App\Support\Currency::formatShort($metric['as_is'])"
            :title="\App\Support\Currency::format($metric['as_is'])"
            icon="wallet"
            tone="emerald"
            badge="asis"
            :sub="'<b class=\'text-ink\'>'.number_format((float) $metric['persen_as_is'], 2, ',', '.').'%</b> dari target · Realisasi '.\App\Support\Currency::format($metric['realisasi']).' + Recurring '.\App\Support\Currency::formatShort($metric['recurring'])"
        />
        <x-kpi-card
            :label="'PROGNOSA PENDAPATAN '.$segment.' '.$year.' (RP)'"
            :value="\App\Support\Currency::formatShort($metric['prognosa'])"
            :title="\App\Support\Currency::format($metric['prognosa'])"
            icon="trending-up"
            tone="amber"
            badge="proj"
            :sub="'Pencapaian <b class=\'text-ink\'>'.number_format((float) $metric['persen_pencapaian'], 2, ',', '.').'%</b> · '.($gap > 0 ? 'Gap '.\App\Support\Currency::formatShort($gap) : 'Surplus '.\App\Support\Currency::formatShort(abs($gap)))"
        />

        @if($isPln)
            <x-kpi-card
                label="PIPELINE BAA & SO OPEN PLN (RP)"
                :value="\App\Support\Currency::formatShort($metric['pipeline'])"
                :title="\App\Support\Currency::format($metric['pipeline'])"
                icon="file-check"
                tone="sky"
                badge="pipeline"
                :sub="'BAA Open '.\App\Support\Currency::formatShort($metric['baa_open']).' ('.$details['baa_open']->count().' proyek) · SO Open '.\App\Support\Currency::formatShort($metric['so_open']).' ('.$details['so_open']->count().' proyek)'"
            />
            <x-kpi-card
                :label="'ESTIMASI CO PLN '.$projectionYear.' (RP)'"
                :value="$projectionShort($projection['estimasi_co'])"
                :title="$projectionFull($projection['estimasi_co'])"
                icon="refresh-cw"
                tone="sky"
                badge="estimasi"
                :sub="'Run-rate recurring Des '.$year.' × 12 × retensi CO'"
            />
            <x-kpi-card
                :label="'REALISASI '.$periodLabel.' (RP)'"
                :value="\App\Support\Currency::format($metric['realisasi'])"
                :title="\App\Support\Currency::format($metric['realisasi'])"
                icon="zap"
                tone="brand"
                badge="real"
                :sub="'Recurring aktif: '.\App\Support\Currency::formatShort($metric['recurring'])"
            />
        @else
            <x-kpi-card
                :label="'ESTIMASI CO PUBLIK '.$projectionYear.' / SETAHUN (RP)'"
                :value="$projectionShort($projection['estimasi_co'])"
                :title="$projectionFull($projection['estimasi_co'])"
                icon="refresh-cw"
                tone="sky"
                badge="proj"
                :sub="'Run-rate recurring Des '.$year.' × 12 × retensi CO'"
            />
            <x-kpi-card
                :label="'POTENSI NR PUBLIK '.$projectionYear.' (RP)'"
                :value="$projectionShort($projection['potensi_nr'])"
                :title="$projectionFull($projection['potensi_nr'])"
                icon="sparkles"
                tone="violet"
                badge="proj"
                :sub="($potentialData['summary']['total']['project_count'] ?? 0).' proyek · dari sheet Potensi Publik'"
            />
            <x-kpi-card
                :label="'TOTAL PROYEKSI PUBLIK '.$projectionYear.' (RP)'"
                :value="$projectionShort($projection['total'])"
                :title="$projectionFull($projection['total'])"
                icon="chart-column"
                tone="brand"
                badge="proj"
                :sub="'CO '.$projectionShort($projection['estimasi_co']).' + NR '.$projectionShort($projection['potensi_nr'])"
            />
        @endif
    </section>

    {{-- Grafik Pendapatan Bulanan Segmen + Capaian Target & Proyeksi (Grid 2 Kolom) --}}
    @php
        $targetNominal = (float) ($metric['target'] ?? 0);
        $prognosaNominal = (float) ($metric['prognosa'] ?? 0);
        $gapTarget = max(0, $targetNominal - $prognosaNominal);
        $persenPencapaian = (float) ($metric['persen_pencapaian'] ?? 0);
        $barWidth = min(100, max(0, $persenPencapaian));
        $baaCount = isset($details['baa_open']) ? $details['baa_open']->count() : 0;
        $soCount = isset($details['so_open']) ? $details['so_open']->count() : 0;
        $baaNominal = (float) ($metric['baa_open'] ?? 0);
        $soNominal = (float) ($metric['so_open'] ?? 0);
    @endphp

    <section class="grid gap-5 xl:grid-cols-12">
        <article class="card flex flex-col xl:col-span-7" aria-label="Grafik bulanan segmen {{ $segment }}">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Grafik Pendapatan Bulanan {{ $segmentLabel }} {{ $year }}</h2>
                    <p class="card-sub">Realisasi tercatat dan proyeksi recurring bulan tersisa · Januari – Desember</p>
                </div>
                <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px] font-medium text-muted">
                    <span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-[3px] {{ $isPln ? 'bg-brand' : 'bg-brand-700' }}"></span>Terealisasi</span>
                    <span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-[3px] border border-[#4DBFD0] bg-[repeating-linear-gradient(135deg,#4DBFD0_0_1.5px,#E6F6F8_1.5px_4px)]"></span>Recurring</span>
                    <span class="inline-flex items-center gap-1.5"><span class="h-0 w-4 border-t-2 border-dashed border-amber-600"></span>Proyeksi</span>
                </div>
            </div>
            <div class="relative min-h-[300px] flex-1 px-3 pb-4 pt-3 sm:px-5">
                <canvas id="segmentMonthlyChart" role="img" aria-label="Grafik bulanan segmen {{ $segment }}"></canvas>
            </div>
            <p class="flex items-center gap-1.5 border-t border-line px-5 py-3 text-[11px] text-muted">
                <x-icon name="info" class="size-3.5 shrink-0" />
                @if($cutoff['month_name'])
                    Cutoff bulan posting terakhir segmen {{ $segment }}: {{ $cutoff['month_name'] }} {{ $year }}.
                @else
                    Belum ada realisasi LK untuk segmen {{ $segment }} pada tahun ini.
                @endif
            </p>
            <script>
                window.segmentMonthlyLabel = {{ \Illuminate\Support\Js::from($segment) }};
                window.segmentMonthlyData = {{ \Illuminate\Support\Js::from($monthlySummary) }};
            </script>
        </article>

        <div class="flex flex-col gap-5 xl:col-span-5">
            {{-- Kartu Capaian Target + 2 Mini Card BAA/SO Open (dari branch Kesya) --}}
            <article class="card p-5">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h3 class="card-title">Capaian Target {{ $year }}</h3>
                        <p class="card-sub">Progres pencapaian prognosa terhadap RKAP</p>
                    </div>
                    <span class="badge badge-brand num">{{ number_format($persenPencapaian, 2, ',', '.') }}% Tercapai</span>
                </div>

                <div class="mt-4 flex flex-wrap items-center justify-between gap-2 text-xs">
                    <div class="flex flex-wrap items-center gap-3">
                        <span class="inline-flex items-center gap-1.5 font-semibold text-ink">
                            <span class="size-2.5 rounded-sm bg-gradient-to-r from-brand-700 to-brand"></span>
                            Prognosa: <span class="num">{{ \App\Support\Currency::formatShort($prognosaNominal) }}</span>
                        </span>
                        <span class="inline-flex items-center gap-1.5 font-semibold text-muted">
                            <span class="size-2.5 rounded-sm border border-soft bg-ice"></span>
                            Gap: <span class="num">{{ \App\Support\Currency::formatShort($gapTarget) }}</span>
                        </span>
                    </div>
                    <span class="num font-bold text-ink">Target: {{ \App\Support\Currency::formatShort($targetNominal) }}</span>
                </div>

                <div class="relative mt-2.5 h-4 w-full overflow-hidden rounded-full border border-soft bg-ice">
                    <div
                        class="flex h-full items-center justify-end rounded-full bg-gradient-to-r from-brand-700 to-brand pr-2 transition-all duration-500"
                        style="width: {{ number_format($barWidth, 2, '.', '') }}%"
                    >
                        @if($barWidth >= 18)
                            <span class="num whitespace-nowrap text-[10px] font-bold text-white">{{ number_format($persenPencapaian, 1, ',', '.') }}%</span>
                        @endif
                    </div>
                </div>

                <div class="mt-1.5 flex items-center justify-between text-[11px] text-muted">
                    <span>0</span>
                    <span class="num font-semibold text-ink">Gap Target: {{ \App\Support\Currency::formatShort($gapTarget) }}</span>
                    <span class="num">{{ \App\Support\Currency::formatShort($targetNominal) }}</span>
                </div>

                <div class="mt-4 grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                    <button
                        type="button"
                        @if($isPln)
                            data-scroll-to="#pln-baaso-section"
                        @else
                            onclick="document.querySelector('[data-pub-tab=\'baaso\']')?.click(); document.querySelector('[data-pub-tab=\'baaso\']')?.scrollIntoView({ behavior: 'smooth', block: 'center' });"
                        @endif
                        class="flex w-full items-center justify-between rounded-xl border border-line bg-white px-3.5 py-2.5 text-left transition hover:border-brand/50 hover:bg-ice/50"
                    >
                        <div>
                            <p class="text-[11px] font-medium text-muted">BAA Open · {{ $baaCount }} proyek</p>
                            <p class="num mt-0.5 text-sm font-bold text-ink" title="{{ \App\Support\Currency::format($baaNominal) }}">{{ \App\Support\Currency::formatShort($baaNominal) }}</p>
                        </div>
                        <span class="badge badge-brand text-[10px]">OPEN ›</span>
                    </button>

                    <button
                        type="button"
                        @if($isPln)
                            data-scroll-to="#pln-baaso-section"
                        @else
                            onclick="document.querySelector('[data-pub-tab=\'baaso\']')?.click(); document.querySelector('[data-pub-tab=\'baaso\']')?.scrollIntoView({ behavior: 'smooth', block: 'center' });"
                        @endif
                        class="flex w-full items-center justify-between rounded-xl border border-line bg-white px-3.5 py-2.5 text-left transition hover:border-brand/50 hover:bg-ice/50"
                    >
                        <div>
                            <p class="text-[11px] font-medium text-muted">SO Open · {{ $soCount }} proyek</p>
                            <p class="num mt-0.5 text-sm font-bold text-ink" title="{{ \App\Support\Currency::format($soNominal) }}">{{ \App\Support\Currency::formatShort($soNominal) }}</p>
                        </div>
                        <span class="badge badge-warning text-[10px]">OPEN ›</span>
                    </button>
                </div>
            </article>

            {{-- Kartu Proyeksi Tahun Berikutnya --}}
            <article class="card p-5">
                <h3 class="card-title">Proyeksi {{ $projectionYear }}</h3>
                <p class="card-sub">Estimasi CO berdasarkan run-rate recurring Desember × 12 × retensi admin.</p>
                <div class="mt-3 grid gap-2.5 {{ $isPln ? 'grid-cols-1' : 'sm:grid-cols-3' }}">
                    <div class="rounded-xl border border-line bg-ice/50 p-3">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-muted">Estimasi CO {{ $projectionYear }}</p>
                        <p class="num mt-1 text-sm font-bold text-ink" title="{{ $projectionFull($projection['estimasi_co']) }}">{{ $projectionShort($projection['estimasi_co']) }}</p>
                    </div>
                    @if(! $isPln)
                        <div class="rounded-xl border border-amber-200 bg-amber-50/70 p-3">
                            <p class="text-[10px] font-bold uppercase tracking-wider text-amber-800">Potensi NR {{ $projectionYear }}</p>
                            <p class="num mt-1 text-sm font-bold text-ink" title="{{ $projectionFull($projection['potensi_nr']) }}">{{ $projectionShort($projection['potensi_nr']) }}</p>
                        </div>
                        <div class="rounded-xl border border-soft bg-ice p-3">
                            <p class="text-[10px] font-bold uppercase tracking-wider text-brand-700">Total Proyeksi</p>
                            <p class="num mt-1 text-sm font-bold text-brand-700" title="{{ $projectionFull($projection['total']) }}">{{ $projectionShort($projection['total']) }}</p>
                        </div>
                    @endif
                </div>
            </article>
        </div>
    </section>

    {{-- Sales Performance + Top 5 Sales khusus Segmen --}}
    @if(! empty($salesPerformance))
        <x-dashboard.sales-performance
            :sales-performance="$salesPerformance"
            :sales-options="$salesOptions"
            :sales-data-url="$salesDataUrl"
            :year="$year"
            :title="'Performa Sales '.$segmentLabel"
            :subtitle="'Account manager Segmen '.$segmentLabel.' · Tahun '.$year"
            :fixed-segment="$segment"
        />
        <script>
            window.executiveSalesData = {{ \Illuminate\Support\Js::from($salesPerformance) }};
        </script>
    @endif

    @if($isPln)
        {{-- Detail Data Riil Segmen PLN --}}
        <section class="grid gap-5 xl:grid-cols-3">
            @foreach([
                ['Top Unit / Entitas PLN · SEGMENICON', $details['units'], 'segmenicon', 'total'],
                ['Komposisi CO / NR', $details['co_nr'], 'kategori', 'total'],
                ['Top Layanan', $details['services'], 'icon_product', 'total'],
            ] as [$title, $rows, $labelColumn, $amountColumn])
                <article class="card overflow-hidden">
                    <div class="card-header">
                        <h3 class="card-title">{{ $title }}</h3>
                    </div>
                    @if($rows->isEmpty())
                        <p class="px-5 py-8 text-center text-sm text-muted">Belum ada data pada periode ini.</p>
                    @else
                        <div class="scrollbar-thin overflow-x-auto">
                            <table class="table-base">
                                <thead>
                                    <tr>
                                        <th>Nama</th>
                                        <th class="text-right">Nilai</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($rows as $row)
                                        <tr>
                                            <td class="font-medium text-ink">{{ $row->{$labelColumn} }}</td>
                                            <td class="num text-right font-semibold" title="{{ \App\Support\Currency::format($row->{$amountColumn}) }}">
                                                {{ \App\Support\Currency::formatShort($row->{$amountColumn}) }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </article>
            @endforeach
        </section>

        {{-- Rincian BAA Open & SO Open PLN --}}
        @php
            $valCol = $details['pipeline_value_column'] ?? 'selisih';
        @endphp
        <section id="pln-baaso-section" class="grid scroll-mt-24 gap-5 xl:grid-cols-2">
            <article class="card overflow-hidden">
                <div class="card-header">
                    <div>
                        <h3 class="card-title">Rincian BAA Open PLN ({{ $details['baa_open']->count() }})</h3>
                        <p class="card-sub">Daftar pekerjaan BAA Open segmen PLN</p>
                    </div>
                    <span class="tag-pipeline">BAA Open</span>
                </div>
                <div class="scrollbar-thin overflow-x-auto">
                    <table class="table-base">
                        <thead>
                            <tr><th>ID PA</th><th>Pelanggan</th><th>Layanan</th><th class="text-right">Nilai</th></tr>
                        </thead>
                        <tbody>
                            @forelse($details['baa_open'] as $row)
                                <tr>
                                    <td class="num text-xs font-semibold text-brand-700">{{ $row->id_pa ?: '—' }}</td>
                                    <td class="font-medium text-ink">{{ $row->nama_pelanggan ?: '—' }}</td>
                                    <td class="text-muted">{{ $row->layanan ?: '—' }}</td>
                                    <td class="num text-right font-semibold">{{ \App\Support\Currency::format($row->{$valCol}) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="py-8 text-center text-sm text-muted">Tidak ada BAA Open PLN.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </article>

            <article class="card overflow-hidden">
                <div class="card-header">
                    <div>
                        <h3 class="card-title">Rincian SO Open PLN ({{ $details['so_open']->count() }})</h3>
                        <p class="card-sub">Daftar dokumen SO Open segmen PLN</p>
                    </div>
                    <span class="tag-pipeline">SO Open</span>
                </div>
                <div class="scrollbar-thin overflow-x-auto">
                    <table class="table-base">
                        <thead>
                            <tr><th>ID PA</th><th>Pelanggan</th><th>Layanan</th><th class="text-right">Nilai</th></tr>
                        </thead>
                        <tbody>
                            @forelse($details['so_open'] as $row)
                                <tr>
                                    <td class="num text-xs font-semibold text-brand-700">{{ $row->id_pa ?: '—' }}</td>
                                    <td class="font-medium text-ink">{{ $row->nama_pelanggan ?: '—' }}</td>
                                    <td class="text-muted">{{ $row->layanan ?: '—' }}</td>
                                    <td class="num text-right font-semibold">{{ \App\Support\Currency::format($row->{$valCol}) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="py-8 text-center text-sm text-muted">Tidak ada SO Open PLN.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </article>
        </section>
    @else
        {{-- Detail Data Riil Segmen Publik: CO Charts --}}
        @if(! empty($coBreakdown))
            <section class="grid gap-5 xl:grid-cols-2">
                <article class="card">
                    <div class="card-header">
                        <div>
                            <h3 class="card-title">Konsentrasi Segmen CO {{ $projectionYear }}</h3>
                            <p class="card-sub">Top 3 Segmen: <b class="num text-ink">{{ number_format($coBreakdown['top3_share'], 2, ',', '.') }}%</b> ({{ \App\Support\Currency::formatShort($coBreakdown['top3_amount']) }})</p>
                        </div>
                        <span class="tag-proj">Proyeksi</span>
                    </div>
                    <div class="p-5">
                        <div class="h-64">
                            <canvas id="coSegmentBarChart" role="img" aria-label="Konsentrasi Segmen CO {{ $projectionYear }}"></canvas>
                        </div>
                    </div>
                </article>

                <article class="card">
                    <div class="card-header">
                        <div>
                            <h3 class="card-title">Bauran Layanan CO {{ $projectionYear }}</h3>
                            <p class="card-sub">Komposisi produk/layanan recurring pelanggan aktif</p>
                        </div>
                        <span class="tag-proj">Proyeksi</span>
                    </div>
                    <div class="grid items-center gap-4 p-5 sm:grid-cols-2">
                        <div class="relative mx-auto h-56 w-56">
                            <canvas id="coServiceDonutChart" role="img" aria-label="Bauran Layanan CO {{ $projectionYear }}"></canvas>
                            <div class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center text-center">
                                <span class="num text-sm font-bold text-ink">{{ \App\Support\Currency::formatShort($coBreakdown['total_co']) }}</span>
                                <span class="text-[11px] text-muted">Total CO {{ $projectionYear }}</span>
                            </div>
                        </div>
                        @php
                            $donutColors = ['#035B71', '#00A2B9', '#4DBFD0', '#D97706'];
                        @endphp
                        <ul class="space-y-2.5 text-sm">
                            @foreach($coBreakdown['services_donut'] as $idx => $svc)
                                <li class="flex items-center justify-between gap-2">
                                    <span class="flex items-center gap-2 text-muted">
                                        <span class="size-2.5 shrink-0 rounded-full" style="background: {{ $donutColors[$idx % count($donutColors)] }}"></span>
                                        <span class="truncate text-ink">{{ $svc['label'] }}</span>
                                    </span>
                                    <span class="num whitespace-nowrap font-semibold text-ink">{{ number_format($svc['share'], 1, ',', '.') }}%</span>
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

        {{-- 5 Tab Eksplorasi Data Detail Segmen Publik --}}
        @php
            $potentialSummary = $potentialData['summary'];
            $priorityCards = [
                ['key' => 'high', 'value' => 'High', 'label' => 'High', 'badge' => 'badge-danger', 'count' => $potentialSummary['high']['project_count'], 'amount' => $potentialSummary['high']['estimasi_revenue_2027']],
                ['key' => 'medium', 'value' => 'Medium', 'label' => 'Medium', 'badge' => 'badge-warning', 'count' => $potentialSummary['medium']['project_count'], 'amount' => $potentialSummary['medium']['estimasi_revenue_2027']],
                ['key' => 'low', 'value' => 'Low', 'label' => 'Low', 'badge' => 'badge-brand', 'count' => $potentialSummary['low']['project_count'], 'amount' => $potentialSummary['low']['estimasi_revenue_2027']],
                ['key' => 'total', 'value' => 'all', 'label' => 'Total Potensi 2027', 'badge' => 'badge-neutral', 'count' => $potentialSummary['total']['project_count'], 'amount' => $potentialSummary['total']['estimasi_revenue_2027']],
            ];
            $valCol = $details['pipeline_value_column'] ?? 'selisih';
        @endphp

        <section class="card overflow-hidden">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Eksplorasi Data Detail Segmen Publik</h2>
                    <p class="card-sub">Potensi NR, pelanggan premium CO, segmen, layanan, serta BAA/SO Open</p>
                </div>
                <nav class="seg flex-wrap" role="tablist" aria-label="Eksplorasi data segmen publik">
                    <button type="button" role="tab" data-pub-tab="potensi" class="seg-btn is-active" aria-selected="true">
                        Potensi NR {{ $projectionYear }} ({{ $potentialSummary['total']['project_count'] ?? 0 }})
                    </button>
                    <button type="button" role="tab" data-pub-tab="top15" class="seg-btn" aria-selected="false">
                        Top 15 Premium CO
                    </button>
                    <button type="button" role="tab" data-pub-tab="segmen" class="seg-btn" aria-selected="false">
                        {{ count($coBreakdown['segments_all'] ?? []) }} Segmen CO
                    </button>
                    <button type="button" role="tab" data-pub-tab="layanan" class="seg-btn" aria-selected="false">
                        {{ count($coBreakdown['services_all'] ?? []) }} Layanan CO
                    </button>
                    <button type="button" role="tab" data-pub-tab="baaso" class="seg-btn" aria-selected="false">
                        BAA / SO Open ({{ $details['baa_open']->count() + $details['so_open']->count() }})
                    </button>
                </nav>
            </div>

            <div class="p-5">
                {{-- TAB 1: Daftar Potensi Proyek Publik (AJAX + Drawer) --}}
                <div data-pub-tab-panel="potensi">
                    <div id="public-potential-root" class="flex flex-col gap-4">
                        <header class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <h3 class="text-base font-bold text-ink">Daftar Potensi Proyek Publik</h3>
                                <p class="mt-0.5 text-xs text-muted">
                                    Snapshot peluang dari impor terbaru{{ $potentialData['snapshot_date'] ? ' ('.$potentialData['snapshot_date'].')' : '' }} · Estimasi revenue 2027
                                </p>
                            </div>
                            <span class="tag-proj">Proyeksi</span>
                        </header>

                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                            @foreach($priorityCards as $card)
                                <button
                                    type="button"
                                    data-pp-card="{{ $card['key'] }}"
                                    data-pp-priority="{{ $card['value'] }}"
                                    class="pp-priority-card {{ $card['key'] === 'total' ? 'is-active' : '' }}"
                                >
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="badge {{ $card['badge'] }}">{{ $card['label'] }}</span>
                                        <span class="num text-xs text-muted"><span data-pp-card-count="{{ $card['key'] }}">{{ $card['count'] }}</span> proyek</span>
                                    </div>
                                    <p
                                        data-pp-card-amount="{{ $card['key'] }}"
                                        title="{{ \App\Support\Currency::format($card['amount']) }}"
                                        class="num mt-3 text-lg font-bold text-ink"
                                    >{{ \App\Support\Currency::formatShort($card['amount']) }}</p>
                                </button>
                            @endforeach
                        </div>

                        <p class="text-xs text-muted">
                            Ringkasan seluruh batch aktif. <span id="pp-other-count" class="font-semibold text-ink">{{ $potentialSummary['other_count'] }}</span> proyek dengan priority lain/tanpa priority tetap masuk dalam Total.
                        </p>

                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <label class="relative min-w-[220px] flex-1">
                                <span class="sr-only">Cari potensi proyek</span>
                                <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-muted">
                                    <x-icon name="search" class="size-4" />
                                </span>
                                <input id="pp-search" type="search" class="input pl-10" placeholder="Cari proyek, PIC, lokasi, atau issue...">
                            </label>
                            <div class="flex flex-wrap items-center gap-2">
                                <select id="pp-pic" class="select w-auto text-xs" aria-label="Filter PIC">
                                    <option value="all">Semua PIC</option>
                                    @foreach($potentialData['options']['pics'] as $pic)
                                        <option value="{{ $pic }}">{{ $pic }}</option>
                                    @endforeach
                                </select>
                                <button id="pp-issue-toggle" type="button" aria-pressed="false" class="btn btn-outline btn-sm h-10">
                                    Hanya Ada Issue
                                    <span id="pp-issue-count" class="badge badge-warning">{{ $potentialSummary['issue_count'] }}</span>
                                </button>
                                <button id="pp-currency-toggle" type="button" class="btn btn-outline btn-sm h-10">Rp Ringkas</button>
                                <select id="pp-per-page" class="select w-auto text-xs" aria-label="Jumlah baris per halaman">
                                    <option value="5">5 / hal</option>
                                    <option value="10">10 / hal</option>
                                    <option value="25">25 / hal</option>
                                    <option value="all">Semua</option>
                                </select>
                            </div>
                        </div>

                        <div id="pp-error" role="alert" class="hidden rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700"></div>

                        <div class="scrollbar-thin overflow-x-auto rounded-xl border border-line">
                            <table class="table-base min-w-[1140px]">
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
                                            <th scope="col" class="{{ in_array($column, ['nominal_revenue', 'estimasi_revenue_2027'], true) ? 'text-right' : '' }}">
                                                <button type="button" data-pp-sort="{{ $column }}" class="inline-flex items-center gap-1 hover:text-brand-700">
                                                    {{ $label }}
                                                    <span data-pp-sort-icon="{{ $column }}">{{ $column === 'project' ? '▲' : '↕' }}</span>
                                                </button>
                                            </th>
                                        @endforeach
                                        <th scope="col">Progress Status</th>
                                        <th scope="col">Issue</th>
                                        <th scope="col">Next to Do</th>
                                        <th scope="col"><span class="sr-only">Detail</span></th>
                                    </tr>
                                </thead>
                                <tbody id="pp-tbody">
                                    @forelse($potentialData['data'] as $potential)
                                        <tr data-pp-row-id="{{ $potential['id'] }}" class="cursor-pointer">
                                            <td>
                                                <p class="font-semibold text-ink">{{ $potential['project'] ?: '—' }}</p>
                                                <p class="text-[11px] text-muted">{{ $potential['segmen_lokasi'] ?: ($potential['segmen'] ?? '—') }}</p>
                                            </td>
                                            <td>{{ $potential['pic'] ?: '—' }}</td>
                                            <td><span class="badge badge-brand">{{ $potential['priority'] ?: '—' }}</span></td>
                                            <td class="num text-right" title="{{ \App\Support\Currency::format($potential['nominal_revenue']) }}">{{ \App\Support\Currency::format($potential['nominal_revenue']) }}</td>
                                            <td>{{ $potential['satuan_periode'] ?: '—' }}</td>
                                            <td class="num text-right font-bold text-brand-700" title="{{ \App\Support\Currency::format($potential['estimasi_revenue_2027']) }}">{{ \App\Support\Currency::format($potential['estimasi_revenue_2027']) }}</td>
                                            <td>{{ $potential['progress_status'] ?: '—' }}</td>
                                            <td>{{ $potential['issue'] ?: '—' }}</td>
                                            <td>{{ $potential['next_to_do'] ?: '—' }}</td>
                                            <td class="text-right text-muted">›</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="10" class="py-8 text-center text-sm text-muted">Belum ada data impor potensi publik.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div class="flex flex-wrap items-center gap-3 text-xs text-muted">
                                <span>Menampilkan <b id="pp-from" class="num text-ink">0</b>–<b id="pp-to" class="num text-ink">0</b> dari <b id="pp-total" class="num text-ink">0</b> proyek</span>
                                <button id="pp-reset" type="button" class="hidden font-semibold text-brand-700 hover:underline">Reset filter</button>
                                <span id="pp-loading" class="hidden font-semibold text-brand-700">Memuat...</span>
                            </div>
                            <div id="pp-pagination" class="flex items-center gap-1"></div>
                        </div>

                        {{-- Slide-Over Detail Drawer --}}
                        <div id="pp-drawer" class="fixed inset-0 z-[60] hidden" aria-hidden="true" data-print-hide>
                            <div id="pp-drawer-backdrop" class="absolute inset-0 bg-ink/40 backdrop-blur-[2px]"></div>
                            <aside class="absolute right-0 top-0 flex h-full w-full max-w-[500px] flex-col bg-white shadow-[var(--shadow-pop)]">
                                <div class="flex items-start justify-between gap-3 border-b border-line px-5 py-4">
                                    <div class="min-w-0">
                                        <span id="pp-drawer-priority" class="badge badge-brand">Priority</span>
                                        <h4 id="pp-drawer-title" class="mt-2 font-display text-lg font-bold text-ink">—</h4>
                                        <p id="pp-drawer-subtitle" class="mt-0.5 text-xs text-muted">—</p>
                                    </div>
                                    <button id="pp-drawer-close" type="button" class="btn btn-ghost btn-sm px-2" aria-label="Tutup detail">
                                        <x-icon name="x" class="size-4" />
                                    </button>
                                </div>
                                <div class="scrollbar-thin flex flex-1 flex-col gap-4 overflow-y-auto p-5 text-sm">
                                    <div class="grid grid-cols-2 gap-3">
                                        <div class="rounded-xl border border-line bg-ice/50 p-3.5">
                                            <p class="text-[10px] font-bold uppercase tracking-wider text-muted">Nominal Revenue</p>
                                            <p id="pp-drawer-nominal" class="num mt-1 text-sm font-bold text-ink">—</p>
                                            <p id="pp-drawer-period" class="mt-0.5 text-xs text-muted">—</p>
                                        </div>
                                        <div class="rounded-xl border border-soft bg-ice p-3.5">
                                            <p class="text-[10px] font-bold uppercase tracking-wider text-brand-700">Estimasi Revenue 2027</p>
                                            <p id="pp-drawer-estimasi" class="num mt-1 text-sm font-bold text-brand-700">—</p>
                                        </div>
                                    </div>
                                    <div id="pp-drawer-meta" class="grid grid-cols-2 gap-3 rounded-xl border border-line bg-white p-3.5"></div>
                                    <div>
                                        <div class="mb-2 flex items-center justify-between">
                                            <h5 class="text-[11px] font-bold uppercase tracking-wider text-muted">Progress Status</h5>
                                            <span id="pp-drawer-progress-badge" class="num text-xs font-semibold text-emerald-700"></span>
                                        </div>
                                        <ul id="pp-drawer-progress" class="flex flex-col gap-2.5 rounded-xl border border-line bg-ice/40 p-3.5"></ul>
                                    </div>
                                    <div>
                                        <h5 class="mb-2 text-[11px] font-bold uppercase tracking-wider text-muted">Issue</h5>
                                        <div id="pp-drawer-issue" class="whitespace-pre-line rounded-xl border border-amber-200 bg-amber-50 p-3.5 text-xs leading-relaxed text-amber-900"></div>
                                    </div>
                                    <div>
                                        <h5 class="mb-2 text-[11px] font-bold uppercase tracking-wider text-muted">Next to Do</h5>
                                        <div id="pp-drawer-next" class="whitespace-pre-line rounded-xl border border-soft bg-ice/60 p-3.5 text-xs leading-relaxed text-ink"></div>
                                    </div>
                                </div>
                            </aside>
                        </div>
                    </div>
                    <script>
                        window.__publicPotentialInitial = {{ \Illuminate\Support\Js::from($potentialData) }};
                        window.__publicPotentialUrl = {{ \Illuminate\Support\Js::from($potentialDataUrl) }};
                    </script>
                </div>

                {{-- TAB 2: Top 15 Premium CO --}}
                <div data-pub-tab-panel="top15" class="hidden">
                    <div class="scrollbar-thin overflow-x-auto rounded-xl border border-line">
                        <table class="table-base">
                            <thead>
                                <tr>
                                    <th class="w-12">No</th>
                                    <th>Nama Pelanggan Premium</th>
                                    <th class="text-right">Recurring / Bulan</th>
                                    <th class="text-right">Estimasi Setahun {{ $projectionYear }}</th>
                                    <th class="text-right">Porsi CO (%)</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse(($coBreakdown['top15_customers'] ?? []) as $i => $cust)
                                    <tr>
                                        <td class="num text-muted">{{ $i + 1 }}</td>
                                        <td class="font-semibold text-ink">{{ $cust['label'] }}</td>
                                        <td class="num text-right">{{ \App\Support\Currency::format($cust['monthly']) }}</td>
                                        <td class="num text-right font-bold text-ink">
                                            {{ \App\Support\Currency::format($cust['amount']) }}
                                            <div class="ml-auto mt-1 h-1.5 max-w-[140px] overflow-hidden rounded-full bg-ice">
                                                <span class="block h-full rounded-full bg-brand" style="width: {{ min(100, $cust['share'] * 4) }}%"></span>
                                            </div>
                                        </td>
                                        <td class="num text-right font-semibold text-brand-700">{{ number_format($cust['share'], 2, ',', '.') }}%</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="py-8 text-center text-sm text-muted">Belum ada data pelanggan CO.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- TAB 3: Segmen CO --}}
                <div data-pub-tab-panel="segmen" class="hidden">
                    <div class="scrollbar-thin overflow-x-auto rounded-xl border border-line">
                        <table class="table-base">
                            <thead>
                                <tr>
                                    <th class="w-12">No</th>
                                    <th>Segmen Pelanggan</th>
                                    <th class="text-right">Recurring / Bulan</th>
                                    <th class="text-right">Estimasi Setahun {{ $projectionYear }}</th>
                                    <th class="text-right">Porsi (%)</th>
                                    <th class="text-right">Akumulasi (%)</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse(($coBreakdown['segments_all'] ?? []) as $i => $seg)
                                    <tr>
                                        <td class="num text-muted">{{ $i + 1 }}</td>
                                        <td class="font-semibold text-ink">{{ $seg['label'] }}</td>
                                        <td class="num text-right">{{ \App\Support\Currency::format($seg['monthly']) }}</td>
                                        <td class="num text-right font-bold text-ink">{{ \App\Support\Currency::format($seg['amount']) }}</td>
                                        <td class="num text-right">{{ number_format($seg['share'], 2, ',', '.') }}%</td>
                                        <td class="num text-right text-muted">{{ number_format($seg['cumulative'], 2, ',', '.') }}%</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="py-8 text-center text-sm text-muted">Belum ada data segmen CO.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- TAB 4: Layanan CO --}}
                <div data-pub-tab-panel="layanan" class="hidden">
                    <div class="scrollbar-thin overflow-x-auto rounded-xl border border-line">
                        <table class="table-base">
                            <thead>
                                <tr>
                                    <th class="w-12">No</th>
                                    <th>Nama Layanan / Produk</th>
                                    <th class="text-right">Recurring / Bulan</th>
                                    <th class="text-right">Estimasi Setahun {{ $projectionYear }}</th>
                                    <th class="text-right">Kontribusi (%)</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse(($coBreakdown['services_all'] ?? []) as $i => $svc)
                                    <tr>
                                        <td class="num text-muted">{{ $i + 1 }}</td>
                                        <td class="font-semibold text-ink">{{ $svc['label'] }}</td>
                                        <td class="num text-right">{{ \App\Support\Currency::format($svc['monthly']) }}</td>
                                        <td class="num text-right font-bold text-ink">
                                            {{ \App\Support\Currency::format($svc['amount']) }}
                                            <div class="ml-auto mt-1 h-1.5 max-w-[140px] overflow-hidden rounded-full bg-ice">
                                                <span class="block h-full rounded-full bg-brand-700" style="width: {{ min(100, $svc['share'] * 2) }}%"></span>
                                            </div>
                                        </td>
                                        <td class="num text-right font-semibold text-brand-700">{{ number_format($svc['share'], 2, ',', '.') }}%</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="py-8 text-center text-sm text-muted">Belum ada data layanan CO.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- TAB 5: BAA Open & SO Open Publik --}}
                <div data-pub-tab-panel="baaso" class="hidden">
                    <div class="grid gap-4 lg:grid-cols-2">
                        <div class="overflow-hidden rounded-xl border border-line">
                            <div class="border-b border-line bg-ice/60 px-4 py-3 text-xs font-bold uppercase tracking-wider text-ink">
                                Rincian BAA Open ({{ $details['baa_open']->count() }})
                            </div>
                            <div class="scrollbar-thin overflow-x-auto">
                                <table class="table-base">
                                    <thead><tr><th>No</th><th>Pelanggan</th><th>Layanan</th><th class="text-right">Nilai</th></tr></thead>
                                    <tbody>
                                        @forelse($details['baa_open'] as $i => $row)
                                            <tr>
                                                <td class="num text-muted">{{ $i + 1 }}</td>
                                                <td class="font-semibold text-ink">{{ $row->nama_pelanggan }}</td>
                                                <td class="text-muted">{{ $row->layanan ?: '—' }}</td>
                                                <td class="num text-right font-semibold">{{ \App\Support\Currency::format($row->{$valCol}) }}</td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="4" class="py-8 text-center text-sm text-muted">Tidak ada BAA Open.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="overflow-hidden rounded-xl border border-line">
                            <div class="border-b border-line bg-ice/60 px-4 py-3 text-xs font-bold uppercase tracking-wider text-ink">
                                Rincian SO Open ({{ $details['so_open']->count() }})
                            </div>
                            <div class="scrollbar-thin overflow-x-auto">
                                <table class="table-base">
                                    <thead><tr><th>No</th><th>Pelanggan</th><th>Layanan</th><th class="text-right">Nilai</th></tr></thead>
                                    <tbody>
                                        @forelse($details['so_open'] as $i => $row)
                                            <tr>
                                                <td class="num text-muted">{{ $i + 1 }}</td>
                                                <td class="font-semibold text-ink">{{ $row->nama_pelanggan }}</td>
                                                <td class="text-muted">{{ $row->layanan ?: '—' }}</td>
                                                <td class="num text-right font-semibold">{{ \App\Support\Currency::format($row->{$valCol}) }}</td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="4" class="py-8 text-center text-sm text-muted">Tidak ada SO Open.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    @endif
@endsection
