@props([
    'salesPerformance',
    'salesOptions',
    'salesDataUrl',
    'year',
    'title' => 'Sales Performance',
    'subtitle' => 'Akumulasi nilai penjualan seluruh sales Segmen PLN & Publik',
    'fixedSegment' => null,
    'selectedSales' => null,
])

<section
    id="executive-sales"
    class="grid grid-cols-1 gap-5 xl:grid-cols-12"
    data-api-url="{{ $salesDataUrl }}"
    data-year="{{ $year }}"
    @if($fixedSegment) data-fixed-segment="{{ $fixedSegment }}" @endif
>
    {{-- Kiri: Panel Sales Performance (8 kolom) --}}
    <article class="card flex h-full min-w-0 flex-col xl:col-span-8">
        <div class="card-header">
            <div>
                <h2 class="card-title">{{ $title }}</h2>
                <p class="card-sub">{{ $subtitle }}</p>
            </div>
            <div class="seg" role="group" aria-label="Tampilan waktu">
                <button type="button" class="seg-btn is-active" data-sales-period="bulanan" aria-pressed="true">Bulanan</button>
                <button type="button" class="seg-btn" data-sales-period="mingguan" aria-pressed="false">Mingguan</button>
            </div>
        </div>

        <div class="px-5 pt-4">
            <div class="mb-4 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                @if(! $fixedSegment)
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="flex items-center gap-2 text-xs font-semibold text-ink">
                            <span class="grid size-8 place-items-center rounded-lg bg-ice text-brand-700">
                                <x-icon name="layers" class="size-4" />
                            </span>
                            Segmen
                        </span>
                        <div class="seg" role="group" aria-label="Filter segmen">
                            <button type="button" class="seg-btn is-active" data-sales-segment="SEMUA" aria-pressed="true">Semua Segmen</button>
                            <button type="button" class="seg-btn" data-sales-segment="PLN" aria-pressed="false">PLN</button>
                            <button type="button" class="seg-btn" data-sales-segment="PUBLIK" aria-pressed="false">Publik</button>
                        </div>
                    </div>
                @else
                    <span class="badge badge-brand">Segmen {{ $fixedSegment }}</span>
                @endif

                <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                    <label for="executive-sales-select" class="flex items-center gap-2 text-xs font-semibold text-ink">
                        <span class="grid size-8 place-items-center rounded-lg bg-ice text-brand-700">
                            <x-icon name="users" class="size-4" />
                        </span>
                        Filter Sales
                    </label>
                    <div class="flex items-center gap-2">
                        <select id="executive-sales-select" class="select h-9 w-full text-xs sm:w-60" data-executive-sales-filter="sales" aria-label="Filter nama sales">
                            <option value="">Semua Sales ({{ count($salesOptions) }})</option>
                            @foreach($salesOptions as $salesName)
                                <option value="{{ $salesName }}" @selected($selectedSales === $salesName)>{{ $salesName }}</option>
                            @endforeach
                        </select>
                        <button type="button" data-sp-sales-reset class="btn btn-ghost btn-sm hidden">
                            <x-icon name="x" class="size-3.5" />
                            Reset
                        </button>
                    </div>
                </div>
            </div>

            {{-- Tab Skenario (As Is / Most Likely / Optimism) --}}
            <div role="tablist" aria-label="Skenario perhitungan" class="grid grid-cols-3 gap-1.5 rounded-2xl bg-ice p-1.5">
                @foreach([
                    'as_is' => ['As Is', 'Realisasi tercatat'],
                    'most_likely' => ['Most Likely', 'As Is + BAA Open'],
                    'optimism' => ['Optimism', 'Most Likely + SO Open'],
                ] as $key => [$label, $formula])
                    <button
                        type="button"
                        role="tab"
                        data-sales-scenario="{{ $key }}"
                        aria-selected="{{ $loop->first ? 'true' : 'false' }}"
                        aria-pressed="{{ $loop->first ? 'true' : 'false' }}"
                        class="group rounded-xl px-2 py-2 text-center transition-colors sm:px-3 sm:text-left {{ $loop->first ? 'bg-white text-brand-700 shadow-sm ring-1 ring-soft' : 'text-muted hover:text-brand-700' }}"
                    >
                        <span class="block text-[13px] font-bold">{{ $label }}</span>
                        <span class="hidden text-[11px] font-medium opacity-80 sm:block">{{ $formula }}</span>
                        <span class="num mt-0.5 block text-xs font-bold" data-sales-scenario-value="{{ $key }}" title="{{ \App\Support\Currency::format($salesPerformance['totals'][$key]) }}">
                            {{ \App\Support\Currency::formatShort($salesPerformance['totals'][$key]) }}
                        </span>
                    </button>
                @endforeach
            </div>

            {{-- Chips Komposisi Skenario --}}
            <div class="mt-4 flex flex-wrap items-center gap-1.5 text-xs" aria-label="Komposisi Skenario per Sales" aria-live="polite">
                @foreach([
                    'realisasi' => ['As Is', 'bg-brand'],
                    'baa_open' => ['BAA Open', 'bg-[#4DBFD0]'],
                    'so_open' => ['SO Open', 'bg-[#A6E0E9]'],
                ] as $component => [$label, $swatch])
                    @php
                        $share = $salesPerformance['composition_totals']['shares'][$component];
                    @endphp
                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-ice px-2.5 py-1 transition-opacity" data-sales-chip="{{ $component }}">
                        <span class="size-2.5 rounded-sm {{ $swatch }}"></span>
                        <span class="text-muted">{{ $label }}</span>
                        <b class="num text-ink" data-sales-chip-amount="{{ $component }}">{{ \App\Support\Currency::formatShort($salesPerformance['composition_totals'][$component]) }}</b>
                        <span class="num text-[10px] text-muted" data-sales-chip-share="{{ $component }}">{{ $share === null ? 'N/A' : number_format($share, 2, ',', '.').'%' }}</span>
                    </span>
                    @if(! $loop->last)
                        <span class="text-muted">+</span>
                    @endif
                @endforeach
                <span class="text-muted">=</span>
                <span class="inline-flex items-center gap-2 rounded-lg bg-brand-700 px-2.5 py-1 text-white">
                    <span class="font-medium opacity-90" data-sales-scenario-active-label>As Is</span>
                    <b class="num" data-sales-scenario-active-total>{{ \App\Support\Currency::formatShort($salesPerformance['totals']['as_is']) }}</b>
                </span>
            </div>

            <div class="mt-3" data-sales-composition-bar-wrap>
                <div class="flex h-2.5 overflow-hidden rounded-full bg-ice" role="img" aria-label="Proporsi realisasi dan pipeline sales" data-sales-composition-bar>
                    <span class="bg-brand transition-all" data-sales-composition-bar-part="realisasi"></span>
                    <span class="bg-[#4DBFD0] transition-all" data-sales-composition-bar-part="baa_open"></span>
                    <span class="bg-[#A6E0E9] transition-all" data-sales-composition-bar-part="so_open"></span>
                </div>
            </div>

            <p class="mt-3 hidden rounded-xl border border-amber-200 bg-amber-50 px-3.5 py-2.5 text-xs text-amber-800" role="alert" data-sales-error></p>
            <p class="mt-3 hidden text-xs font-semibold text-brand-700" role="status" data-sales-loading>Memuat data performa sales...</p>

            {{-- Panel Tren Realisasi --}}
            <section class="mt-4 rounded-xl border border-line bg-white p-4" data-sales-trend-panel>
                <div class="mb-3 flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-bold text-ink" data-sales-trend-title>Tren Realisasi Bulanan</h3>
                        <p class="mt-0.5 text-xs text-muted" data-sales-trend-subtitle>Pipeline Open (BAA &amp; SO) ditampilkan terpisah dan tidak memengaruhi hitungan naik/turun bulanan.</p>
                    </div>
                    <div class="flex flex-wrap gap-3 text-[11px] text-muted">
                        <span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-sm bg-brand"></span>As Is</span>
                        <span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-sm bg-[#4DBFD0]"></span>BAA Open</span>
                        <span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-sm bg-[#A6E0E9]"></span>SO Open</span>
                    </div>
                </div>

                <div class="mb-3 grid gap-2 sm:grid-cols-3">
                    <div class="min-w-0 rounded-xl bg-ice/70 px-3 py-2">
                        <span class="block text-[10px] font-bold uppercase tracking-wider text-muted">Tertinggi</span>
                        <span class="num mt-0.5 block truncate text-xs font-bold text-ink" data-sales-trend-summary="highest">N/A</span>
                    </div>
                    <div class="min-w-0 rounded-xl bg-ice/70 px-3 py-2">
                        <span class="block text-[10px] font-bold uppercase tracking-wider text-muted">Terendah</span>
                        <span class="num mt-0.5 block truncate text-xs font-bold text-ink" data-sales-trend-summary="lowest">N/A</span>
                    </div>
                    <div class="min-w-0 rounded-xl bg-ice/70 px-3 py-2">
                        <span class="block text-[10px] font-bold uppercase tracking-wider text-muted">Perubahan Terakhir</span>
                        <span class="num mt-0.5 block truncate text-xs font-bold text-muted" data-sales-trend-summary="last">N/A</span>
                    </div>
                </div>

                <p class="hidden rounded-xl bg-ice/60 px-3 py-6 text-center text-sm text-muted" data-sales-trend-empty>Belum ada realisasi pada periode ini.</p>
                <p class="mb-2 hidden rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800" data-sales-trend-note></p>
                <div class="relative h-72" data-sales-trend-wrap>
                    <canvas id="executiveTrendChart" aria-label="Tren realisasi per bulan atau minggu dengan pipeline open terpisah" role="img"></canvas>
                </div>
            </section>
        </div>
        <div class="mt-auto px-5 pb-4 pt-3 text-[11px] text-muted">
            Rincian porsi Realisasi, BAA Open, dan SO Open tiap sales.
        </div>
    </article>

    {{-- Kanan: Top 5 Sales (4 kolom) --}}
    <article class="card flex h-full flex-col xl:col-span-4">
        <div class="border-b border-line px-5 py-4">
            <div class="flex items-center justify-between gap-2">
                <h2 class="card-title flex items-center gap-2">
                    <span class="text-amber-500"><x-icon name="trophy" class="size-4" /></span>
                    Top 5 Sales
                </h2>
                <span class="badge badge-brand">
                    <x-icon name="lock" class="size-3" />
                    Optimism
                </span>
            </div>
            <p class="mt-2 flex items-start gap-1.5 rounded-lg bg-ice px-2.5 py-2 text-[11px] font-medium leading-snug text-brand-700">
                <x-icon name="info" class="mt-px size-3.5 shrink-0" />
                Urutan ranking selalu dihitung berdasarkan skenario Optimism
            </p>
        </div>

        @php
            $topSalesOptimismMax = collect($salesPerformance['topSales'])
                ->max(static fn (array $row): float => (float) $row['optimism']) ?? 0;
            $rankClasses = [
                'bg-brand-700 text-white',
                'bg-brand-900 text-white',
                'bg-soft text-brand-700',
                'bg-ice text-muted',
                'bg-ice text-muted',
            ];
        @endphp

        <ol class="flex-1 divide-y divide-line px-5 py-3" data-executive-top-sales data-sales-index-url="{{ route('sales.index') }}">
            @forelse($salesPerformance['topSales'] as $salesRow)
                @php
                    $parts = preg_split('/\s+/', trim($salesRow['nama_sales']), -1, PREG_SPLIT_NO_EMPTY) ?: [];
                    $initials = collect(array_slice($parts, 0, 2))
                        ->map(static fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
                        ->implode('');
                    $progressWidth = $topSalesOptimismMax > 0
                        ? min(100, max(0, (float) $salesRow['optimism'] / $topSalesOptimismMax * 100))
                        : 0;
                    $isSelected = $selectedSales === $salesRow['nama_sales'];
                @endphp
                <li class="py-2.5 first:pt-0 last:pb-0">
                    <div class="flex items-center gap-1.5">
                        <button
                            type="button"
                            data-executive-top-sales-name="{{ $salesRow['nama_sales'] }}"
                            aria-pressed="{{ $isSelected ? 'true' : 'false' }}"
                            class="flex min-w-0 flex-1 items-center gap-3 rounded-xl p-2 text-left transition {{ $isSelected ? 'bg-ice ring-1 ring-brand/40' : 'hover:bg-ice/60' }}"
                        >
                            <span class="grid size-7 shrink-0 place-items-center rounded-lg text-xs font-bold {{ $rankClasses[$loop->index] ?? 'bg-ice text-muted' }}">{{ $loop->iteration }}</span>
                            <span class="grid size-9 shrink-0 place-items-center rounded-full bg-soft text-[11px] font-bold text-brand-700" aria-hidden="true">{{ $initials }}</span>
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-sm font-semibold text-ink">{{ $salesRow['nama_sales'] }}</span>
                                <span class="mt-1.5 block h-1.5 overflow-hidden rounded-full bg-ice" aria-hidden="true">
                                    <span class="block h-full rounded-full bg-gradient-to-r from-brand to-[#4DBFD0]" style="width: {{ number_format($progressWidth, 2, '.', '') }}%"></span>
                                </span>
                            </span>
                            <span class="num shrink-0 text-right">
                                <span class="block text-sm font-bold text-ink" title="{{ \App\Support\Currency::format($salesRow['optimism']) }}">{{ \App\Support\Currency::formatShort($salesRow['optimism']) }}</span>
                                <span class="block text-[10px] text-muted">As Is {{ \App\Support\Currency::formatShort($salesRow['as_is']) }}</span>
                            </span>
                        </button>
                        <a
                            href="{{ route('sales.index', ['tahun' => $year, 'sales' => $salesRow['nama_sales']]) }}"
                            title="Buka laporan detail {{ $salesRow['nama_sales'] }}"
                            aria-label="Buka laporan detail {{ $salesRow['nama_sales'] }}"
                            class="grid size-8 shrink-0 place-items-center rounded-lg text-muted transition hover:bg-ice hover:text-brand-700"
                        >
                            <x-icon name="arrow-up-right" class="size-4" />
                        </a>
                    </div>
                </li>
            @empty
                <li class="py-8 text-center text-sm text-muted">Belum ada data sales pada periode ini.</li>
            @endforelse
        </ol>

        <div class="border-t border-line px-5 py-3">
            <a href="{{ route('sales.index') }}" class="btn btn-ghost btn-sm w-full text-brand-700">
                Lihat seluruh sales
                <x-icon name="arrow-up-right" class="size-3.5" />
            </a>
        </div>
    </article>
</section>
