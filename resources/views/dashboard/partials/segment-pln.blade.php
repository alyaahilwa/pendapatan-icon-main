@php
    use App\Support\Currency;
    use App\Support\Decimal;

    $projection = $details['projection'];
    $retentionPct = $projection['retention_pct'] ?? '100';
    $baaCount = (int) ($details['baa_open_count'] ?? $details['baa_open']->count());
    $soCount = (int) ($details['so_open_count'] ?? $details['so_open']->count());
    $totalPipelineDocs = $baaCount + $soCount;

    $rawGap = Decimal::add((string) $metric['target'], Decimal::multiplyByInteger((string) $metric['prognosa'], -1));
    $gapTarget = Decimal::compare($rawGap, '0.00') > 0 ? $rawGap : '0.00';

    $shortMonths = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];
    $cutoffMonth = $cutoff['month'] ?? null;
    $cutoffRangeLabel = $cutoffMonth
        ? 'Jan–'.($shortMonths[$cutoffMonth] ?? $cutoff['month_name']).' '.$filters['tahun']
        : (string) $filters['tahun'];
    $remainingRangeLabel = match (true) {
        $cutoffMonth === null => 'JAN – DES',
        $cutoffMonth >= 12 => 'SESUDAH CUTOFF',
        $cutoffMonth === 11 => 'DES',
        default => strtoupper(($shortMonths[$cutoffMonth + 1] ?? '').' – DES'),
    };

    $activePeriodBadge = match (true) {
        $filters['frekuensi'] === 'mingguan' && $filters['minggu'] !== null => 'Mingguan · Minggu '.$filters['minggu'].' · '.$filters['tahun'],
        $filters['frekuensi'] === 'mingguan' => 'Mingguan · Semua Minggu · '.$filters['tahun'],
        $filters['bulan'] !== null => 'Jan–'.($shortMonths[$filters['bulan']] ?? $months[$filters['bulan']]).' '.$filters['tahun'],
        default => 'Semua Periode · Jan–Des '.$filters['tahun'],
    };

    $units = $details['units'];
    $unitsTotalAmount = $units->reduce(
        static fn (string $carry, object $row): string => Decimal::add($carry, (string) $row->total),
        '0.00',
    );
    $unitsTotalAmountFloat = (float) $unitsTotalAmount;
    $unitsTotalCustomers = (int) $units->sum(static fn (object $row): int => (int) ($row->customer_count ?? 0));
    $unitsTotalTransactions = (int) $units->sum(static fn (object $row): int => (int) ($row->transaction_count ?? 0));

    $salesPerf = $salesPerformance ?? [
        'totals' => ['realisasi' => '0.00', 'baa_open' => '0.00', 'so_open' => '0.00', 'as_is' => '0.00', 'most_likely' => '0.00', 'optimism' => '0.00'],
        'composition_totals' => ['realisasi' => '0.00', 'baa_open' => '0.00', 'so_open' => '0.00', 'total_as_is' => '0.00', 'total_most_likely' => '0.00', 'total_optimism' => '0.00', 'shares' => ['realisasi' => null, 'baa_open' => null, 'so_open' => null]],
        'topSales' => collect(),
        'selected_sales_rank' => null,
        'trend' => ['period' => 'bulanan', 'periods' => [], 'highest_period' => null, 'lowest_period' => null, 'last_change' => null],
        'pipeline_open' => ['baa_open' => '0.00', 'so_open' => '0.00'],
    ];
    $topSalesList = collect($salesPerf['topSales'] ?? []);
    $topSalesOptimismMax = $topSalesList->max(static fn (array $row): float => (float) $row['optimism']) ?? 0;
    $initialSalesFreq = $filters['frekuensi'] === 'mingguan' ? 'mingguan' : 'bulanan';
    $valCol = $details['pipeline_value_column'] ?? 'selisih';
@endphp

<div id="pln-segment-figma" class="pln-figma-scope space-y-5">
    {{-- 1. FILTER PERIODE CARD --}}
    <section class="pln-card p-5" aria-label="Filter periode segmen PLN">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <p class="text-xs font-bold tracking-wide text-[#0B4F6C]">Filter Periode</p>
            <span class="hidden rounded-lg border border-[#DCECF1] bg-[#F5FAFC] px-3 py-1 text-xs font-medium text-[#4D6D7B] sm:inline-flex">
                Seluruh data tersedia · {{ $periodLabel }}
            </span>
        </div>

        <div class="mt-3 flex flex-col gap-3 xl:flex-row xl:items-end xl:justify-between">
            <form method="GET" action="{{ route('segment.pln') }}" class="flex flex-wrap items-end gap-2.5">
                <label class="flex flex-col gap-1 text-[11px] font-semibold text-[#5B7A88]">
                    <span>Tahun</span>
                    <select name="tahun" class="pln-select min-w-[104px]">
                        @foreach(array_unique(array_merge($years, [$filters['tahun']])) as $year)
                            <option value="{{ $year }}" @selected($filters['tahun'] === (int) $year)>{{ $year }}</option>
                        @endforeach
                    </select>
                </label>

                <label class="flex flex-col gap-1 text-[11px] font-semibold text-[#5B7A88]">
                    <span>Rekap</span>
                    <select name="frekuensi" class="pln-select min-w-[126px]">
                        <option value="tahunan" @selected($filters['frekuensi'] === 'tahunan')>Tahunan</option>
                        <option value="bulanan" @selected($filters['frekuensi'] === 'bulanan')>Bulanan</option>
                        <option value="mingguan" @selected($filters['frekuensi'] === 'mingguan')>Mingguan</option>
                    </select>
                </label>

                <label class="flex flex-col gap-1 text-[11px] font-semibold text-[#5B7A88]">
                    <span>Bulan</span>
                    <select name="bulan" class="pln-select min-w-[144px]">
                        <option value="">Semua bulan</option>
                        @foreach($months as $number => $month)
                            <option value="{{ $number }}" @selected($filters['bulan'] === $number)>{{ $month }}</option>
                        @endforeach
                    </select>
                </label>

                <label class="flex flex-col gap-1 text-[11px] font-semibold text-[#5B7A88]">
                    <span>Minggu ke</span>
                    <select name="minggu" class="pln-select min-w-[144px]">
                        <option value="">Semua minggu</option>
                        @foreach(range(1, 53) as $number)
                            <option value="{{ $number }}" @selected($filters['minggu'] === $number)>Minggu {{ $number }}</option>
                        @endforeach
                    </select>
                </label>

                <button type="submit" class="pln-btn-primary inline-flex h-[40px] items-center gap-2 rounded-xl px-4 text-sm font-semibold text-white shadow-xs transition">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon>
                    </svg>
                    <span>Terapkan Filter</span>
                </button>
            </form>

            <div class="flex items-center gap-2">
                <a href="{{ $exportUrl }}" class="pln-btn-outline inline-flex h-[40px] items-center gap-2 rounded-xl px-4 text-sm font-medium transition">
                    <svg class="size-4 text-[#0B5D73]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                        <polyline points="7 10 12 15 17 10"></polyline>
                        <line x1="12" y1="15" x2="12" y2="3"></line>
                    </svg>
                    <span>Export Laporan</span>
                </a>
            </div>
        </div>

        <div class="mt-4 flex flex-wrap items-center gap-x-5 gap-y-2 border-t border-[#ECF5F8] pt-3 text-xs text-[#5B7A88]">
            <span class="inline-flex items-center gap-2">
                <svg class="size-3.5 text-[#7B99A7]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                    <line x1="16" y1="2" x2="16" y2="6"></line>
                    <line x1="8" y1="2" x2="8" y2="6"></line>
                    <line x1="3" y1="10" x2="21" y2="10"></line>
                </svg>
                <span>Periode aktif:</span>
                <span class="rounded-full bg-[#E3F5F9] px-3 py-0.5 text-[11px] font-semibold text-[#0A586E]">{{ $activePeriodBadge }}</span>
            </span>
            <span class="inline-flex items-center gap-1.5">
                <svg class="size-3.5 text-[#7B99A7]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <polyline points="23 4 23 10 17 10"></polyline>
                    <path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"></path>
                </svg>
                @if($latestImport)
                    <span>Data diperbarui {{ ($latestImport->completed_at ?? $latestImport->created_at)?->format('d M Y, H:i') }} WIB</span>
                @else
                    <span>Belum ada upload data</span>
                @endif
            </span>
        </div>
    </section>

    {{-- 2. UNIT PLN CHIP BAR --}}
    <section class="pln-card flex flex-wrap items-center gap-2 px-5 py-3.5" aria-label="Filter Unit PLN">
        <div class="mr-1.5 inline-flex items-center gap-2">
            <span class="grid size-7 place-items-center rounded-lg bg-[#E6F5F9] text-[#0088A8]" aria-hidden="true">
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon>
                </svg>
            </span>
            <span class="text-xs font-bold text-[#0F4C5C]">Unit PLN</span>
        </div>

        <button type="button" data-pln-unit-chip="" class="pln-chip is-active" aria-pressed="true">
            Semua Unit
        </button>

        @foreach($units->take(10) as $unit)
            <button type="button" data-pln-unit-chip="{{ $unit->segmenicon }}" class="pln-chip" aria-pressed="false">
                {{ $unit->segmenicon }}
            </button>
        @endforeach

        @if($units->count() > 10)
            <span class="ml-1 text-[11px] font-medium text-[#6B8896]">+{{ $units->count() - 10 }} unit lainnya di tabel bawah</span>
        @endif
    </section>

    {{-- 3. 6 KPI CARDS GRID (3x2) --}}
    <section class="grid gap-4 md:grid-cols-2 xl:grid-cols-3" aria-label="KPI segmen PLN">
        {{-- Card 1: Target PLN --}}
        <article class="pln-kpi-card">
            <div class="flex items-start justify-between gap-3">
                <span class="grid size-9 place-items-center rounded-xl bg-[#EDF6F9] text-[#0B5D73]" aria-hidden="true">
                    <svg class="size-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="9"></circle>
                        <circle cx="12" cy="12" r="5"></circle>
                        <circle cx="12" cy="12" r="1.5" fill="currentColor"></circle>
                    </svg>
                </span>
            </div>
            <p class="mt-4 text-[11px] font-semibold uppercase tracking-[0.06em] text-[#5B7A88]">
                Target PLN {{ $filters['tahun'] }} (Rp)
            </p>
            <p class="mt-1.5 break-words text-[1.6rem] font-extrabold leading-tight tracking-tight text-[#084C61] tabular-nums" title="{{ Currency::format($metric['target']) }}">
                {{ Currency::formatShort($metric['target']) }}
            </p>
            <p class="mt-2.5 text-xs text-[#647F8C]">Target RKAP Segmen PLN</p>
        </article>

        {{-- Card 2: AS IS PLN --}}
        <article class="pln-kpi-card pln-kpi-top-green">
            <div class="flex items-start justify-between gap-3">
                <span class="grid size-9 place-items-center rounded-xl bg-[#ECFDF5] text-[#059669]" aria-hidden="true">
                    <svg class="size-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M20 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2Z"></path>
                        <path d="M16 7V5a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v2"></path>
                        <circle cx="16.5" cy="13.5" r="1.2" fill="currentColor"></circle>
                    </svg>
                </span>
                <span class="rounded-md bg-[#059669] px-2.5 py-0.5 text-[10px] font-bold tracking-wider text-white">AS IS</span>
            </div>
            <p class="mt-4 text-[11px] font-semibold uppercase tracking-[0.06em] text-[#5B7A88]">
                As Is PLN Jan–Des {{ $filters['tahun'] }} (Rp)
            </p>
            <p class="mt-1.5 break-words text-[1.6rem] font-extrabold leading-tight tracking-tight text-[#084C61] tabular-nums" title="{{ Currency::format($metric['as_is']) }}">
                {{ Currency::formatShort($metric['as_is']) }}
            </p>
            <p class="mt-2.5 text-xs text-[#647F8C]">
                <strong class="font-bold text-[#084C61]">{{ number_format($metric['persen_as_is'], 1, ',', '.') }}%</strong> dari target · realisasi {{ Currency::formatShort($metric['realisasi']) }} + recurring {{ Currency::formatShort($metric['recurring']) }}
            </p>
        </article>

        {{-- Card 3: Prognosa Pendapatan PLN --}}
        <article class="pln-kpi-card pln-kpi-top-amber">
            <div class="flex items-start justify-between gap-3">
                <span class="grid size-9 place-items-center rounded-xl bg-[#FFFBEB] text-[#D97706]" aria-hidden="true">
                    <svg class="size-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="23 6 13.5 15.5 8.5 10.5 1 18"></polyline>
                        <polyline points="17 6 23 6 23 12"></polyline>
                    </svg>
                </span>
                <span class="rounded-md border border-dashed border-[#F59E0B] bg-[#FFFBEB] px-2 py-0.5 text-[10px] font-bold tracking-wider text-[#B45309]">PROYEKSI</span>
            </div>
            <p class="mt-4 text-[11px] font-semibold uppercase tracking-[0.06em] text-[#5B7A88]">
                Prognosa Pendapatan PLN {{ $filters['tahun'] }} (Rp)
            </p>
            <p class="mt-1.5 break-words text-[1.6rem] font-extrabold leading-tight tracking-tight text-[#084C61] tabular-nums" title="{{ Currency::format($metric['prognosa']) }}">
                {{ Currency::formatShort($metric['prognosa']) }}
            </p>
            <p class="mt-2.5 text-xs text-[#647F8C]">
                Pencapaian <strong class="font-bold text-[#084C61]">{{ number_format($metric['persen_pencapaian'], 2, ',', '.') }}%</strong> dari target · Gap {{ Currency::formatShort($gapTarget) }}
            </p>
        </article>

        {{-- Card 4: Pipeline BAA & SO Open --}}
        <article class="pln-kpi-card">
            <div class="flex items-start justify-between gap-3">
                <span class="grid size-9 place-items-center rounded-xl bg-[#F0F9FF] text-[#0284C7]" aria-hidden="true">
                    <svg class="size-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                        <polyline points="14 2 14 8 20 8"></polyline>
                        <line x1="16" y1="13" x2="8" y2="13"></line>
                        <line x1="16" y1="17" x2="8" y2="17"></line>
                    </svg>
                </span>
                <span class="rounded-md border border-dashed border-[#38BDF8] bg-[#F0F9FF] px-2 py-0.5 text-[10px] font-bold tracking-wider text-[#0369A1]">PIPELINE</span>
            </div>
            <p class="mt-4 text-[11px] font-semibold uppercase tracking-[0.06em] text-[#5B7A88]">
                Pipeline BAA &amp; SO Open PLN (Rp)
            </p>
            <p class="mt-1.5 break-words text-[1.6rem] font-extrabold leading-tight tracking-tight text-[#084C61] tabular-nums" title="{{ Currency::format($metric['pipeline']) }}">
                {{ Currency::formatShort($metric['pipeline']) }}
            </p>
            <p class="mt-2.5 text-xs text-[#647F8C]">
                BAA Open {{ Currency::formatShort($metric['baa_open']) }} · SO Open {{ Currency::formatShort($metric['so_open']) }} ({{ $totalPipelineDocs }} dokumen)
            </p>
        </article>

        {{-- Card 5: Realisasi Segmen PLN (real system metric) --}}
        <article class="pln-kpi-card pln-kpi-top-cyan">
            <div class="flex items-start justify-between gap-3">
                <span class="grid size-9 place-items-center rounded-xl bg-[#ECFEFF] text-[#0891B2]" aria-hidden="true">
                    <svg class="size-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 20V10"></path>
                        <path d="M18 20V4"></path>
                        <path d="M6 20v-4"></path>
                    </svg>
                </span>
                <span class="rounded-md border border-dashed border-[#06B6D4] bg-[#ECFEFF] px-2 py-0.5 text-[10px] font-bold tracking-wider text-[#0E7490]">REALISASI</span>
            </div>
            <p class="mt-4 text-[11px] font-semibold uppercase tracking-[0.06em] text-[#5B7A88]">
                Realisasi {{ $periodLabel }} PLN (Rp)
            </p>
            <p class="mt-1.5 break-words text-[1.6rem] font-extrabold leading-tight tracking-tight text-[#084C61] tabular-nums" title="{{ Currency::format($metric['realisasi']) }}">
                {{ Currency::formatShort($metric['realisasi']) }}
            </p>
            <p class="mt-2.5 text-xs text-[#647F8C]">
                Recurring aktif {{ Currency::formatShort($metric['recurring']) }} · Cutoff {{ $cutoff['month_name'] ?? 'belum ada' }}
            </p>
        </article>

        {{-- Card 6: Estimasi CO PLN 2027 / Setahun --}}
        <article class="pln-kpi-card">
            <div class="flex items-start justify-between gap-3">
                <span class="grid size-9 place-items-center rounded-xl bg-[#F0FDFA] text-[#0D9488]" aria-hidden="true">
                    <svg class="size-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="23 4 23 10 17 10"></polyline>
                        <polyline points="1 20 1 14 7 14"></polyline>
                        <path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"></path>
                    </svg>
                </span>
                <span class="rounded-md border border-dashed border-[#2DD4BF] bg-[#F0FDFA] px-2 py-0.5 text-[10px] font-bold tracking-wider text-[#0F766E]">ESTIMASI</span>
            </div>
            <p class="mt-4 text-[11px] font-semibold uppercase tracking-[0.06em] text-[#5B7A88]">
                Estimasi CO PLN {{ $projection['year'] }} / Setahun (Rp)
            </p>
            <p class="mt-1.5 break-words text-[1.6rem] font-extrabold leading-tight tracking-tight text-[#084C61] tabular-nums" title="{{ $projection['estimasi_co'] === null ? '' : Currency::format($projection['estimasi_co']) }}">
                {{ $projection['estimasi_co'] === null ? 'Belum ada sumber data' : Currency::formatShort($projection['estimasi_co']) }}
            </p>
            <p class="mt-2.5 text-xs text-[#647F8C]">
                Run-rate recurring Des {{ $filters['tahun'] }} × 12 (retensi {{ $retentionPct }}%)
            </p>
        </article>
    </section>

    {{-- 4. GRAFIK PENDAPATAN BULANAN PLN --}}
    <section class="pln-card p-5 sm:p-6" aria-label="Grafik pendapatan bulanan PLN">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h2 class="text-base font-bold text-[#084C61]">Grafik Pendapatan Bulanan PLN</h2>
                <p class="mt-0.5 text-xs text-[#647F8C]">Semua Unit PLN · Januari – Desember {{ $filters['tahun'] }}</p>
            </div>

            <div class="flex flex-wrap items-center gap-x-5 gap-y-2 text-xs font-medium text-[#476775]">
                <span class="inline-flex items-center gap-2">
                    <span class="inline-block size-3 rounded-[3px] bg-[#0099B8]"></span>
                    <span>Pendapatan Terealisasi</span>
                </span>
                <span class="inline-flex items-center gap-2">
                    <span class="pln-legend-hatch inline-block size-3 rounded-[3px]"></span>
                    <span>Recurring Pelanggan Aktif Belum Terealisasi</span>
                </span>
                <span class="inline-flex items-center gap-2">
                    <span class="inline-block h-0 w-5 border-t-2 border-dashed border-[#D97706]"></span>
                    <span>Nilai Proyeksi</span>
                </span>
            </div>
        </div>

        <div class="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <div class="rounded-xl border border-[#E5F2F6] bg-[#F4FAFC] p-4">
                <p class="text-[11px] font-medium text-[#5B7A88]">Terealisasi {{ $cutoffRangeLabel }}</p>
                <p class="mt-1.5 text-lg font-extrabold text-[#084C61] tabular-nums" title="{{ Currency::format($monthlySummary['actual_total']) }}">
                    {{ Currency::formatShort($monthlySummary['actual_total']) }}
                </p>
                <span class="mt-2 inline-flex rounded-md bg-[#059669] px-2 py-0.5 text-[10px] font-bold tracking-wider text-white">TEREALISASI</span>
            </div>

            <div class="rounded-xl border border-[#E5F2F6] bg-[#F4FAFC] p-4">
                <p class="text-[11px] font-medium text-[#5B7A88]">Recurring belum terealisasi</p>
                <p class="mt-1.5 text-lg font-extrabold text-[#084C61] tabular-nums" title="{{ Currency::format($monthlySummary['recurring_total']) }}">
                    {{ Currency::formatShort($monthlySummary['recurring_total']) }}
                </p>
                <span class="mt-2 inline-block text-[10px] font-bold uppercase tracking-wider text-[#0B5D73]">{{ $remainingRangeLabel }}</span>
            </div>

            <div class="rounded-xl border border-[#E5F2F6] bg-[#F4FAFC] p-4">
                <p class="text-[11px] font-medium text-[#5B7A88]">Total proyeksi {{ $filters['tahun'] }}</p>
                <p class="mt-1.5 text-lg font-extrabold text-[#084C61] tabular-nums" title="{{ Currency::format($monthlySummary['projection_total']) }}">
                    {{ Currency::formatShort($monthlySummary['projection_total']) }}
                </p>
                <span class="mt-2 inline-flex rounded-md border border-dashed border-[#F59E0B] bg-[#FFFBEB] px-2 py-0.5 text-[10px] font-bold tracking-wider text-[#B45309]">PROYEKSI</span>
            </div>

            <div class="rounded-xl border border-[#E5F2F6] bg-[#F4FAFC] p-4">
                <p class="text-[11px] font-medium text-[#5B7A88]">Capaian vs target {{ $filters['tahun'] }}</p>
                <p class="mt-1.5 text-lg font-extrabold text-[#084C61] tabular-nums">
                    {{ number_format($monthlySummary['achievement'], 1, ',', '.') }}%
                </p>
                <div class="mt-3 h-2 overflow-hidden rounded-full bg-[#D7EEF3]">
                    <div class="h-full rounded-full bg-[#0099B8] transition-all duration-500" style="width: {{ min(100, max(0, $monthlySummary['achievement'])) }}%"></div>
                </div>
            </div>
        </div>

        <div class="mt-6 h-80">
            <canvas id="segmentMonthlyChart" role="img" aria-label="Grafik pendapatan bulanan segmen PLN"></canvas>
        </div>

        <script>
            window.segmentMonthlyLabel = {{ \Illuminate\Support\Js::from($segment) }};
            window.segmentMonthlyYear = {{ \Illuminate\Support\Js::from($filters['tahun']) }};
            window.segmentMonthlyData = (() => {
                const s = {{ \Illuminate\Support\Js::from($monthlySummary ?? []) }};
                const nested = s && typeof s === 'object' ? (s.series || s.data || {}) : {};
                const toArr = (v) => Array.isArray(v) ? v.map((n) => Number(n ?? 0)) : [];
                return {
                    labels: Array.isArray(s?.labels)
                        ? s.labels
                        : (Array.isArray(s?.months) ? s.months : (Array.isArray(nested?.labels) ? nested.labels : [])),
                    actuals: toArr(s?.actuals ?? s?.actual ?? s?.actualSeries ?? s?.actual_series ?? s?.realisasi ?? nested?.actuals ?? []),
                    recurring: toArr(s?.recurring ?? s?.recurringSeries ?? s?.recurring_series ?? nested?.recurring ?? []),
                    projection: toArr(s?.projection ?? s?.projections ?? s?.projectionSeries ?? s?.projection_series ?? s?.prognosa ?? nested?.projection ?? []),
                };
            })();
        </script>

        <div class="mt-4 flex items-start gap-2 border-t border-[#ECF5F8] pt-3 text-xs text-[#647F8C]">
            <svg class="mt-0.5 size-4 shrink-0 text-[#7B99A7]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="12" r="10"></circle>
                <line x1="12" y1="16" x2="12" y2="12"></line>
                <line x1="12" y1="8" x2="12.01" y2="8"></line>
            </svg>
            <p>
                @if($cutoff['month_name'])
                    Cutoff bulan posting terakhir segmen PLN: <strong class="font-semibold text-[#0F4C5C]">{{ $cutoff['month_name'] }} {{ $filters['tahun'] }}</strong> — bagian arsir adalah tagihan recurring pelanggan aktif setelah cutoff yang dijadwalkan namun belum tercatat sebagai realisasi. Kelengkapan bulan tidak dapat dipastikan dari data sumber.
                @else
                    Belum ada realisasi LK untuk segmen PLN pada tahun {{ $filters['tahun'] }}.
                @endif
            </p>
        </div>
    </section>

    {{-- 5. PERFORMA SALES PLN + TOP 5 SALES --}}
    <section
        id="pln-sales-section"
        class="grid gap-5 xl:grid-cols-12"
        data-api-url="{{ $salesDataUrl }}"
        data-tahun="{{ $filters['tahun'] }}"
        data-bulan="{{ $filters['bulan'] ?? '' }}"
        data-minggu="{{ $filters['minggu'] ?? '' }}"
        data-frekuensi="{{ $initialSalesFreq }}"
        aria-label="Performa Sales PLN dan Top 5 Sales"
    >
        {{-- Left: Performa Sales PLN --}}
        <article class="pln-card flex min-w-0 flex-col p-5 sm:p-6 xl:col-span-8">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-[#084C61]">Performa Sales PLN</h2>
                    <p class="mt-0.5 text-xs text-[#647F8C]">Account manager Segmen PLN · Semua Unit PLN</p>
                </div>

                <div class="inline-flex rounded-xl bg-[#EDF6F8] p-1" role="group" aria-label="Frekuensi tren sales PLN">
                    <button
                        type="button"
                        data-pln-sales-freq="bulanan"
                        class="pln-freq-btn {{ $initialSalesFreq === 'bulanan' ? 'is-active' : '' }}"
                        aria-pressed="{{ $initialSalesFreq === 'bulanan' ? 'true' : 'false' }}"
                    >
                        Bulanan
                    </button>
                    <button
                        type="button"
                        data-pln-sales-freq="mingguan"
                        class="pln-freq-btn {{ $initialSalesFreq === 'mingguan' ? 'is-active' : '' }}"
                        aria-pressed="{{ $initialSalesFreq === 'mingguan' ? 'true' : 'false' }}"
                    >
                        Mingguan
                    </button>
                </div>
            </div>

            <div class="mt-4 flex flex-wrap items-center justify-end gap-2.5">
                <span class="inline-flex items-center gap-2 text-xs font-semibold text-[#476775]">
                    <span class="grid size-7 place-items-center rounded-lg bg-[#EEF6F8] text-[#0B5D73]" aria-hidden="true">
                        <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                            <circle cx="9" cy="7" r="4"></circle>
                            <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                            <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                        </svg>
                    </span>
                    <span>Filter Sales</span>
                </span>

                <label>
                    <span class="sr-only">Filter Sales PLN</span>
                    <select data-pln-sales-select class="pln-select min-w-[200px]">
                        <option value="">Semua Sales ({{ count($salesOptions) }})</option>
                        @foreach($salesOptions as $salesName)
                            <option value="{{ $salesName }}">{{ $salesName }}</option>
                        @endforeach
                    </select>
                </label>
            </div>

            {{-- 3-Tab Scenario Selector --}}
            <div class="mt-4 grid gap-1.5 rounded-xl bg-[#EEF7F9] p-1.5 sm:grid-cols-3" role="group" aria-label="Skenario performa sales">
                @foreach([
                    'as_is' => ['As Is', 'Realisasi tercatat'],
                    'most_likely' => ['Most Likely', 'As Is + BAA Open'],
                    'optimism' => ['Optimism', 'Most Likely + SO Open'],
                ] as $scenarioKey => [$scenarioLabel, $scenarioSub])
                    <button
                        type="button"
                        data-pln-scenario="{{ $scenarioKey }}"
                        aria-pressed="{{ $loop->first ? 'true' : 'false' }}"
                        class="pln-scenario-tab {{ $loop->first ? 'is-active' : '' }}"
                    >
                        <span class="block text-xs font-bold text-[#084C61]">{{ $scenarioLabel }}</span>
                        <span class="mt-0.5 block text-[11px] text-[#647F8C]">{{ $scenarioSub }}</span>
                    </button>
                @endforeach
            </div>

            {{-- Formula Summary Strip --}}
            <div class="mt-3.5 flex flex-wrap items-center gap-2 text-xs" aria-live="polite">
                <span data-pln-formula-chip="realisasi" class="inline-flex items-center gap-1.5 rounded-lg bg-[#F1F9FB] px-2.5 py-1 font-medium text-[#0B4F6C] transition-opacity">
                    <span class="size-2 rounded-full bg-[#0099B8]"></span>
                    <span>As Is</span>
                    <strong class="font-bold tabular-nums" data-pln-formula-val="realisasi" title="{{ Currency::format($salesPerf['composition_totals']['realisasi']) }}">{{ Currency::formatShort($salesPerf['composition_totals']['realisasi']) }}</strong>
                </span>
                <span class="font-semibold text-[#89A5B2]">+</span>
                <span data-pln-formula-chip="baa_open" class="inline-flex items-center gap-1.5 rounded-lg bg-[#F4F8FA] px-2.5 py-1 font-medium text-[#476775] opacity-45 transition-opacity">
                    <span class="size-2 rounded-full bg-[#0EA5E9]"></span>
                    <span>BAA Open</span>
                    <strong class="font-bold tabular-nums" data-pln-formula-val="baa_open" title="{{ Currency::format($salesPerf['composition_totals']['baa_open']) }}">{{ Currency::formatShort($salesPerf['composition_totals']['baa_open']) }}</strong>
                </span>
                <span class="font-semibold text-[#89A5B2]">+</span>
                <span data-pln-formula-chip="so_open" class="inline-flex items-center gap-1.5 rounded-lg bg-[#F4F8FA] px-2.5 py-1 font-medium text-[#476775] opacity-45 transition-opacity">
                    <span class="size-2 rounded-full bg-[#F59E0B]"></span>
                    <span>SO Open</span>
                    <strong class="font-bold tabular-nums" data-pln-formula-val="so_open" title="{{ Currency::format($salesPerf['composition_totals']['so_open']) }}">{{ Currency::formatShort($salesPerf['composition_totals']['so_open']) }}</strong>
                </span>
                <span class="font-semibold text-[#89A5B2]">=</span>
                <span class="inline-flex items-center gap-1.5 rounded-lg bg-[#0A586E] px-3 py-1 text-xs font-bold text-white tabular-nums" data-pln-formula-total title="{{ Currency::format($salesPerf['composition_totals']['total_as_is']) }}">
                    As Is {{ Currency::formatShort($salesPerf['composition_totals']['total_as_is']) }}
                </span>
            </div>

            <p class="mt-2 text-[11px] text-[#647F8C]">
                Nilai mengikuti filter periode aktif: <strong class="font-semibold text-[#0B5D73]">{{ $activePeriodBadge }}</strong>
            </p>

            <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1.5 text-[11px] font-medium text-[#5B7A88]">
                <span class="inline-flex items-center gap-1.5">
                    <span class="size-2.5 rounded-full bg-[#0099B8]"></span>
                    <span>As Is (Realisasi)</span>
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <span class="size-2.5 rounded-full bg-[#0EA5E9]"></span>
                    <span>BAA Open · Pipeline</span>
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <span class="size-2.5 rounded-full bg-[#F59E0B]"></span>
                    <span>SO Open · Pipeline</span>
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <span class="inline-block h-0 w-4 border-t-2 border-dotted border-[#0B5D73]"></span>
                    <span>Tren Realisasi</span>
                </span>
            </div>

            <p data-pln-sales-error role="alert" class="mt-3 hidden rounded-xl bg-amber-50 px-3 py-2 text-xs font-medium text-amber-900"></p>
            <p data-pln-sales-loading role="status" class="mt-3 hidden text-xs font-medium text-[#0088A8]">Memuat data performa sales PLN...</p>
            <p data-pln-sales-empty class="mt-4 hidden rounded-xl bg-[#F4FAFC] px-4 py-10 text-center text-sm text-[#647F8C]">
                Belum ada realisasi sales PLN pada periode ini.
            </p>

            <div class="mt-3 h-72 min-w-0" data-pln-sales-chart-wrap>
                <canvas id="plnSalesTrendChart" role="img" aria-label="Grafik performa sales segmen PLN"></canvas>
            </div>
        </article>

        {{-- Right: Top 5 Sales --}}
        <article class="pln-card flex flex-col p-5 sm:p-6 xl:col-span-4">
            <div class="flex items-center justify-between gap-2">
                <div class="inline-flex items-center gap-2">
                    <svg class="size-4 text-[#D97706]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"></path>
                        <path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"></path>
                        <path d="M4 22h16"></path>
                        <path d="M10 14.66V17c0 .55-.47.98-.97 1.21C7.85 18.75 7 20.24 7 22"></path>
                        <path d="M14 14.66V17c0 .55.47.98.97 1.21C16.15 18.75 17 20.24 17 22"></path>
                        <path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"></path>
                    </svg>
                    <h2 class="text-base font-bold text-[#084C61]">Top 5 Sales</h2>
                </div>
                <span class="inline-flex items-center gap-1 rounded-lg border border-[#CDE6EE] bg-[#E8F6FA] px-2.5 py-1 text-[11px] font-semibold text-[#0B5D73]">
                    <svg class="size-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                        <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                    </svg>
                    <span>Optimism</span>
                </span>
            </div>

            <div class="mt-3 flex items-center gap-2 rounded-xl bg-[#EEF7F9] px-3 py-2 text-[11px] font-medium text-[#0B5D73]">
                <svg class="size-3.5 shrink-0 text-[#0088A8]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="16" x2="12" y2="12"></line>
                    <line x1="12" y1="8" x2="12.01" y2="8"></line>
                </svg>
                <span>Urutan ranking selalu dihitung berdasarkan skenario Optimism</span>
            </div>

            <ol class="mt-4 flex flex-1 flex-col gap-3" data-pln-top-sales>
                @forelse($topSalesList as $salesRow)
                    @php
                        $nameParts = preg_split('/\s+/', trim((string) $salesRow['nama_sales']), -1, PREG_SPLIT_NO_EMPTY) ?: [];
                        $initials = collect(array_slice($nameParts, 0, 2))
                            ->map(static fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
                            ->implode('') ?: '—';
                        $progressWidth = $topSalesOptimismMax > 0
                            ? min(100, max(0, (float) $salesRow['optimism'] / $topSalesOptimismMax * 100))
                            : 0;
                        $rankClass = $loop->iteration <= 2
                            ? 'bg-[#0A586E] text-white'
                            : 'bg-[#E5F2F6] text-[#0A586E]';
                    @endphp
                    <li>
                        <button
                            type="button"
                            data-pln-top-sales-name="{{ $salesRow['nama_sales'] }}"
                            aria-pressed="false"
                            class="group flex w-full items-center gap-3 rounded-xl p-2 text-left transition hover:bg-[#F1F9FB]"
                        >
                            <span class="grid size-6 shrink-0 place-items-center rounded-md text-[11px] font-bold {{ $rankClass }}">
                                {{ $loop->iteration }}
                            </span>
                            <span class="grid size-8 shrink-0 place-items-center rounded-full bg-[#E3F4F8] text-[11px] font-bold text-[#0A586E]" aria-hidden="true">
                                {{ $initials }}
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="flex items-baseline justify-between gap-2">
                                    <span class="truncate text-xs font-bold text-[#084C61]">{{ $salesRow['nama_sales'] }}</span>
                                    <span class="shrink-0 text-xs font-extrabold text-[#084C61] tabular-nums" title="{{ Currency::format($salesRow['optimism']) }}">
                                        {{ Currency::formatShort($salesRow['optimism']) }}
                                    </span>
                                </span>
                                <span class="mt-0.5 flex items-baseline justify-between gap-2">
                                    <span class="text-[10px] text-[#7B99A7]">Segmen PLN</span>
                                    <span class="shrink-0 text-[10px] text-[#7B99A7] tabular-nums" title="{{ Currency::format($salesRow['as_is']) }}">
                                        As Is {{ Currency::formatShort($salesRow['as_is']) }}
                                    </span>
                                </span>
                                <span class="mt-1.5 block h-1.5 overflow-hidden rounded-full bg-[#E4F1F5]" aria-hidden="true">
                                    <span class="block h-full rounded-full bg-[#0099B8]" style="width: {{ number_format($progressWidth, 2, '.', '') }}%"></span>
                                </span>
                            </span>
                        </button>
                    </li>
                @empty
                    <li class="rounded-xl bg-[#F4FAFC] px-4 py-8 text-center text-xs text-[#647F8C]">
                        Belum ada data sales PLN pada periode ini.
                    </li>
                @endforelse
            </ol>

            <div class="mt-5 border-t border-[#ECF5F8] pt-3.5 text-center">
                <a href="{{ route('sales.index', ['tahun' => $filters['tahun'], 'segmen' => 'PLN']) }}" class="inline-flex items-center gap-1 text-xs font-bold text-[#0B5D73] transition hover:text-[#0088A8]">
                    <span>Lihat seluruh sales</span>
                    <span aria-hidden="true">↗</span>
                </a>
            </div>
        </article>
    </section>

    <script>
        window.plnSalesData = {{ \Illuminate\Support\Js::from($salesPerf) }};
    </script>

    {{-- 6. REKAPITULASI PER UNIT PLN & RINCIAN SEGMEN --}}
    <section id="pln-recap-section" class="pln-card p-5 sm:p-6" aria-label="Rekapitulasi per Unit PLN">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h2 class="text-base font-bold text-[#084C61]">Rekapitulasi per Unit PLN</h2>
                <p class="mt-0.5 text-xs text-[#647F8C]">
                    Top Unit / Entitas PLN · Realisasi, komposisi &amp; open item — {{ $activePeriodBadge }}
                </p>
            </div>

            <nav class="inline-flex flex-wrap gap-1 rounded-xl bg-[#EDF6F8] p-1" role="tablist" aria-label="Tab rincian segmen PLN">
                <button type="button" role="tab" data-pln-tab="units" aria-selected="true" class="pln-tab-btn is-active">
                    Unit PLN ({{ $units->count() }})
                </button>
                <button type="button" role="tab" data-pln-tab="breakdown" aria-selected="false" class="pln-tab-btn">
                    CO / NR &amp; Layanan
                </button>
                <button type="button" role="tab" data-pln-tab="pipeline" aria-selected="false" class="pln-tab-btn">
                    BAA / SO Open ({{ $totalPipelineDocs }})
                </button>
            </nav>
        </div>

        {{-- TAB 1: REKAPITULASI PER UNIT PLN --}}
        <div data-pln-tab-panel="units" class="mt-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <label class="relative block w-full max-w-xs">
                    <span class="sr-only">Cari unit PLN</span>
                    <svg class="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-[#89A5B2]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                    <input
                        id="pln-unit-search"
                        type="search"
                        placeholder="Cari unit pln..."
                        class="h-10 w-full rounded-xl border border-[#D7E8EE] bg-white pl-10 pr-3.5 text-sm text-[#0F4C5C] outline-none transition placeholder:text-[#89A5B2] focus:border-[#0093B2] focus:ring-2 focus:ring-[#0093B2]/15"
                    >
                </label>

                <div class="flex items-center gap-2">
                    <button id="pln-unit-clear-chip" type="button" class="hidden rounded-xl border border-[#CDE6EE] bg-[#E8F6FA] px-3 py-2 text-xs font-semibold text-[#0B5D73] hover:bg-[#D9F0F6]">
                        Filter: <span data-pln-active-unit-label></span> ✕
                    </button>
                    <label>
                        <span class="sr-only">Jumlah baris per halaman</span>
                        <select id="pln-unit-per-page" class="pln-select h-10 min-w-[96px]">
                            <option value="8" selected>8 / hal</option>
                            <option value="15">15 / hal</option>
                            <option value="all">Semua</option>
                        </select>
                    </label>
                </div>
            </div>

            <div class="mt-4 overflow-x-auto rounded-xl border border-[#E5F1F5]">
                <table class="pln-table">
                    <thead>
                        <tr>
                            <th>UNIT PLN</th>
                            <th class="text-right">PELANGGAN</th>
                            <th class="text-right">TRANSAKSI</th>
                            <th class="text-right">REALISASI</th>
                            <th class="min-w-[170px] text-right">KONTRIBUSI</th>
                            <th class="text-right">AKSI</th>
                        </tr>
                    </thead>
                    <tbody id="pln-unit-tbody">
                        @forelse($units as $unit)
                            @php
                                $unitFloat = (float) $unit->total;
                                $share = $unitsTotalAmountFloat > 0 ? round(($unitFloat / $unitsTotalAmountFloat) * 100, 1) : 0.0;
                                $barColor = $share >= 15 ? 'bg-[#0099B8]' : 'bg-[#F59E0B]';
                                $pctColor = $share >= 15 ? 'text-[#0B5D73]' : 'text-[#D97706]';
                            @endphp
                            <tr
                                data-pln-unit-row
                                data-unit-name="{{ $unit->segmenicon }}"
                                data-unit-customers="{{ (int) ($unit->customer_count ?? 0) }}"
                                data-unit-transactions="{{ (int) ($unit->transaction_count ?? 0) }}"
                                data-unit-amount-short="{{ Currency::formatShort($unit->total) }}"
                                data-unit-amount-full="{{ Currency::format($unit->total) }}"
                                data-unit-share="{{ number_format($share, 1, ',', '.') }}%"
                            >
                                <td>
                                    <p class="font-bold text-[#084C61]">{{ $unit->segmenicon }}</p>
                                    <p class="mt-0.5 text-[11px] text-[#7B99A7]">SEGMENICON · Segmen PLN</p>
                                </td>
                                <td class="text-right font-semibold text-[#0F4C5C] tabular-nums">
                                    {{ number_format((int) ($unit->customer_count ?? 0), 0, ',', '.') }}
                                </td>
                                <td class="text-right text-[#4D6D7B] tabular-nums">
                                    {{ number_format((int) ($unit->transaction_count ?? 0), 0, ',', '.') }}
                                </td>
                                <td class="text-right font-bold text-[#084C61] tabular-nums" title="{{ Currency::format($unit->total) }}">
                                    {{ Currency::formatShort($unit->total) }}
                                </td>
                                <td>
                                    <div class="flex items-center justify-end gap-2.5">
                                        <span class="h-1.5 w-20 overflow-hidden rounded-full bg-[#E5F2F6]">
                                            <span class="block h-full rounded-full {{ $barColor }}" style="width: {{ min(100, max(0, $share)) }}%"></span>
                                        </span>
                                        <span class="w-12 text-right text-xs font-bold tabular-nums {{ $pctColor }}">
                                            {{ number_format($share, 1, ',', '.') }}%
                                        </span>
                                    </div>
                                </td>
                                <td class="text-right">
                                    <button type="button" data-pln-unit-detail class="inline-flex items-center gap-1.5 rounded-lg border border-[#D5E6EC] bg-white px-3 py-1.5 text-xs font-semibold text-[#0B4F6C] transition hover:border-[#0093B2] hover:bg-[#EEF7F9]">
                                        <svg class="size-3.5 text-[#0088A8]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                            <circle cx="12" cy="12" r="3"></circle>
                                        </svg>
                                        <span>Detail</span>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr data-pln-unit-empty-static>
                                <td colspan="6" class="py-10 text-center text-sm text-[#647F8C]">
                                    Belum ada data unit PLN pada periode ini.
                                </td>
                            </tr>
                        @endforelse
                        <tr id="pln-unit-no-match" class="hidden">
                            <td colspan="6" class="py-10 text-center text-sm text-[#647F8C]">
                                Tidak ada unit PLN yang cocok dengan pencarian.
                            </td>
                        </tr>
                    </tbody>
                    @if($units->isNotEmpty())
                        <tfoot>
                            <tr class="border-t border-[#DCEBF0] bg-[#F5FAFC] font-bold text-[#084C61]">
                                <td>Total {{ $units->count() }} unit pln</td>
                                <td class="text-right tabular-nums">{{ number_format($unitsTotalCustomers, 0, ',', '.') }}</td>
                                <td class="text-right tabular-nums">{{ number_format($unitsTotalTransactions, 0, ',', '.') }}</td>
                                <td class="text-right tabular-nums" title="{{ Currency::format($unitsTotalAmount) }}">{{ Currency::formatShort($unitsTotalAmount) }}</td>
                                <td class="text-right tabular-nums">100,0%</td>
                                <td></td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>

            @if($units->isNotEmpty())
                <div class="mt-4 flex flex-wrap items-center justify-between gap-3 text-xs text-[#5B7A88]">
                    <p id="pln-unit-pagination-info">
                        Menampilkan <strong class="text-[#084C61]">1–{{ min(8, $units->count()) }}</strong> dari <strong class="text-[#084C61]">{{ $units->count() }}</strong> data
                    </p>
                    <div id="pln-unit-pagination-controls" class="flex items-center gap-1.5"></div>
                </div>
            @endif
        </div>

        {{-- TAB 2: KOMPOSISI CO / NR & TOP LAYANAN --}}
        <div data-pln-tab-panel="breakdown" class="mt-5 hidden">
            <div class="grid gap-5 xl:grid-cols-2">
                <div class="overflow-hidden rounded-xl border border-[#E5F1F5]">
                    <div class="border-b border-[#E5F1F5] bg-[#F5FAFC] px-4 py-3 text-xs font-bold uppercase tracking-wide text-[#0B4F6C]">
                        Komposisi CO / NR
                    </div>
                    <div class="overflow-x-auto">
                        <table class="pln-table">
                            <thead>
                                <tr>
                                    <th>Kategori</th>
                                    <th class="text-right">Jumlah Transaksi</th>
                                    <th class="text-right">Nilai Realisasi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($details['co_nr'] as $row)
                                    <tr>
                                        <td class="font-bold text-[#084C61]">{{ $row->kategori }}</td>
                                        <td class="text-right tabular-nums">{{ number_format((int) ($row->jumlah ?? 0), 0, ',', '.') }}</td>
                                        <td class="text-right font-bold text-[#084C61] tabular-nums">{{ Currency::format($row->total) }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="py-8 text-center text-sm text-[#647F8C]">Belum ada data komposisi CO / NR pada periode ini.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="overflow-hidden rounded-xl border border-[#E5F1F5]">
                    <div class="border-b border-[#E5F1F5] bg-[#F5FAFC] px-4 py-3 text-xs font-bold uppercase tracking-wide text-[#0B4F6C]">
                        Top Layanan
                    </div>
                    <div class="overflow-x-auto">
                        <table class="pln-table">
                            <thead>
                                <tr>
                                    <th>Nama Layanan</th>
                                    <th class="text-right">Nilai Realisasi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($details['services'] as $row)
                                    <tr>
                                        <td class="font-bold text-[#084C61]">{{ $row->icon_product }}</td>
                                        <td class="text-right font-bold text-[#084C61] tabular-nums">{{ Currency::format($row->total) }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="2" class="py-8 text-center text-sm text-[#647F8C]">Belum ada data layanan pada periode ini.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        {{-- TAB 3: RINCIAN BAA OPEN & SO OPEN --}}
        <div data-pln-tab-panel="pipeline" class="mt-5 hidden">
            <div class="grid gap-5 xl:grid-cols-2">
                <div class="overflow-hidden rounded-xl border border-[#E5F1F5]">
                    <div class="flex items-center justify-between border-b border-[#E5F1F5] bg-[#F5FAFC] px-4 py-3">
                        <span class="text-xs font-bold uppercase tracking-wide text-[#0B4F6C]">Rincian BAA Open ({{ $baaCount }})</span>
                        <span class="text-xs font-bold text-[#0088A8] tabular-nums">{{ Currency::formatShort($metric['baa_open']) }}</span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="pln-table">
                            <thead>
                                <tr>
                                    <th>ID PA</th>
                                    <th>Pelanggan</th>
                                    <th>Layanan</th>
                                    <th class="text-right">Nilai</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($details['baa_open'] as $row)
                                    <tr>
                                        <td class="whitespace-nowrap font-semibold text-[#0B5D73]">{{ $row->id_pa ?: '—' }}</td>
                                        <td class="font-semibold text-[#084C61]">{{ $row->nama_pelanggan ?: '—' }}</td>
                                        <td>{{ $row->layanan ?: '—' }}</td>
                                        <td class="text-right font-bold text-[#084C61] tabular-nums">{{ Currency::format($row->{$valCol}) }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="py-8 text-center text-sm text-[#647F8C]">Tidak ada BAA Open pada segmen PLN.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="overflow-hidden rounded-xl border border-[#E5F1F5]">
                    <div class="flex items-center justify-between border-b border-[#E5F1F5] bg-[#F5FAFC] px-4 py-3">
                        <span class="text-xs font-bold uppercase tracking-wide text-[#0B4F6C]">Rincian SO Open ({{ $soCount }})</span>
                        <span class="text-xs font-bold text-[#D97706] tabular-nums">{{ Currency::formatShort($metric['so_open']) }}</span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="pln-table">
                            <thead>
                                <tr>
                                    <th>ID PA</th>
                                    <th>Pelanggan</th>
                                    <th>Layanan</th>
                                    <th class="text-right">Nilai</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($details['so_open'] as $row)
                                    <tr>
                                        <td class="whitespace-nowrap font-semibold text-[#0B5D73]">{{ $row->id_pa ?: '—' }}</td>
                                        <td class="font-semibold text-[#084C61]">{{ $row->nama_pelanggan ?: '—' }}</td>
                                        <td>{{ $row->layanan ?: '—' }}</td>
                                        <td class="text-right font-bold text-[#084C61] tabular-nums">{{ Currency::format($row->{$valCol}) }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="py-8 text-center text-sm text-[#647F8C]">Tidak ada SO Open pada segmen PLN.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- UNIT DETAIL MODAL --}}
    <div id="pln-unit-modal" class="fixed inset-0 z-50 hidden items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="pln-unit-modal-title">
        <div data-pln-modal-close class="absolute inset-0 bg-[#062E3B]/45 backdrop-blur-[2px]"></div>
        <div class="relative z-10 w-full max-w-md rounded-2xl border border-[#DCEBF0] bg-white p-6 shadow-2xl">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <span class="inline-flex rounded-full bg-[#E3F5F9] px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-[#0A586E]">Detail Unit PLN</span>
                    <h3 id="pln-unit-modal-title" class="mt-2 text-lg font-bold text-[#084C61]">—</h3>
                    <p class="mt-0.5 text-xs text-[#647F8C]">SEGMENICON · {{ $activePeriodBadge }}</p>
                </div>
                <button type="button" data-pln-modal-close class="grid size-8 place-items-center rounded-lg text-[#647F8C] hover:bg-[#EDF6F8] hover:text-[#084C61]" aria-label="Tutup detail">✕</button>
            </div>

            <div class="mt-5 grid grid-cols-2 gap-3">
                <div class="col-span-2 rounded-xl border border-[#E5F2F6] bg-[#F4FAFC] p-4">
                    <p class="text-[11px] font-semibold uppercase tracking-wide text-[#5B7A88]">Total Realisasi</p>
                    <p id="pln-modal-amount-short" class="mt-1 text-xl font-extrabold text-[#084C61] tabular-nums">—</p>
                    <p id="pln-modal-amount-full" class="mt-0.5 text-xs text-[#647F8C] tabular-nums">—</p>
                </div>
                <div class="rounded-xl border border-[#E5F2F6] bg-[#F4FAFC] p-3.5">
                    <p class="text-[11px] font-semibold uppercase tracking-wide text-[#5B7A88]">Pelanggan</p>
                    <p id="pln-modal-customers" class="mt-1 text-base font-bold text-[#084C61] tabular-nums">—</p>
                </div>
                <div class="rounded-xl border border-[#E5F2F6] bg-[#F4FAFC] p-3.5">
                    <p class="text-[11px] font-semibold uppercase tracking-wide text-[#5B7A88]">Kontribusi</p>
                    <p id="pln-modal-share" class="mt-1 text-base font-bold text-[#0088A8] tabular-nums">—</p>
                </div>
                <div class="col-span-2 rounded-xl border border-[#E5F2F6] bg-white p-3.5">
                    <p class="text-[11px] font-semibold uppercase tracking-wide text-[#5B7A88]">Jumlah Baris Transaksi LK</p>
                    <p id="pln-modal-transactions" class="mt-1 text-sm font-bold text-[#084C61] tabular-nums">—</p>
                </div>
            </div>

            <div class="mt-5 flex justify-end">
                <button type="button" data-pln-modal-close class="pln-btn-primary rounded-xl px-4 py-2 text-xs font-semibold text-white">Tutup</button>
            </div>
        </div>
    </div>

    {{-- PAGE FOOTER --}}
    <footer class="pb-2 pt-1 text-xs text-[#7B99A7]">
        © {{ date('Y') }} PT Indonesia Comnets Plus (PLN Icon Plus) · SBU Regional Sumbagsel — Dashboard internal, data bersifat rahasia perusahaan.
    </footer>
</div>
