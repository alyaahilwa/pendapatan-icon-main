@extends('layouts.app')

@section('title', 'Performa Sales')
@section('page-heading', 'Performa Sales')

@section('content')
    <section class="mb-6 flex flex-col gap-4 xl:flex-row xl:items-end xl:justify-between">
        <div>
            <p class="text-sm font-semibold text-blue-700">SBU Regional Sumbagsel · {{ $filters['tahun'] }}</p>
            <h2 class="mt-1 text-2xl font-bold tracking-tight text-slate-900">Ringkasan Performa Sales</h2>
            <p class="mt-1 max-w-2xl text-sm text-slate-600">
                Realisasi tercatat, recurring pendapatan, BAA Open, dan SO Open untuk {{ $periodLabel }}.
                Prognosa s.d. Des {{ $filters['tahun'] }} = As Is pendapatan + pipeline.
            </p>
        </div>
        <a href="{{ route('reports.export', request()->query()) }}" class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
            Export CSV
        </a>
    </section>

    <form method="GET" action="{{ route('performance.index') }}" class="panel mb-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
        <label class="text-xs font-semibold text-slate-600">Tahun
            <select name="tahun" class="filter-select">
                @foreach($years as $year)
                    <option value="{{ $year }}" @selected($filters['tahun'] === (int) $year)>{{ $year }}</option>
                @endforeach
            </select>
        </label>
        <label class="text-xs font-semibold text-slate-600">Periode
            <select name="frekuensi" class="filter-select">
                <option value="mingguan" @selected($filters['frekuensi'] === 'mingguan')>Mingguan</option>
                <option value="bulanan" @selected($filters['frekuensi'] === 'bulanan')>Bulanan</option>
                <option value="tahunan" @selected($filters['frekuensi'] === 'tahunan')>Tahunan</option>
            </select>
        </label>
        <label class="text-xs font-semibold text-slate-600">Bulan
            <select name="bulan" class="filter-select">
                <option value="">Semua bulan</option>
                @foreach($months as $number => $month)
                    <option value="{{ $number }}" @selected($filters['bulan'] === $number)>{{ $month }}</option>
                @endforeach
            </select>
        </label>
        <label class="text-xs font-semibold text-slate-600">Minggu
            <select name="minggu" class="filter-select">
                <option value="">Semua minggu</option>
                @foreach(range(1, 53) as $week)
                    <option value="{{ $week }}" @selected($filters['minggu'] === $week)>Minggu {{ $week }}</option>
                @endforeach
            </select>
        </label>
        <label class="text-xs font-semibold text-slate-600">Segmen
            <select name="segmen" class="filter-select">
                <option value="SEMUA" @selected($filters['segmen'] === 'SEMUA')>Semua Segmen</option>
                <option value="PLN" @selected($filters['segmen'] === 'PLN')>PLN</option>
                <option value="PUBLIK" @selected($filters['segmen'] === 'PUBLIK')>Publik</option>
            </select>
        </label>
        <div class="sm:col-span-2 lg:col-span-5">
            <button class="rounded-xl bg-blue-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-800">Terapkan Filter</button>
        </div>
    </form>

    <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4" aria-label="Ringkasan performa sales">
        @foreach([
            ['Realisasi', $totals['realisasi']],
            ['Recurring', $totals['recurring']],
            ['BAA Open', $totals['baa_open']],
            ['SO Open', $totals['so_open']],
        ] as [$label, $value])
            <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-600">{{ $label }}</p>
                <p class="mt-2 break-words text-lg font-bold text-slate-900">{{ \App\Support\Currency::format($value) }}</p>
            </article>
        @endforeach
    </section>

    <section class="mt-5 grid gap-5 xl:grid-cols-[minmax(0,1.7fr)_minmax(300px,1fr)]">
        <article class="panel min-w-0">
            <div class="mb-4">
                <h3 class="font-semibold text-slate-900">Prognosa s.d. Des {{ $filters['tahun'] }}</h3>
                <p class="mt-1 text-sm text-slate-600">Chart membedakan realisasi dan As Is pendapatan yang memasukkan recurring.</p>
            </div>
            @if($topSales->isEmpty())
                <p class="rounded-xl bg-slate-50 px-4 py-8 text-center text-sm text-slate-600">Belum ada data sales pada filter ini.</p>
            @else
                <div class="h-80">
                    <canvas id="salesScenarioChart" aria-label="Grafik realisasi, recurring dan prognosa sales" role="img"></canvas>
                </div>
                <script>
                    window.salesScenarioChart = {{ \Illuminate\Support\Js::from($chart) }};
                </script>
            @endif
        </article>

        <article class="panel">
            <div class="flex items-center justify-between">
                <h3 class="font-semibold text-slate-900">Top 5 Sales</h3>
                <span class="rounded-full bg-blue-100 px-2.5 py-1 text-xs font-bold text-blue-800">PROGNOSA</span>
            </div>
            <ol class="mt-4 space-y-3">
                @forelse($topSales as $row)
                    <li class="flex items-center gap-3 rounded-xl bg-slate-50 p-3">
                        <span class="grid size-8 shrink-0 place-items-center rounded-full bg-blue-100 text-sm font-bold text-blue-800">{{ $loop->iteration }}</span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-sm font-semibold text-slate-900">{{ $row['nama_sales'] }}</span>
                            <span class="block text-xs text-slate-600">As Is pendapatan {{ \App\Support\Currency::format($row['as_is']) }}</span>
                        </span>
                        <span class="text-right text-sm font-bold text-slate-900">{{ \App\Support\Currency::format($row['prognosa']) }}</span>
                    </li>
                @empty
                    <li class="rounded-xl bg-slate-50 px-4 py-8 text-center text-sm text-slate-600">Belum ada data sales pada filter ini.</li>
                @endforelse
            </ol>
            <a href="{{ route('sales.index') }}" class="mt-4 inline-flex text-sm font-semibold text-blue-700 hover:text-blue-900">Lihat seluruh sales ↗</a>
        </article>
    </section>

    <section class="panel mt-5 overflow-hidden">
        <div class="mb-4">
            <h3 class="font-semibold text-slate-900">Rekapitulasi Sales</h3>
            <p class="mt-1 text-sm text-slate-600">As Is pendapatan = realisasi + recurring; prognosa menambahkan BAA dan SO Open.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="data-table min-w-[1050px]">
                <thead>
                    <tr><th>Rank</th><th>Nama Sales</th><th>Realisasi</th><th>Recurring</th><th>BAA Open</th><th>SO Open</th><th>As Is Pendapatan</th><th>Prognosa</th></tr>
                </thead>
                <tbody>
                    @forelse($rows as $row)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td class="whitespace-nowrap font-medium text-slate-900">{{ $row['nama_sales'] }}</td>
                            <td>{{ \App\Support\Currency::format($row['realisasi']) }}</td>
                            <td>{{ \App\Support\Currency::format($row['recurring']) }}</td>
                            <td>{{ \App\Support\Currency::format($row['baa_open']) }}</td>
                            <td>{{ \App\Support\Currency::format($row['so_open']) }}</td>
                            <td>{{ \App\Support\Currency::format($row['as_is']) }}</td>
                            <td class="font-semibold text-blue-800">{{ \App\Support\Currency::format($row['prognosa']) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="py-8 text-center text-slate-600">Belum ada data sales pada filter ini.</td></tr>
                    @endforelse
                </tbody>
                @if($rows->isNotEmpty())
                    <tfoot>
                        <tr class="bg-slate-50 font-bold text-slate-900">
                            <td colspan="2">TOTAL FILTER</td>
                            @foreach(['realisasi', 'recurring', 'baa_open', 'so_open', 'as_is', 'prognosa'] as $field)
                                <td>{{ \App\Support\Currency::format($totals[$field]) }}</td>
                            @endforeach
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </section>
@endsection
