@extends('layouts.app')

@section('title', 'Sales')
@section('breadcrumb', 'Sales')
@section('page-heading', 'Sales')

@section('content')
    <x-filter-periode :period-label="'Tahun '.$filters['tahun'].' · '.ucfirst($filters['frekuensi'])" :export-query="request()->query()" :latest-import="$latestImport ?? null">
        <form method="GET" action="{{ route('sales.index') }}" class="flex flex-wrap items-end gap-3">
            <div>
                <label class="field-label" for="s-tahun">Tahun</label>
                <select id="s-tahun" name="tahun" class="select w-28">
                    @foreach($years as $year)
                        <option value="{{ $year }}" @selected($filters['tahun'] === (int) $year)>{{ $year }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="field-label" for="s-frekuensi">Periode</label>
                <select id="s-frekuensi" name="frekuensi" class="select w-32">
                    <option value="bulanan" @selected($filters['frekuensi'] === 'bulanan')>Bulanan</option>
                    <option value="mingguan" @selected($filters['frekuensi'] === 'mingguan')>Mingguan</option>
                    <option value="tahunan" @selected($filters['frekuensi'] === 'tahunan')>Tahunan</option>
                </select>
            </div>
            <div>
                <label class="field-label" for="s-bulan">Bulan</label>
                <select id="s-bulan" name="bulan" class="select w-36">
                    <option value="">Semua bulan</option>
                    @foreach($months as $number => $month)
                        <option value="{{ $number }}" @selected($filters['bulan'] === $number)>{{ $month }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="field-label" for="s-minggu">Minggu</label>
                <select id="s-minggu" name="minggu" class="select w-32">
                    <option value="">Semua minggu</option>
                    @foreach(range(1, 53) as $week)
                        <option value="{{ $week }}" @selected($filters['minggu'] === $week)>Minggu {{ $week }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="field-label" for="s-segmen">Segmen</label>
                <select id="s-segmen" name="segmen" class="select w-36">
                    <option value="SEMUA" @selected($filters['segmen'] === 'SEMUA')>Semua Segmen</option>
                    <option value="PLN" @selected($filters['segmen'] === 'PLN')>PLN</option>
                    <option value="PUBLIK" @selected($filters['segmen'] === 'PUBLIK')>Publik</option>
                </select>
            </div>
            <div>
                <label class="field-label" for="s-sales">Filter Sales</label>
                <select id="s-sales" name="sales" class="select w-52">
                    <option value="">Semua Sales ({{ count($salesOptions) }})</option>
                    @foreach($salesOptions as $name)
                        <option value="{{ $name }}" @selected($filters['sales'] === $name)>{{ $name }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn btn-primary">
                <x-icon name="filter" class="size-4" />
                Terapkan Filter
            </button>
        </form>
    </x-filter-periode>

    <section class="flex flex-col gap-1">
        <h2 class="text-xl font-extrabold text-ink">Sales Performance</h2>
        <p class="text-sm text-muted">As Is adalah realisasi tercatat; Most Likely menambahkan BAA Open; Optimism menambahkan BAA dan SO Open. Recurring dilaporkan terpisah.</p>
    </section>

    <div class="grid grid-cols-1 gap-5 xl:grid-cols-12">
        <section class="card min-w-0 xl:col-span-8">
            <div class="card-header">
                <div>
                    <h3 class="card-title">Skenario Pendapatan Sales</h3>
                    <p class="card-sub">Perbandingan As Is, Most Likely, dan Optimism dalam Miliar Rp</p>
                </div>
            </div>
            <div class="p-5">
                <div class="relative h-80">
                    <canvas id="salesScenarioChart" aria-label="Grafik skenario pendapatan per sales" role="img"></canvas>
                </div>
            </div>
            <script>
                window.salesScenarioChart = {{ \Illuminate\Support\Js::from($chart) }};
            </script>
        </section>

        <section class="card flex flex-col xl:col-span-4">
            <div class="border-b border-line px-5 py-4">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="card-title flex items-center gap-2">
                        <span class="text-amber-500"><x-icon name="trophy" class="size-4" /></span>
                        Top 5 Sales
                    </h3>
                    <span class="badge badge-brand"><x-icon name="lock" class="size-3" />Optimism</span>
                </div>
                <p class="mt-2 flex items-start gap-1.5 rounded-lg bg-ice px-2.5 py-2 text-[11px] font-medium text-brand-700">
                    <x-icon name="info" class="mt-px size-3.5 shrink-0" />
                    Urutan ranking selalu dihitung berdasarkan skenario Optimism
                </p>
            </div>
            @php
                $maxOpt = collect($topSales)->max(static fn (array $r): float => (float) $r['optimism']) ?? 0;
                $rankCls = ['bg-brand-700 text-white', 'bg-brand-900 text-white', 'bg-soft text-brand-700', 'bg-ice text-muted', 'bg-ice text-muted'];
            @endphp
            <ol class="flex-1 divide-y divide-line px-5 py-2">
                @foreach($topSales as $row)
                    @php
                        $parts = preg_split('/\s+/', trim($row['nama_sales']), -1, PREG_SPLIT_NO_EMPTY) ?: [];
                        $initials = collect(array_slice($parts, 0, 2))->map(static fn (string $p): string => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
                        $width = $maxOpt > 0 ? min(100, max(0, (float) $row['optimism'] / $maxOpt * 100)) : 0;
                    @endphp
                    <li class="flex items-center gap-3 py-3">
                        <span class="grid size-7 shrink-0 place-items-center rounded-lg text-xs font-bold {{ $rankCls[$loop->index] ?? 'bg-ice text-muted' }}">{{ $row['peringkat'] }}</span>
                        <span class="grid size-9 shrink-0 place-items-center rounded-full bg-soft text-[11px] font-bold text-brand-700">{{ $initials }}</span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold text-ink">{{ $row['nama_sales'] }}</p>
                            <div class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-ice">
                                <div class="h-full rounded-full bg-gradient-to-r from-brand to-[#4DBFD0]" style="width: {{ number_format($width, 2, '.', '') }}%"></div>
                            </div>
                        </div>
                        <div class="num shrink-0 text-right">
                            <p class="text-sm font-bold text-ink" title="{{ \App\Support\Currency::format($row['optimism']) }}">{{ \App\Support\Currency::formatShort($row['optimism']) }}</p>
                            <p class="text-[10px] text-muted">As Is {{ \App\Support\Currency::formatShort($row['as_is']) }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
        </section>
    </div>

    {{-- Detail Data Penjualan Table --}}
    <section class="card overflow-hidden" id="sales-table-card">
        <div class="card-header">
            <div>
                <h3 class="card-title">Detail Data Penjualan · {{ $filters['sales'] ?? count($rows).' Sales' }}</h3>
                <p class="card-sub">As Is = realisasi tercatat; recurring dilaporkan terpisah dan tidak masuk ke skenario.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="badge badge-neutral">Most Likely = As Is + BAA Open</span>
                <span class="badge badge-neutral">Optimism = Most Likely + SO Open</span>
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line bg-ice/40 px-5 py-3">
            <label class="relative w-full sm:w-72">
                <span class="sr-only">Cari sales</span>
                <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-muted">
                    <x-icon name="search" class="size-4" />
                </span>
                <input id="sales-table-search" type="search" autocomplete="off" placeholder="Cari nama sales atau nilai..." class="input h-9 pl-9 text-xs">
            </label>
            <p id="sales-table-count" class="text-xs font-medium text-muted" aria-live="polite">{{ count($rows) }} sales ditampilkan</p>
        </div>

        <div class="scrollbar-thin overflow-x-auto">
            <table id="sales-table" class="table-base min-w-[1260px]" data-sales-table>
                <thead>
                    <tr>
                        @foreach([
                            'rank' => ['Rank', ''],
                            'name' => ['Nama Sales', ''],
                            'realisasi' => ['Realisasi (As Is)', 'text-right'],
                            'recurring' => ['Recurring', 'text-right'],
                            'baa_open' => ['BAA Open', 'text-right'],
                            'so_open' => ['SO Open', 'text-right'],
                            'most_likely' => ['Most Likely', 'text-right'],
                            'optimism' => ['Optimism', 'text-right'],
                            'kontribusi' => ['% Kontribusi', 'text-right'],
                        ] as $sortKey => [$label, $align])
                            <th scope="col" class="{{ $align }}" aria-sort="{{ $sortKey === 'optimism' ? 'descending' : 'none' }}">
                                <button type="button" class="inline-flex items-center gap-1 whitespace-nowrap hover:text-brand-700" data-sales-sort="{{ $sortKey }}">
                                    {{ $label }}
                                    <span data-sort-indicator aria-hidden="true">{{ $sortKey === 'optimism' ? '↓' : '↕' }}</span>
                                </button>
                            </th>
                        @endforeach
                        <th class="text-center" data-print-hide>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($rows as $row)
                        @php
                            $parts = preg_split('/\s+/', trim($row['nama_sales']), -1, PREG_SPLIT_NO_EMPTY) ?: [];
                            $initials = collect(array_slice($parts, 0, 2))->map(static fn (string $p): string => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
                        @endphp
                        <tr data-sales-row>
                            <td data-sort-key="rank" data-sort-value="{{ $row['peringkat'] }}" class="num font-semibold text-muted">{{ $row['peringkat'] }}</td>
                            <td data-sort-key="name" data-sort-value="{{ $row['nama_sales'] }}" class="whitespace-nowrap">
                                <div class="flex items-center gap-3">
                                    <span class="grid size-8 shrink-0 place-items-center rounded-full bg-soft text-[11px] font-bold text-brand-700">{{ $initials }}</span>
                                    <span class="font-semibold text-ink">{{ $row['nama_sales'] }}</span>
                                </div>
                            </td>
                            <td data-sort-key="realisasi" data-sort-value="{{ $row['realisasi'] }}" class="num text-right" title="{{ \App\Support\Currency::format($row['realisasi']) }}">{{ \App\Support\Currency::format($row['realisasi']) }}</td>
                            <td data-sort-key="recurring" data-sort-value="{{ $row['recurring'] }}" class="num text-right text-muted" title="{{ \App\Support\Currency::format($row['recurring']) }}">{{ \App\Support\Currency::format($row['recurring']) }}</td>
                            <td data-sort-key="baa_open" data-sort-value="{{ $row['baa_open'] }}" class="num text-right" title="{{ \App\Support\Currency::format($row['baa_open']) }}">{{ \App\Support\Currency::format($row['baa_open']) }}</td>
                            <td data-sort-key="so_open" data-sort-value="{{ $row['so_open'] }}" class="num text-right" title="{{ \App\Support\Currency::format($row['so_open']) }}">{{ \App\Support\Currency::format($row['so_open']) }}</td>
                            <td data-sort-key="most_likely" data-sort-value="{{ $row['most_likely'] }}" class="num text-right" title="{{ \App\Support\Currency::format($row['most_likely']) }}">{{ \App\Support\Currency::format($row['most_likely']) }}</td>
                            <td data-sort-key="optimism" data-sort-value="{{ $row['optimism'] }}" class="num text-right font-bold text-brand-700" title="{{ \App\Support\Currency::format($row['optimism']) }}">{{ \App\Support\Currency::format($row['optimism']) }}</td>
                            <td data-sort-key="kontribusi" data-sort-value="{{ $row['kontribusi'] }}" class="num text-right">{{ number_format((float) $row['kontribusi'], 2, ',', '.') }}%</td>
                            <td class="text-center" data-print-hide>
                                <button type="button" class="btn btn-outline btn-sm" data-sales-detail="{{ json_encode($row) }}">
                                    <x-icon name="eye" class="size-3.5" />
                                    Detail
                                </button>
                            </td>
                        </tr>
                    @endforeach
                    <tr data-sales-empty @if(count($rows) > 0) hidden @endif>
                        <td colspan="10" class="py-8 text-center text-muted">Belum ada data pada filter ini.</td>
                    </tr>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="2">TOTAL FILTER</td>
                        @foreach(['realisasi', 'recurring', 'baa_open', 'so_open', 'most_likely', 'optimism'] as $field)
                            <td class="num text-right">{{ \App\Support\Currency::format($totals[$field]) }}</td>
                        @endforeach
                        <td class="text-right">—</td>
                        <td data-print-hide></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </section>
@endsection
