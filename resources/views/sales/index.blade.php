@extends('layouts.app')

@section('title', 'Sales')
@section('page-heading', 'Sales')

@section('content')
    <section class="mb-6 flex flex-col gap-4 xl:flex-row xl:items-end xl:justify-between">
        <div>
            <p class="text-sm font-semibold text-[#005EB8]">Kinerja pendapatan · {{ $filters['tahun'] }}</p>
            <h2 class="mt-1 text-2xl font-bold tracking-tight text-slate-900">Sales Performance</h2>
            <p class="mt-1 max-w-2xl text-sm text-slate-600">
                As Is adalah realisasi tercatat; Most Likely menambahkan BAA Open; Optimism menambahkan BAA dan SO Open. Recurring ditampilkan terpisah.
            </p>
        </div>
        <a href="{{ route('reports.export', request()->query()) }}" class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
            Export CSV
        </a>
    </section>

    <form method="GET" action="{{ route('sales.index') }}" class="panel mb-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-6">
        <label class="text-xs font-semibold text-slate-600">Tahun
            <select name="tahun" class="filter-select">
                @foreach($years as $year)
                    <option value="{{ $year }}" @selected($filters['tahun'] === (int) $year)>{{ $year }}</option>
                @endforeach
            </select>
        </label>
        <label class="text-xs font-semibold text-slate-600">Periode
            <select name="frekuensi" class="filter-select">
                <option value="bulanan" @selected($filters['frekuensi'] === 'bulanan')>Bulanan</option>
                <option value="mingguan" @selected($filters['frekuensi'] === 'mingguan')>Mingguan</option>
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
                <option value="SEMUA" @selected($filters['segmen'] === 'SEMUA')>Semua segmen</option>
                <option value="PLN" @selected($filters['segmen'] === 'PLN')>PLN</option>
                <option value="PUBLIK" @selected($filters['segmen'] === 'PUBLIK')>Publik</option>
            </select>
        </label>
        <label class="text-xs font-semibold text-slate-600">Filter sales
            <select name="sales" class="filter-select">
                <option value="">Semua Sales ({{ count($salesOptions) }})</option>
                @foreach($salesOptions as $name)
                    <option value="{{ $name }}" @selected($filters['sales'] === $name)>{{ $name }}</option>
                @endforeach
            </select>
        </label>
        <div class="sm:col-span-2 lg:col-span-6">
            <button class="rounded-xl bg-[#005EB8] px-5 py-2.5 text-sm font-semibold text-white hover:bg-[#004b93]">Terapkan filter</button>
        </div>
    </form>

    <div class="grid gap-5 xl:grid-cols-[minmax(0,1.8fr)_minmax(300px,1fr)]">
        <section class="panel min-w-0">
            <div class="mb-4">
                <h3 class="font-semibold text-slate-900">Skenario pendapatan sales</h3>
                <p class="mt-1 text-sm text-slate-600">Nilai dalam rupiah; pemeringkatan Top 5 selalu memakai Optimism.</p>
            </div>
            <div class="grid h-72 place-items-center">
                <canvas id="salesScenarioChart" aria-label="Grafik skenario pendapatan per sales" role="img"></canvas>
            </div>
            <script>
                window.salesScenarioChart = @json($chart);
            </script>
        </section>

        <section class="panel">
            <div class="flex items-center justify-between">
                <h3 class="font-semibold text-slate-900">Top 5 Sales</h3>
                <span class="rounded-full bg-amber-100 px-2.5 py-1 text-xs font-bold text-amber-800">OPTIMISM</span>
            </div>
            <p class="mt-1 text-xs text-slate-600">Ranking berdasarkan Realisasi + BAA Open + SO Open, tanpa recurring.</p>
            <ol class="mt-4 space-y-3">
                @foreach($topSales as $row)
                    <li class="flex items-center gap-3 rounded-xl bg-slate-50 p-3">
                        <span class="grid size-8 shrink-0 place-items-center rounded-full bg-blue-100 text-sm font-bold text-blue-800">{{ $row['peringkat'] }}</span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-sm font-semibold text-slate-900">{{ $row['nama_sales'] }}</span>
                            <span class="block text-xs text-slate-600">As Is {{ \App\Support\Currency::format($row['as_is']) }}</span>
                        </span>
                        <span class="text-right text-sm font-bold text-slate-900">{{ \App\Support\Currency::format($row['optimism']) }}</span>
                    </li>
                @endforeach
            </ol>
        </section>
    </div>

    <section class="panel mt-5 overflow-hidden">
        <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h3 class="font-semibold text-slate-900">Rekapitulasi {{ $filters['sales'] ?? '17 Sales' }}</h3>
                <p class="mt-1 text-sm text-slate-600">As Is = realisasi; recurring dilaporkan sebagai nilai terpisah dan tidak masuk ke skenario.</p>
            </div>
            <label class="block text-sm font-medium text-slate-700">
                Cari sales
                <input id="sales-table-search" type="search" autocomplete="off" placeholder="Nama atau nilai..." class="mt-1.5 w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 focus:border-[#005EB8] focus:ring-2 focus:ring-[#005EB8]/15 sm:w-64">
            </label>
        </div>
        <p id="sales-table-count" class="mb-2 text-xs text-slate-500" aria-live="polite">{{ count($rows) }} sales ditampilkan</p>
        <div class="overflow-x-auto">
            <table id="sales-table" class="data-table min-w-[1250px]" data-sales-table>
                <thead>
                    <tr>
                        @foreach([
                            'rank' => 'Rank',
                            'name' => 'Nama Sales',
                            'realisasi' => 'Realisasi',
                            'recurring' => 'Recurring',
                            'baa_open' => 'BAA Open',
                            'so_open' => 'SO Open',
                            'as_is' => 'As Is',
                            'most_likely' => 'Most Likely',
                            'optimism' => 'Optimism',
                            'kontribusi' => '% Kontribusi',
                        ] as $sortKey => $label)
                            <th scope="col" aria-sort="{{ $sortKey === 'optimism' ? 'descending' : 'none' }}">
                                <button type="button" class="inline-flex items-center gap-1 whitespace-nowrap text-left transition hover:text-[#005EB8]" data-sales-sort="{{ $sortKey }}">
                                    {{ $label }}
                                    <span data-sort-indicator aria-hidden="true">{{ $sortKey === 'optimism' ? '↓' : '↕' }}</span>
                                </button>
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach($rows as $row)
                        <tr data-sales-row>
                            <td data-sort-key="rank" data-sort-value="{{ $row['peringkat'] }}">{{ $row['peringkat'] }}</td>
                            <td data-sort-key="name" data-sort-value="{{ $row['nama_sales'] }}" class="whitespace-nowrap font-medium text-slate-900">{{ $row['nama_sales'] }}</td>
                            <td data-sort-key="realisasi" data-sort-value="{{ $row['realisasi'] }}">{{ \App\Support\Currency::format($row['realisasi']) }}</td>
                            <td data-sort-key="recurring" data-sort-value="{{ $row['recurring'] }}">{{ \App\Support\Currency::format($row['recurring']) }}</td>
                            <td data-sort-key="baa_open" data-sort-value="{{ $row['baa_open'] }}">{{ \App\Support\Currency::format($row['baa_open']) }}</td>
                            <td data-sort-key="so_open" data-sort-value="{{ $row['so_open'] }}">{{ \App\Support\Currency::format($row['so_open']) }}</td>
                            <td data-sort-key="as_is" data-sort-value="{{ $row['as_is'] }}">{{ \App\Support\Currency::format($row['as_is']) }}</td>
                            <td data-sort-key="most_likely" data-sort-value="{{ $row['most_likely'] }}">{{ \App\Support\Currency::format($row['most_likely']) }}</td>
                            <td data-sort-key="optimism" data-sort-value="{{ $row['optimism'] }}" class="font-semibold text-blue-800">{{ \App\Support\Currency::format($row['optimism']) }}</td>
                            <td data-sort-key="kontribusi" data-sort-value="{{ $row['kontribusi'] }}">{{ number_format((float) $row['kontribusi'], 2, ',', '.') }}%</td>
                        </tr>
                    @endforeach
                    <tr data-sales-empty @if(count($rows) > 0) hidden @endif>
                        <td colspan="10" class="py-8 text-center text-slate-600">Belum ada data pada filter ini.</td>
                    </tr>
                </tbody>
                <tfoot>
                    <tr class="bg-slate-50 font-bold text-slate-900">
                        <td colspan="2">TOTAL FILTER</td>
                        @foreach(['realisasi', 'recurring', 'baa_open', 'so_open', 'as_is', 'most_likely', 'optimism'] as $field)
                            <td>{{ \App\Support\Currency::format($totals[$field]) }}</td>
                        @endforeach
                        <td>—</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </section>
@endsection
