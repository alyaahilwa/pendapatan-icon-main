@extends('layouts.app')

@section('title', 'Performa Sales')
@section('breadcrumb', 'Performa Sales')
@section('page-heading', 'Performa Sales')

@section('content')
    <x-filter-periode :period-label="$periodLabel.' · '.$filters['tahun']" :export-query="request()->query()" :latest-import="$latestImport ?? null">
        <form method="GET" action="{{ route('performance.index') }}" class="flex flex-wrap items-end gap-3">
            <div>
                <label class="field-label" for="ps-tahun">Tahun</label>
                <select id="ps-tahun" name="tahun" class="select w-28">
                    @foreach($years as $year)
                        <option value="{{ $year }}" @selected($filters['tahun'] === (int) $year)>{{ $year }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="field-label" for="ps-frekuensi">Periode</label>
                <select id="ps-frekuensi" name="frekuensi" class="select w-36">
                    <option value="mingguan" @selected($filters['frekuensi'] === 'mingguan')>Mingguan</option>
                    <option value="bulanan" @selected($filters['frekuensi'] === 'bulanan')>Bulanan</option>
                    <option value="tahunan" @selected($filters['frekuensi'] === 'tahunan')>Tahunan</option>
                </select>
            </div>
            <div>
                <label class="field-label" for="ps-bulan">Bulan</label>
                <select id="ps-bulan" name="bulan" class="select w-40">
                    <option value="">Semua bulan</option>
                    @foreach($months as $number => $month)
                        <option value="{{ $number }}" @selected($filters['bulan'] === $number)>{{ $month }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="field-label" for="ps-minggu">Minggu</label>
                <select id="ps-minggu" name="minggu" class="select w-36">
                    <option value="">Semua minggu</option>
                    @foreach(range(1, 53) as $week)
                        <option value="{{ $week }}" @selected($filters['minggu'] === $week)>Minggu {{ $week }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="field-label" for="ps-segmen">Segmen</label>
                <select id="ps-segmen" name="segmen" class="select w-36">
                    <option value="SEMUA" @selected($filters['segmen'] === 'SEMUA')>Semua Segmen</option>
                    <option value="PLN" @selected($filters['segmen'] === 'PLN')>PLN</option>
                    <option value="PUBLIK" @selected($filters['segmen'] === 'PUBLIK')>Publik</option>
                </select>
            </div>
            <button type="submit" class="btn btn-primary">
                <x-icon name="filter" class="size-4" />
                Terapkan Filter
            </button>
        </form>
    </x-filter-periode>

    <section class="flex flex-col gap-1">
        <h2 class="text-xl font-extrabold text-ink">Ringkasan Performa Sales</h2>
        <p class="text-sm text-muted">
            Realisasi tercatat, recurring pendapatan, BAA Open, dan SO Open untuk {{ $periodLabel }}. Prognosa s.d. Des {{ $filters['tahun'] }} = As Is pendapatan + pipeline.
        </p>
    </section>

    <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Ringkasan performa sales">
        <x-kpi-card label="Realisasi" :value="\App\Support\Currency::format($totals['realisasi'])" icon="wallet" tone="emerald" badge="real" />
        <x-kpi-card label="Recurring" :value="\App\Support\Currency::format($totals['recurring'])" icon="refresh-cw" tone="sky" badge="estimasi" />
        <x-kpi-card label="BAA Open" :value="\App\Support\Currency::format($totals['baa_open'])" icon="file-check" tone="brand" badge="pipeline" />
        <x-kpi-card label="SO Open" :value="\App\Support\Currency::format($totals['so_open'])" icon="trending-up" tone="amber" badge="proj" />
    </section>

    <section class="grid grid-cols-1 gap-5 xl:grid-cols-12">
        <article class="card min-w-0 xl:col-span-8">
            <div class="card-header">
                <div>
                    <h3 class="card-title">Prognosa s.d. Des {{ $filters['tahun'] }}</h3>
                    <p class="card-sub">Chart membedakan realisasi dan As Is pendapatan yang memasukkan recurring.</p>
                </div>
            </div>
            <div class="p-5">
                @if($topSales->isEmpty())
                    <p class="rounded-xl bg-ice/60 px-4 py-8 text-center text-sm text-muted">Belum ada data sales pada filter ini.</p>
                @else
                    <div class="h-80">
                        <canvas id="salesScenarioChart" aria-label="Grafik realisasi, recurring dan prognosa sales" role="img"></canvas>
                    </div>
                    <script>
                        window.salesScenarioChart = {{ \Illuminate\Support\Js::from($chart) }};
                    </script>
                @endif
            </div>
        </article>

        <article class="card flex flex-col xl:col-span-4">
            <div class="card-header">
                <h3 class="card-title flex items-center gap-2">
                    <span class="text-amber-500"><x-icon name="trophy" class="size-4" /></span>
                    Top 5 Sales
                </h3>
                <span class="badge badge-brand">PROGNOSA</span>
            </div>
            <ol class="flex-1 divide-y divide-line px-5 py-2">
                @forelse($topSales as $row)
                    <li class="flex items-center gap-3 py-3">
                        <span class="grid size-7 shrink-0 place-items-center rounded-lg bg-brand-700 text-xs font-bold text-white">{{ $loop->iteration }}</span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-sm font-semibold text-ink">{{ $row['nama_sales'] }}</span>
                            <span class="block text-xs text-muted">As Is pendapatan {{ \App\Support\Currency::format($row['as_is']) }}</span>
                        </span>
                        <span class="num text-right text-sm font-bold text-ink">{{ \App\Support\Currency::format($row['prognosa']) }}</span>
                    </li>
                @empty
                    <li class="py-8 text-center text-sm text-muted">Belum ada data sales pada filter ini.</li>
                @endforelse
            </ol>
            <div class="border-t border-line px-5 py-3">
                <a href="{{ route('sales.index') }}" class="btn btn-ghost btn-sm w-full text-brand-700">Lihat seluruh sales <x-icon name="arrow-up-right" class="size-3.5" /></a>
            </div>
        </article>
    </section>

    <section class="card overflow-hidden">
        <div class="card-header">
            <div>
                <h3 class="card-title">Rekapitulasi Sales</h3>
                <p class="card-sub">As Is pendapatan = realisasi + recurring; prognosa menambahkan BAA dan SO Open.</p>
            </div>
        </div>
        <div class="scrollbar-thin overflow-x-auto">
            <table class="table-base min-w-[1050px]">
                <thead>
                    <tr>
                        <th>Rank</th>
                        <th>Nama Sales</th>
                        <th class="text-right">Realisasi</th>
                        <th class="text-right">Recurring</th>
                        <th class="text-right">BAA Open</th>
                        <th class="text-right">SO Open</th>
                        <th class="text-right">As Is Pendapatan</th>
                        <th class="text-right">Prognosa</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $row)
                        <tr>
                            <td class="num text-muted">{{ $loop->iteration }}</td>
                            <td class="whitespace-nowrap font-semibold text-ink">{{ $row['nama_sales'] }}</td>
                            <td class="num text-right">{{ \App\Support\Currency::format($row['realisasi']) }}</td>
                            <td class="num text-right">{{ \App\Support\Currency::format($row['recurring']) }}</td>
                            <td class="num text-right">{{ \App\Support\Currency::format($row['baa_open']) }}</td>
                            <td class="num text-right">{{ \App\Support\Currency::format($row['so_open']) }}</td>
                            <td class="num text-right">{{ \App\Support\Currency::format($row['as_is']) }}</td>
                            <td class="num text-right font-bold text-brand-700">{{ \App\Support\Currency::format($row['prognosa']) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="py-8 text-center text-muted">Belum ada data sales pada filter ini.</td></tr>
                    @endforelse
                </tbody>
                @if($rows->isNotEmpty())
                    <tfoot>
                        <tr>
                            <td colspan="2">TOTAL FILTER</td>
                            @foreach(['realisasi', 'recurring', 'baa_open', 'so_open', 'as_is', 'prognosa'] as $field)
                                <td class="num text-right">{{ \App\Support\Currency::format($totals[$field]) }}</td>
                            @endforeach
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </section>
@endsection
