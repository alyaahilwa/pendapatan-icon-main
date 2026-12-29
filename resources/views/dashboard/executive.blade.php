@extends('layouts.app')

@section('title', 'Realisasi & Prognosa Pendapatan Gabungan')
@section('page-heading', 'Ringkasan Pendapatan')

@section('content')
    <div
        id="revenue-dashboard"
        class="space-y-5"
        data-api-url="{{ $summaryUrl }}"
        aria-busy="false"
    >
        <x-dashboard.header
            :year="$summary['year']"
            :years="$years"
            :total-prognosis="$summary['total']['prognosis']"
        />

        <div id="revenue-loading" class="hidden space-y-5" aria-hidden="true">
            <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                @foreach(range(1, 6) as $card)
                    <div class="h-28 animate-pulse rounded-xl border border-[#D0E1F9] bg-white p-5">
                        <div class="h-3 w-2/5 rounded bg-[#E7EFF8]"></div>
                        <div class="mt-5 h-6 w-3/5 rounded bg-[#E7EFF8]"></div>
                    </div>
                @endforeach
            </div>
            <div class="grid gap-4 xl:grid-cols-2">
                @foreach(range(1, 2) as $card)
                    <div class="h-64 animate-pulse rounded-xl border border-[#D0E1F9] bg-white"></div>
                @endforeach
            </div>
        </div>

        <p id="revenue-error" role="alert" class="hidden rounded-xl border border-[#D0E1F9] bg-white px-4 py-3 text-sm text-[#003A70]"></p>

        <div id="revenue-content" class="space-y-5">
            @php
                $projectionYear = $summary['year'] + 1;
                $targetPublik = $summary['summary_cards']['target_publik'];
                $targetPln = $summary['summary_cards']['target_pln'];
                $targetGabungan = $summary['summary_cards']['target_gabungan'];
                $cards = [
                    'target_gabungan' => [
                        'label' => 'TARGET GABUNGAN '.$summary['year'].' (RP)',
                        'value' => $targetGabungan,
                        'value_title' => \App\Support\Currency::format($targetGabungan),
                        'description' => 'Publik '.\App\Support\Currency::formatShort($targetPublik).' + PLN '.\App\Support\Currency::formatShort($targetPln),
                        'description_title' => 'Publik '.\App\Support\Currency::format($targetPublik).' + PLN '.\App\Support\Currency::format($targetPln),
                        'icon' => 'target',
                    ],
                    'as_is' => ['label' => 'AS IS JAN–DES '.$summary['year'].' (RP)', 'value' => $summary['summary_cards']['as_is'], 'description' => 'Gabungan realisasi dan recurring PLN + Publik.', 'icon' => 'calendar'],
                    'prognosis' => ['label' => 'PROGNOSA PENDAPATAN '.$summary['year'].' (RP)', 'value' => $summary['summary_cards']['prognosis'], 'description' => 'Gabungan PLN + Publik, termasuk BAA dan SO Open.', 'icon' => 'forecast'],
                    'estimasi_co_2027' => ['label' => 'ESTIMASI CO '.$projectionYear.' / SETAHUN (RP)', 'value' => $summary['summary_cards']['estimasi_co_2027'], 'description' => 'Run-rate recurring PLN + Publik × 12 × retensi CO.', 'icon' => 'contract'],
                    'potensi_nr_publik_2027' => ['label' => 'POTENSI NR PUBLIK '.$projectionYear.' (RP)', 'value' => $summary['summary_cards']['potensi_nr_publik_2027'], 'description' => 'Estimasi revenue 2027 × probabilitas NR.', 'icon' => 'potential'],
                    'total_proyeksi_publik_2027' => ['label' => 'TOTAL PROYEKSI '.$projectionYear.' (RP)', 'value' => $summary['summary_cards']['total_proyeksi_publik_2027'], 'description' => 'Estimasi CO gabungan + potensi NR Publik.', 'icon' => 'total'],
                ];
            @endphp
            <x-dashboard.kpi-card-grid :cards="$cards" />
            <p class="rounded-xl border border-blue-100 bg-blue-50 px-4 py-3 text-sm text-blue-950" data-cutoff-summary>
                @if($cutoff['month_name'])
                    Realisasi LK terakhir tersedia sampai {{ $cutoff['month_name'] }} {{ $summary['year'] }}.
                    Kelengkapan bulan tersebut tidak dapat dipastikan dari kolom periode sumber.
                @else
                    Belum ada realisasi LK untuk tahun {{ $summary['year'] }}.
                @endif
            </p>

            <section class="panel" aria-label="Grafik pendapatan bulanan">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-bold text-slate-900">Grafik Pendapatan Bulanan {{ $summary['year'] }}</h2>
                        <p class="mt-1 text-sm text-slate-600">Realisasi tercatat, recurring bulan tersisa, dan proyeksi.</p>
                    </div>
                    <div class="inline-flex rounded-lg border border-slate-200 p-1" role="group" aria-label="Satuan grafik">
                        <button type="button" class="rounded-md bg-blue-700 px-3 py-1.5 text-xs font-semibold text-white" data-revenue-mode="nominal">Nominal (Rp)</button>
                        <button type="button" class="rounded-md px-3 py-1.5 text-xs font-semibold text-slate-600" data-revenue-mode="percentage">%</button>
                    </div>
                </div>
                <div class="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                    <article class="rounded-xl bg-slate-50 p-3">
                        <p class="text-xs font-semibold text-slate-600">Terealisasi</p>
                        <p class="mt-1 font-bold text-slate-900" data-monthly-total="actual_total">{{ \App\Support\Currency::format($monthlySummary['actual_total']) }}</p>
                    </article>
                    <article class="rounded-xl bg-slate-50 p-3">
                        <p class="text-xs font-semibold text-slate-600">Recurring belum terealisasi</p>
                        <p class="mt-1 font-bold text-slate-900" data-monthly-total="recurring_total">{{ \App\Support\Currency::format($monthlySummary['recurring_total']) }}</p>
                    </article>
                    <article class="rounded-xl bg-slate-50 p-3">
                        <p class="text-xs font-semibold text-slate-600">Total proyeksi</p>
                        <p class="mt-1 font-bold text-slate-900" data-monthly-total="projection_total">{{ \App\Support\Currency::format($monthlySummary['projection_total']) }}</p>
                    </article>
                    <article class="rounded-xl bg-slate-50 p-3">
                        <p class="text-xs font-semibold text-slate-600">Capaian vs target</p>
                        <p class="mt-1 font-bold text-slate-900" data-monthly-achievement>{{ number_format($monthlySummary['achievement'], 2, ',', '.') }}%</p>
                        <div class="mt-2 h-2 overflow-hidden rounded-full bg-slate-200">
                            <div class="h-full rounded-full bg-blue-600" data-monthly-progress style="width: {{ min(100, max(0, $monthlySummary['achievement'])) }}%"></div>
                        </div>
                    </article>
                </div>
                <div class="mt-4 h-72 sm:h-80">
                    <canvas id="revenueMonthlyChart" aria-label="Grafik realisasi, recurring dan proyeksi bulanan" role="img"></canvas>
                </div>
                <p class="mt-3 text-xs text-slate-600" data-cutoff-detail>
                    @if($cutoff['month_name'])
                        Cutoff berdasarkan bulan posting terakhir: {{ $cutoff['month_name'] }}. Recurring diproyeksikan untuk bulan setelah cutoff; status penuh/sebagian tidak tersedia dari kolom sumber.
                    @else
                        Belum ada data realisasi; grafik menampilkan kondisi kosong dan proyeksi recurring jika tersedia.
                    @endif
                </p>
            </section>

            <section aria-label="Perbandingan segmen" class="grid gap-4 xl:grid-cols-2">
                @foreach($summary['segments'] as $segment)
                    <x-dashboard.segment-card :segment="$segment" :year="$summary['year']" />
                @endforeach
            </section>

            <x-dashboard.summary-table
                :segments="$summary['segments']"
                :total="$summary['total']"
                :year="$summary['year']"
            />

            <section id="executive-sales" class="grid gap-4" data-api-url="{{ $salesDataUrl }}">
                <article class="panel min-w-0">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h2 class="text-lg font-bold text-slate-900">Sales Performance</h2>
                            <p class="mt-1 text-sm text-slate-600">As Is = realisasi; Most Likely menambahkan BAA; Optimism menambahkan BAA dan SO Open.</p>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <label class="text-xs font-semibold text-slate-600">
                                Periode
                                <select class="filter-select" data-executive-sales-filter="frekuensi">
                                    <option value="bulanan" selected>Bulanan</option>
                                    <option value="mingguan">Mingguan</option>
                                </select>
                            </label>
                            <label class="text-xs font-semibold text-slate-600">
                                Segmen
                                <select class="filter-select" data-executive-sales-filter="segmen">
                                    <option value="SEMUA" selected>Semua Segmen</option>
                                    <option value="PLN">PLN</option>
                                    <option value="PUBLIK">Publik</option>
                                </select>
                            </label>
                            <label class="text-xs font-semibold text-slate-600">
                                Filter Sales
                                <select class="filter-select" data-executive-sales-filter="sales">
                                    <option value="">Semua Sales ({{ count($salesOptions) }})</option>
                                    @foreach($salesOptions as $salesName)
                                        <option value="{{ $salesName }}">{{ $salesName }}</option>
                                    @endforeach
                                </select>
                            </label>
                        </div>
                    </div>

                    <div class="mt-4 grid gap-2 sm:grid-cols-3">
                        @foreach([
                            'as_is' => ['As Is', 'Realisasi tercatat'],
                            'most_likely' => ['Most Likely', 'Realisasi + BAA Open'],
                            'optimism' => ['Optimism', 'Realisasi + BAA + SO Open'],
                        ] as $key => [$label, $description])
                            <button type="button" class="rounded-xl border px-3 py-3 text-left transition {{ $loop->first ? 'border-blue-300 bg-blue-50' : 'border-slate-200 bg-white hover:bg-slate-50' }}" data-sales-scenario="{{ $key }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">
                                <span class="block text-xs font-semibold text-slate-600">{{ $label }}</span>
                                <span class="mt-1 block font-bold text-slate-900" data-sales-scenario-value="{{ $key }}">{{ \App\Support\Currency::format($salesPerformance['totals'][$key]) }}</span>
                                <span class="mt-1 block text-[11px] text-slate-600">{{ $description }}</span>
                            </button>
                        @endforeach
                    </div>

                    <div class="mt-3 grid gap-2 sm:grid-cols-3" aria-label="Komponen pembentuk skenario" aria-live="polite">
                        @foreach([
                            'realisasi' => ['Realisasi', 'bg-blue-50 text-[#1D6FD8]'],
                            'baa_open' => ['BAA Open', 'bg-violet-50 text-[#7C3AED]'],
                            'so_open' => ['SO Open', 'bg-amber-50 text-amber-800'],
                        ] as $component => [$label, $color])
                            @php
                                $share = $salesPerformance['composition_totals']['shares'][$component];
                            @endphp
                            <div class="rounded-xl px-3 py-2.5 text-xs transition-opacity {{ $color }}" data-sales-chip="{{ $component }}">
                                <span class="flex items-center justify-between gap-2 font-semibold">
                                    <span class="flex items-center gap-2">
                                        <span class="size-2 rounded-full {{ $component === 'realisasi' ? 'bg-[#1D6FD8]' : ($component === 'baa_open' ? 'bg-[#7C3AED]' : 'bg-[#F59E0B]') }}"></span>
                                        {{ $label }}
                                    </span>
                                    <span data-sales-chip-share="{{ $component }}">{{ $share === null ? 'N/A' : number_format($share, 2, ',', '.').'%' }}</span>
                                </span>
                                <span class="mt-1 block font-bold tabular-nums" data-sales-chip-amount="{{ $component }}">{{ \App\Support\Currency::format($salesPerformance['composition_totals'][$component]) }}</span>
                            </div>
                        @endforeach
                    </div>

                    <div class="mt-3" data-sales-composition-bar-wrap>
                        <div class="flex h-3 overflow-hidden rounded-full bg-slate-100" role="img" aria-label="Proporsi realisasi dan pipeline sales" data-sales-composition-bar>
                            <span class="bg-[#1D6FD8] transition-all" data-sales-composition-bar-part="realisasi"></span>
                            <span class="bg-[#7C3AED] transition-all" data-sales-composition-bar-part="baa_open"></span>
                            <span class="bg-[#F59E0B] transition-all" data-sales-composition-bar-part="so_open"></span>
                        </div>
                    </div>

                    <p class="mt-3 hidden rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-900" role="alert" data-sales-error></p>
                    <p class="mt-3 hidden text-xs font-medium text-blue-700" role="status" data-sales-loading>Memuat data performa sales...</p>
                    <section class="mt-4 min-w-0 rounded-xl border border-slate-200 p-4" data-sales-trend-panel>
                        <div class="mb-3">
                            <h3 class="text-sm font-bold text-slate-900" data-sales-trend-title>Tren Realisasi Bulanan</h3>
                            <p class="mt-1 text-xs text-slate-600" data-sales-trend-subtitle>Pipeline Open (BAA &amp; SO) ditampilkan terpisah dan tidak memengaruhi hitungan naik/turun bulanan.</p>
                        </div>
                        <div class="mb-3 grid gap-2 md:grid-cols-3">
                            <div class="min-w-0 rounded-lg bg-slate-50 px-3 py-2">
                                <span class="block text-[10px] font-semibold uppercase tracking-wide text-slate-500">Tertinggi</span>
                                <span class="mt-1 block break-words text-xs font-bold leading-snug text-slate-800" data-sales-trend-summary="highest">N/A</span>
                            </div>
                            <div class="min-w-0 rounded-lg bg-slate-50 px-3 py-2">
                                <span class="block text-[10px] font-semibold uppercase tracking-wide text-slate-500">Terendah</span>
                                <span class="mt-1 block break-words text-xs font-bold leading-snug text-slate-800" data-sales-trend-summary="lowest">N/A</span>
                            </div>
                            <div class="min-w-0 rounded-lg bg-slate-50 px-3 py-2">
                                <span class="block text-[10px] font-semibold uppercase tracking-wide text-slate-500">Perubahan Terakhir</span>
                                <span class="mt-1 block break-words text-xs font-bold leading-snug text-slate-600" data-sales-trend-summary="last">N/A</span>
                            </div>
                        </div>
                        <p class="hidden rounded-lg bg-slate-50 px-3 py-6 text-center text-sm text-slate-600" data-sales-trend-empty>Belum ada realisasi pada periode ini.</p>
                        <p class="hidden mb-2 rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-900" data-sales-trend-note></p>
                        <div class="h-80" data-sales-trend-wrap>
                            <canvas id="executiveTrendChart" aria-label="Tren realisasi per bulan atau minggu dengan pipeline open terpisah" role="img"></canvas>
                        </div>
                    </section>
                </article>

                <article class="panel">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <h2 class="text-lg font-bold text-slate-900">Top 5 Sales</h2>
                            <p class="mt-1 text-xs text-slate-600">Peringkat selalu berdasarkan Optimism; As Is ditampilkan sebagai pembanding.</p>
                        </div>
                        <span class="rounded-full bg-amber-100 px-2.5 py-1 text-xs font-bold text-amber-900">OPTIMISM</span>
                    </div>
                    @php
                        $topSalesOptimismMax = collect($salesPerformance['topSales'])
                            ->max(static fn (array $row): float => (float) $row['optimism']) ?? 0;
                    @endphp
                    <ol class="mt-4 flex flex-col gap-2.5" data-executive-top-sales>
                        @forelse($salesPerformance['topSales'] as $salesRow)
                            @php
                                $salesNameParts = preg_split('/\s+/', trim($salesRow['nama_sales']), -1, PREG_SPLIT_NO_EMPTY) ?: [];
                                $salesInitials = collect(array_slice($salesNameParts, 0, 2))
                                    ->map(static fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
                                    ->implode('');
                                $progressWidth = $topSalesOptimismMax > 0
                                    ? min(100, max(0, (float) $salesRow['optimism'] / $topSalesOptimismMax * 100))
                                    : 0;
                                $isSelected = ($filters['sales'] ?? null) === $salesRow['nama_sales'];
                            @endphp
                            <li class="w-full">
                                <button type="button" class="flex w-full flex-col gap-2 rounded-xl p-3 text-left transition sm:flex-row sm:items-center sm:justify-between {{ $isSelected ? 'bg-blue-50 ring-1 ring-blue-300' : 'bg-slate-50 hover:bg-blue-50' }}" data-executive-top-sales-name="{{ $salesRow['nama_sales'] }}" aria-pressed="{{ $isSelected ? 'true' : 'false' }}">
                                    <span class="flex min-w-0 flex-1 items-center gap-3.5">
                                        <span class="grid size-8 shrink-0 place-items-center rounded-full {{ $loop->first ? 'bg-amber-100 text-amber-800' : 'bg-blue-100 text-blue-800' }} text-xs font-bold">{{ $loop->iteration }}</span>
                                        <span class="grid size-9 shrink-0 place-items-center rounded-full bg-[#EBF3FC] text-xs font-bold text-[#005EB8]" aria-hidden="true">{{ $salesInitials }}</span>
                                        <span class="min-w-0 flex-1">
                                            <span class="block break-words text-sm font-semibold text-slate-800">{{ $salesRow['nama_sales'] }}</span>
                                            <span class="mt-1 block h-1.5 overflow-hidden rounded-full bg-slate-100" aria-hidden="true">
                                                <span class="block h-full rounded-full bg-[#1D6FD8]" style="width: {{ number_format($progressWidth, 2, '.', '') }}%"></span>
                                            </span>
                                        </span>
                                    </span>
                                    <span class="shrink-0 whitespace-nowrap text-right tabular-nums">
                                        <span class="block text-sm font-bold text-slate-900 sm:text-base">{{ \App\Support\Currency::format($salesRow['optimism']) }}</span>
                                        <span class="block whitespace-nowrap text-xs text-slate-500">As Is: {{ \App\Support\Currency::format($salesRow['as_is']) }}</span>
                                    </span>
                                </button>
                            </li>
                        @empty
                            <li class="rounded-xl bg-slate-50 px-4 py-8 text-center text-sm text-slate-600">Belum ada data sales pada periode ini.</li>
                        @endforelse
                        @if($salesPerformance['selected_sales_rank'] !== null)
                            @php
                                $selectedRank = $salesPerformance['selected_sales_rank'];
                                $selectedNameParts = preg_split('/\s+/', trim($selectedRank['nama_sales']), -1, PREG_SPLIT_NO_EMPTY) ?: [];
                                $selectedInitials = collect(array_slice($selectedNameParts, 0, 2))
                                    ->map(static fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
                                    ->implode('');
                                $selectedProgressWidth = $topSalesOptimismMax > 0
                                    ? min(100, max(0, (float) $selectedRank['optimism'] / $topSalesOptimismMax * 100))
                                    : 0;
                            @endphp
                            <li class="w-full border-t border-slate-200 pt-2">
                                <div class="flex flex-col gap-2 rounded-xl bg-blue-50 p-3 sm:flex-row sm:items-center sm:justify-between">
                                    <span class="flex min-w-0 flex-1 items-center gap-3.5">
                                        <span class="grid size-8 shrink-0 place-items-center rounded-full bg-slate-200 text-xs font-bold text-slate-700">{{ $selectedRank['rank'] }}</span>
                                        <span class="grid size-9 shrink-0 place-items-center rounded-full bg-[#EBF3FC] text-xs font-bold text-[#005EB8]" aria-hidden="true">{{ $selectedInitials }}</span>
                                        <span class="min-w-0 flex-1">
                                            <span class="block break-words text-sm font-semibold text-slate-800">Posisi saat ini: #{{ $selectedRank['rank'] }} · {{ $selectedRank['nama_sales'] }} —</span>
                                            <span class="mt-1 block h-1.5 overflow-hidden rounded-full bg-slate-100" aria-hidden="true">
                                                <span class="block h-full rounded-full bg-[#1D6FD8]" style="width: {{ number_format($selectedProgressWidth, 2, '.', '') }}%"></span>
                                            </span>
                                        </span>
                                    </span>
                                    <span class="shrink-0 whitespace-nowrap text-right tabular-nums">
                                        <span class="block text-sm font-bold text-slate-900 sm:text-base">Optimism {{ \App\Support\Currency::format($selectedRank['optimism']) }}</span>
                                        <span class="block whitespace-nowrap text-xs text-slate-500">As Is: {{ \App\Support\Currency::format($selectedRank['as_is']) }}</span>
                                    </span>
                                </div>
                            </li>
                        @endif
                    </ol>
                    <a href="{{ route('sales.index') }}" class="mt-4 inline-flex text-sm font-semibold text-blue-700 hover:text-blue-900">Lihat seluruh sales ↗</a>
                </article>
            </section>
        </div>
    </div>

    <script>
        window.revenueSummary = {{ \Illuminate\Support\Js::from($summary) }};
        window.executiveMonthlyData = {{ \Illuminate\Support\Js::from($monthlySummary) }};
        window.executiveSalesData = {{ \Illuminate\Support\Js::from($salesPerformance) }};
    </script>
@endsection
