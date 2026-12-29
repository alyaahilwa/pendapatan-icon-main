@extends('layouts.app')

@section('title', 'Dashboard Pendapatan')
@section('page-heading', request()->routeIs('segment.*') ? 'Dashboard Segmen '.$filters['segmen'] : 'Dashboard Pendapatan')

@section('content')
    <section class="mb-7 flex flex-col gap-5 xl:flex-row xl:items-end xl:justify-between">
        <div>
            <p class="text-sm font-semibold text-[#1B7F79]">Tahun {{ $filters['tahun'] }} · SBU Regional Sumbagsel</p>
            <h2 class="mt-1 text-2xl font-bold tracking-tight text-slate-900">Realisasi &amp; prognosa pendapatan</h2>
            <p class="mt-1 text-sm text-slate-500">Ringkasan pendapatan {{ $periodLabel }} dan proyeksi sampai Desember.</p>
        </div>
        <form id="dashboard-filters" method="GET" action="{{ url()->current() }}" class="grid grid-cols-2 gap-3 rounded-2xl border border-slate-200 bg-white p-3 sm:grid-cols-3 xl:grid-cols-5">
            <label class="text-xs font-medium text-slate-500">Tahun
                <select name="tahun" class="filter-select">
                    @foreach(array_unique(array_merge($years, [$filters['tahun']])) as $year)
                        <option value="{{ $year }}" @selected($filters['tahun'] === (int) $year)>{{ $year }}</option>
                    @endforeach
                </select>
            </label>
            <label class="text-xs font-medium text-slate-500">Rekap
                <select name="frekuensi" class="filter-select">
                    <option value="mingguan" @selected($filters['frekuensi'] === 'mingguan')>Mingguan</option>
                    <option value="bulanan" @selected($filters['frekuensi'] === 'bulanan')>Bulanan</option>
                    <option value="tahunan" @selected($filters['frekuensi'] === 'tahunan')>Tahunan</option>
                </select>
            </label>
            <label class="text-xs font-medium text-slate-500">Bulan
                <select name="bulan" class="filter-select">
                    <option value="">Semua bulan</option>
                    @foreach($months as $number => $month)
                        <option value="{{ $number }}" @selected($filters['bulan'] === $number)>{{ $month }}</option>
                    @endforeach
                </select>
            </label>
            <label class="text-xs font-medium text-slate-500">Minggu ke
                <select name="minggu" class="filter-select">
                    <option value="">Semua minggu</option>
                    @foreach(range(1, 53) as $number)
                        <option value="{{ $number }}" @selected($filters['minggu'] === $number)>Minggu {{ $number }}</option>
                    @endforeach
                </select>
            </label>
            @if(request()->routeIs('segment.*'))
                <input type="hidden" name="segmen" value="{{ $filters['segmen'] }}">
            @else
                <label class="text-xs font-medium text-slate-500">Segmen
                    <select name="segmen" class="filter-select">
                        <option value="SEMUA" @selected($filters['segmen'] === 'SEMUA')>Gabungan</option>
                        <option value="PLN" @selected($filters['segmen'] === 'PLN')>PLN</option>
                        <option value="PUBLIK" @selected($filters['segmen'] === 'PUBLIK')>Publik</option>
                    </select>
                </label>
            @endif
            <button class="col-span-2 self-end rounded-xl bg-[#0F4C5C] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[#0b3c49] sm:col-span-1 xl:col-span-1">Terapkan</button>
        </form>
    </section>
    <p id="dashboard-filter-status" role="status" class="mb-4 text-xs text-slate-500" aria-live="polite"></p>

    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
        <article class="rounded-2xl bg-[#0F4C5C] p-5 text-white shadow-sm sm:p-6">
            <p class="text-sm font-medium text-white/75">Realisasi PLN</p>
            <p data-metric="PLN.realisasi" class="mt-4 break-words text-xl font-bold tracking-tight">{{ \App\Support\Currency::format($metrics['PLN']['realisasi']) }}</p>
            <p class="mt-2 text-xs text-white/65">{{ $periodLabel }}</p>
        </article>
        <article class="rounded-2xl bg-[#1B7F79] p-5 text-white shadow-sm sm:p-6">
            <p class="text-sm font-medium text-white/75">Realisasi Publik</p>
            <p data-metric="PUBLIK.realisasi" class="mt-4 break-words text-xl font-bold tracking-tight">{{ \App\Support\Currency::format($metrics['PUBLIK']['realisasi']) }}</p>
            <p class="mt-2 text-xs text-white/65">{{ $periodLabel }}</p>
        </article>
        <article class="rounded-2xl bg-slate-800 p-5 text-white shadow-sm sm:p-6">
            <p class="text-sm font-medium text-white/75">Realisasi {{ $filters['segmen'] === 'SEMUA' ? 'Gabungan' : 'Segmen '.$filters['segmen'] }}</p>
            <p data-metric="TOTAL.realisasi" class="mt-4 break-words text-xl font-bold tracking-tight">{{ \App\Support\Currency::format($totalRow['realisasi']) }}</p>
            <p class="mt-2 text-xs text-white/65">{{ $periodLabel }}</p>
        </article>
        <article class="rounded-2xl border border-[#cce7e1] bg-[#E6F4F1] p-5 shadow-sm sm:p-6">
            <p class="text-sm font-medium text-[#0F4C5C]">Target RKAP</p>
            <p data-metric="TOTAL.target" class="mt-4 break-words text-xl font-bold tracking-tight text-[#0F4C5C]">{{ \App\Support\Currency::format($totalRow['target']) }}</p>
            <p class="mt-2 text-xs text-slate-600">{{ number_format((float) $totalRow['persen_pencapaian'], 2, ',', '.') }}% pencapaian</p>
        </article>
        <article class="rounded-2xl bg-[#1B7F79] p-5 text-white shadow-sm sm:p-6">
            <p class="text-sm font-medium text-white/75">Prognosis</p>
            <p data-metric="TOTAL.prognosa" class="mt-4 break-words text-xl font-bold tracking-tight">{{ \App\Support\Currency::format($totalRow['prognosa']) }}</p>
            <p class="mt-2 text-xs text-white/65">{{ number_format((float) $totalRow['persen_pencapaian'], 2, ',', '.') }}% pencapaian target</p>
        </article>
    </section>
    <section class="mt-4 grid gap-4 sm:grid-cols-3">
        <article class="panel">
            <p class="text-sm text-slate-500">Recurring</p>
            <p class="mt-2 text-lg font-bold text-slate-900">{{ \App\Support\Currency::format($totalRow['recurring']) }}</p>
        </article>
        <article class="panel">
            <p class="text-sm text-slate-500">BAA + SO Open</p>
            <p class="mt-2 text-lg font-bold text-slate-900">{{ \App\Support\Currency::format($totalRow['pipeline']) }}</p>
        </article>
        <article class="panel">
            <p class="text-sm text-slate-500">Potensi Publik</p>
            <p data-metric="TOTAL.potensi_publik" class="mt-2 text-lg font-bold text-slate-900">{{ \App\Support\Currency::format($totalRow['potensi_publik']) }}</p>
        </article>
    </section>

    <section class="panel mt-7 overflow-hidden">
        <div class="mb-5">
            <h3 class="text-lg font-semibold text-slate-900">Realisasi &amp; Prognosa Pendapatan {{ $filters['segmen'] === 'SEMUA' ? 'Gabungan' : 'Segmen '.$filters['segmen'] }}</h3>
            <p class="mt-1 text-sm text-slate-500">Angka dihitung dari transaksi LK, layanan aktif, BAA Open, SO Open, dan target RKAP.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="data-table min-w-[1200px]">
                <thead>
                    <tr>
                        <th>Segmen</th>
                        <th>Realisasi {{ $periodLabel }}</th>
                        <th>Recurring</th>
                        <th>AS IS</th>
                        <th>Target RKAP</th>
                        <th>% AS IS</th>
                        <th>BAA Open</th>
                        <th>SO Open</th>
                        <th>Prognosis Pendapatan</th>
                        <th>% Pencapaian</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($segmentRows as $row)
                        <tr>
                            <td><span class="rounded-full {{ $row['segmen'] === 'PLN' ? 'bg-[#E6F4F1] text-[#0F4C5C]' : 'bg-emerald-50 text-[#1B7F79]' }} px-2.5 py-1 text-xs font-semibold">{{ $row['segmen'] }}</span></td>
                            <td>{{ \App\Support\Currency::format($row['realisasi']) }}</td>
                            <td>{{ \App\Support\Currency::format($row['recurring']) }}</td>
                            <td class="font-semibold text-slate-900">{{ \App\Support\Currency::format($row['as_is']) }}</td>
                            <td>{{ \App\Support\Currency::format($row['target']) }}</td>
                            <td>{{ number_format((float) $row['persen_as_is'], 2, ',', '.') }}%</td>
                            <td>{{ \App\Support\Currency::format($row['baa_open']) }}</td>
                            <td>{{ \App\Support\Currency::format($row['so_open']) }}</td>
                            <td class="font-semibold text-[#0F4C5C]">{{ \App\Support\Currency::format($row['prognosa']) }}</td>
                            <td>{{ number_format((float) $row['persen_pencapaian'], 2, ',', '.') }}%</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="bg-[#E6F4F1] font-bold text-[#0F4C5C]">
                        <td>{{ $totalRow['segmen'] }}</td>
                        <td>{{ \App\Support\Currency::format($totalRow['realisasi']) }}</td>
                        <td>{{ \App\Support\Currency::format($totalRow['recurring']) }}</td>
                        <td>{{ \App\Support\Currency::format($totalRow['as_is']) }}</td>
                        <td>{{ \App\Support\Currency::format($totalRow['target']) }}</td>
                        <td>{{ number_format((float) $totalRow['persen_as_is'], 2, ',', '.') }}%</td>
                        <td>{{ \App\Support\Currency::format($totalRow['baa_open']) }}</td>
                        <td>{{ \App\Support\Currency::format($totalRow['so_open']) }}</td>
                        <td>{{ \App\Support\Currency::format($totalRow['prognosa']) }}</td>
                        <td>{{ number_format((float) $totalRow['persen_pencapaian'], 2, ',', '.') }}%</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </section>

    <section class="mt-5 grid gap-5 xl:grid-cols-2">
        @foreach($segmentRows as $row)
            <article class="panel">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-[#1B7F79]">Ringkasan segmen</p>
                        <h3 class="mt-1 text-lg font-bold text-slate-900">{{ $row['segmen'] }}</h3>
                    </div>
                    <span class="rounded-xl bg-[#E6F4F1] px-3 py-2 text-sm font-semibold text-[#0F4C5C]">{{ number_format((float) $row['persen_pencapaian'], 2, ',', '.') }}%</span>
                </div>
                <div class="mt-4 grid grid-cols-2 gap-x-4 gap-y-3 text-sm">
                    <div><p class="text-xs text-slate-500">Realisasi {{ $periodLabel }}</p><p class="mt-1 font-semibold">{{ \App\Support\Currency::format($row['realisasi']) }}</p></div>
                    <div><p class="text-xs text-slate-500">Recurring</p><p class="mt-1 font-semibold">{{ \App\Support\Currency::format($row['recurring']) }}</p></div>
                    <div><p class="text-xs text-slate-500">AS IS</p><p class="mt-1 font-semibold">{{ \App\Support\Currency::format($row['as_is']) }}</p></div>
                    <div><p class="text-xs text-slate-500">Target RKAP</p><p class="mt-1 font-semibold">{{ \App\Support\Currency::format($row['target']) }}</p></div>
                    <div><p class="text-xs text-slate-500">BAA Open</p><p class="mt-1 font-semibold">{{ \App\Support\Currency::format($row['baa_open']) }}</p></div>
                    <div><p class="text-xs text-slate-500">SO Open</p><p class="mt-1 font-semibold">{{ \App\Support\Currency::format($row['so_open']) }}</p></div>
                </div>
                <div class="mt-5">
                    <div class="mb-2 flex justify-between text-xs"><span class="font-medium text-slate-600">Capaian prognosa</span><span class="font-semibold text-[#0F4C5C]">{{ number_format((float) $row['persen_pencapaian'], 2, ',', '.') }}%</span></div>
                    <div class="h-2.5 overflow-hidden rounded-full bg-slate-100">
                        <div class="h-full rounded-full bg-[#1B7F79]" style="width: {{ number_format(min(max((float) $row['persen_pencapaian'], 0), 100), 2, '.', '') }}%"></div>
                    </div>
                    <p class="mt-2 text-sm font-bold text-[#0F4C5C]">Prognosa {{ \App\Support\Currency::format($row['prognosa']) }}</p>
                </div>
            </article>
        @endforeach
    </section>

    <section class="mt-5 grid gap-5 xl:grid-cols-2">
        <article class="panel">
            <div class="mb-5">
                <h3 class="font-semibold text-slate-900">Tren realisasi (Miliar Rp)</h3>
                <p class="mt-1 text-sm text-slate-500">Rekap sesuai filter mingguan, bulanan, atau tahunan</p>
            </div>
            <div class="chart-wrap"><canvas id="timeSeriesChart"></canvas></div>
        </article>
        <article class="panel">
            <div class="mb-5">
                <h3 class="font-semibold text-slate-900">Top performa sales</h3>
                <p class="mt-1 text-sm text-slate-500">Prognosis per nama sales · Miliar Rp</p>
            </div>
            @if($topSales->isEmpty())
                <p class="rounded-xl bg-slate-50 px-4 py-8 text-center text-sm text-slate-500">Belum ada data sales pada filter ini.</p>
            @else
                <div class="chart-wrap chart-wrap-short"><canvas id="salesChart"></canvas></div>
            @endif
        </article>
    </section>

    <script>
        window.dashboardCharts = {{ \Illuminate\Support\Js::from($charts) }};
        window.dashboardDataUrl = {{ \Illuminate\Support\Js::from(route('dashboard.data')) }};
    </script>
@endsection
