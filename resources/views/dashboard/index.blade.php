@extends('layouts.app')

@section('title', 'Dashboard Pendapatan')
@section('breadcrumb', request()->routeIs('segment.*') ? 'Segmen '.$filters['segmen'] : 'Dashboard Filter')
@section('page-heading', request()->routeIs('segment.*') ? 'Dashboard Segmen '.$filters['segmen'] : 'Dashboard Pendapatan')

@section('content')
    <x-filter-periode :period-label="$periodLabel.' · '.$filters['tahun']" :export-query="request()->query()" :latest-import="$latestImport ?? null">
        <form id="dashboard-filters" method="GET" action="{{ url()->current() }}" class="flex flex-wrap items-end gap-3">
            <div>
                <label class="field-label" for="f-tahun">Tahun</label>
                <select id="f-tahun" name="tahun" class="select w-28">
                    @foreach(array_unique(array_merge($years, [$filters['tahun']])) as $year)
                        <option value="{{ $year }}" @selected($filters['tahun'] === (int) $year)>{{ $year }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="field-label" for="f-frekuensi">Rekap</label>
                <select id="f-frekuensi" name="frekuensi" class="select w-36">
                    <option value="mingguan" @selected($filters['frekuensi'] === 'mingguan')>Mingguan</option>
                    <option value="bulanan" @selected($filters['frekuensi'] === 'bulanan')>Bulanan</option>
                    <option value="tahunan" @selected($filters['frekuensi'] === 'tahunan')>Tahunan</option>
                </select>
            </div>
            <div>
                <label class="field-label" for="f-bulan">Bulan</label>
                <select id="f-bulan" name="bulan" class="select w-40">
                    <option value="">Semua bulan</option>
                    @foreach($months as $number => $month)
                        <option value="{{ $number }}" @selected($filters['bulan'] === $number)>{{ $month }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="field-label" for="f-minggu">Minggu ke</label>
                <select id="f-minggu" name="minggu" class="select w-36">
                    <option value="">Semua minggu</option>
                    @foreach(range(1, 53) as $number)
                        <option value="{{ $number }}" @selected($filters['minggu'] === $number)>Minggu {{ $number }}</option>
                    @endforeach
                </select>
            </div>
            @if(request()->routeIs('segment.*'))
                <input type="hidden" name="segmen" value="{{ $filters['segmen'] }}">
            @else
                <div>
                    <label class="field-label" for="f-segmen">Segmen</label>
                    <select id="f-segmen" name="segmen" class="select w-36">
                        <option value="SEMUA" @selected($filters['segmen'] === 'SEMUA')>Gabungan</option>
                        <option value="PLN" @selected($filters['segmen'] === 'PLN')>PLN</option>
                        <option value="PUBLIK" @selected($filters['segmen'] === 'PUBLIK')>Publik</option>
                    </select>
                </div>
            @endif
            <button type="submit" class="btn btn-primary">
                <x-icon name="filter" class="size-4" />
                Terapkan Filter
            </button>
        </form>
    </x-filter-periode>

    <section class="flex flex-col gap-1">
        <h2 class="text-xl font-extrabold text-ink">Realisasi &amp; Prognosa Pendapatan</h2>
        <p class="text-sm text-muted">Ringkasan pendapatan {{ $periodLabel }} tahun {{ $filters['tahun'] }} · SBU Regional Sumbagsel.</p>
    </section>

    <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-5">
        <x-kpi-card label="Realisasi PLN" :value="\App\Support\Currency::format($metrics['PLN']['realisasi'])" icon="zap" tone="sky" badge="real" :sub="$periodLabel" />
        <x-kpi-card label="Realisasi Publik" :value="\App\Support\Currency::format($metrics['PUBLIK']['realisasi'])" icon="building-2" tone="violet" badge="real" :sub="$periodLabel" />
        <x-kpi-card :label="'Realisasi '.($filters['segmen'] === 'SEMUA' ? 'Gabungan' : 'Segmen '.$filters['segmen'])" :value="\App\Support\Currency::format($totalRow['realisasi'])" icon="wallet" tone="emerald" badge="real" :sub="$periodLabel" />
        <x-kpi-card label="Target RKAP" :value="\App\Support\Currency::format($totalRow['target'])" icon="target" tone="slate" :sub="number_format((float) $totalRow['persen_pencapaian'], 2, ',', '.').'% pencapaian'" />
        <x-kpi-card label="Prognosis" :value="\App\Support\Currency::format($totalRow['prognosa'])" icon="trending-up" tone="amber" badge="proj" :sub="number_format((float) $totalRow['persen_pencapaian'], 2, ',', '.').'% pencapaian target'" />
    </section>

    <section class="grid gap-4 sm:grid-cols-3">
        <article class="card p-5">
            <p class="text-xs font-medium text-muted">Recurring</p>
            <p class="num mt-1 text-lg font-bold text-ink">{{ \App\Support\Currency::format($totalRow['recurring']) }}</p>
        </article>
        <article class="card p-5">
            <p class="text-xs font-medium text-muted">BAA + SO Open</p>
            <p class="num mt-1 text-lg font-bold text-ink">{{ \App\Support\Currency::format($totalRow['pipeline']) }}</p>
        </article>
        <article class="card p-5">
            <p class="text-xs font-medium text-muted">Potensi Publik</p>
            <p class="num mt-1 text-lg font-bold text-ink">{{ \App\Support\Currency::format($totalRow['potensi_publik']) }}</p>
        </article>
    </section>

    <section class="card overflow-hidden">
        <div class="card-header">
            <div>
                <h3 class="card-title">Realisasi &amp; Prognosa Pendapatan {{ $filters['segmen'] === 'SEMUA' ? 'Gabungan' : 'Segmen '.$filters['segmen'] }}</h3>
                <p class="card-sub">Angka dihitung dari transaksi LK, layanan aktif, BAA Open, SO Open, dan target RKAP.</p>
            </div>
        </div>
        <div class="scrollbar-thin overflow-x-auto">
            <table class="table-base min-w-[1100px]">
                <thead>
                    <tr>
                        <th>Segmen</th>
                        <th class="text-right">Realisasi {{ $periodLabel }}</th>
                        <th class="text-right">Recurring</th>
                        <th class="text-right">AS IS</th>
                        <th class="text-right">Target RKAP</th>
                        <th class="text-right">% AS IS</th>
                        <th class="text-right">BAA Open</th>
                        <th class="text-right">SO Open</th>
                        <th class="text-right">Prognosis Pendapatan</th>
                        <th class="text-right">% Pencapaian</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($segmentRows as $row)
                        <tr>
                            <td><span class="badge badge-brand">{{ $row['segmen'] }}</span></td>
                            <td class="num text-right">{{ \App\Support\Currency::format($row['realisasi']) }}</td>
                            <td class="num text-right">{{ \App\Support\Currency::format($row['recurring']) }}</td>
                            <td class="num text-right font-semibold text-ink">{{ \App\Support\Currency::format($row['as_is']) }}</td>
                            <td class="num text-right">{{ \App\Support\Currency::format($row['target']) }}</td>
                            <td class="num text-right">{{ number_format((float) $row['persen_as_is'], 2, ',', '.') }}%</td>
                            <td class="num text-right">{{ \App\Support\Currency::format($row['baa_open']) }}</td>
                            <td class="num text-right">{{ \App\Support\Currency::format($row['so_open']) }}</td>
                            <td class="num text-right font-semibold text-amber-700">{{ \App\Support\Currency::format($row['prognosa']) }}</td>
                            <td class="num text-right font-semibold text-brand-700">{{ number_format((float) $row['persen_pencapaian'], 2, ',', '.') }}%</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <td>{{ $totalRow['segmen'] }}</td>
                        <td class="num text-right">{{ \App\Support\Currency::format($totalRow['realisasi']) }}</td>
                        <td class="num text-right">{{ \App\Support\Currency::format($totalRow['recurring']) }}</td>
                        <td class="num text-right">{{ \App\Support\Currency::format($totalRow['as_is']) }}</td>
                        <td class="num text-right">{{ \App\Support\Currency::format($totalRow['target']) }}</td>
                        <td class="num text-right">{{ number_format((float) $totalRow['persen_as_is'], 2, ',', '.') }}%</td>
                        <td class="num text-right">{{ \App\Support\Currency::format($totalRow['baa_open']) }}</td>
                        <td class="num text-right">{{ \App\Support\Currency::format($totalRow['so_open']) }}</td>
                        <td class="num text-right">{{ \App\Support\Currency::format($totalRow['prognosa']) }}</td>
                        <td class="num text-right">{{ number_format((float) $totalRow['persen_pencapaian'], 2, ',', '.') }}%</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </section>

    <section class="grid gap-5 xl:grid-cols-2">
        <article class="card">
            <div class="card-header">
                <div>
                    <h3 class="card-title">Tren Realisasi (Miliar Rp)</h3>
                    <p class="card-sub">Rekap sesuai filter mingguan, bulanan, atau tahunan</p>
                </div>
            </div>
            <div class="p-5">
                <div class="chart-wrap"><canvas id="timeSeriesChart"></canvas></div>
            </div>
        </article>
        <article class="card">
            <div class="card-header">
                <div>
                    <h3 class="card-title">Top Performa Sales</h3>
                    <p class="card-sub">Prognosis per nama sales · Miliar Rp</p>
                </div>
            </div>
            <div class="p-5">
                @if($topSales->isEmpty())
                    <p class="rounded-xl bg-ice/60 px-4 py-8 text-center text-sm text-muted">Belum ada data sales pada filter ini.</p>
                @else
                    <div class="chart-wrap chart-wrap-short"><canvas id="salesChart"></canvas></div>
                @endif
            </div>
        </article>
    </section>

    <script>
        window.dashboardCharts = {{ \Illuminate\Support\Js::from($charts) }};
        window.dashboardDataUrl = {{ \Illuminate\Support\Js::from(route('dashboard.data')) }};
    </script>
@endsection
