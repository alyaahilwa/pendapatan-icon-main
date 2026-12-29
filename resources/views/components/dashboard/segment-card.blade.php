@props(['segment', 'year'])

@php
    $segmentName = $segment['segmen'];
    $segmentSlug = strtolower($segmentName);
    $targetValue = (float) $segment['target_rkap'];
    $prognosisWidth = $targetValue > 0 ? min(100, max(0, (float) $segment['prognosis'] / $targetValue * 100)) : 0;
    $asIsWidth = $targetValue > 0 ? min(100, max(0, (float) $segment['as_is'] / $targetValue * 100)) : 0;
    $gaugeValue = min(100, max(0, (float) $segment['persen_pencapaian']));
    $metricDefinitions = [
        'realisasi_2026' => 'Realisasi '.$year,
        'recurring' => 'Recurring',
        'as_is' => 'AS IS',
        'target_rkap' => 'Target RKAP',
        'baa_open' => 'BAA Open',
        'so_open' => 'SO Open',
    ];
@endphp

<article
    class="executive-card p-4 sm:p-5"
    data-segment-card="{{ $segmentName }}"
    data-display-mode="nominal"
    data-segment-total="{{ $segment['target_rkap'] }}"
>
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <p class="text-[0.68rem] font-semibold uppercase tracking-[0.12em] text-slate-500">Segmen</p>
            <h3 class="mt-0.5 text-base font-bold tracking-wide text-[#003A70]">SEGMEN {{ $segmentName }}</h3>
        </div>
        <div class="flex items-center gap-2">
            <span class="rounded-lg border border-[#D0E1F9] bg-[#EBF3FC] px-2.5 py-1 text-[0.68rem] font-bold uppercase tracking-wide text-[#005EB8]">{{ $segmentName }}</span>
            <button
                type="button"
                data-segment-toggle
                aria-pressed="false"
                aria-label="Tampilkan metrik {{ $segmentName }} dalam persentase"
                class="rounded-lg border border-[#D0E1F9] bg-white px-2.5 py-1.5 text-xs font-semibold text-[#005EB8] transition hover:bg-[#F4F8FC] focus:outline-none focus:ring-2 focus:ring-[#00AEEF]/40"
            >Rp <span aria-hidden="true">/</span> %</button>
        </div>
    </div>

    <div class="mt-5 grid grid-cols-[minmax(0,1fr)_minmax(118px,0.72fr)] items-center gap-3 sm:grid-cols-[minmax(0,1fr)_minmax(150px,0.75fr)] sm:gap-5">
        <dl class="grid grid-cols-2 gap-x-3 gap-y-4">
            @foreach($metricDefinitions as $key => $label)
                <div class="min-w-0">
                    <dt class="text-[0.68rem] leading-4 text-slate-500">{{ $label }}</dt>
                    <dd
                        data-segment-metric="{{ $key }}"
                        data-nominal="{{ $segment[$key] }}"
                        data-percent="{{ $segment['relative_percentages'][$key] ?? 0 }}"
                        class="mt-1 break-words text-[0.8rem] font-semibold leading-5 text-[#003A70] tabular-nums sm:text-sm"
                    >{{ \App\Support\Currency::format($segment[$key]) }}</dd>
                    @if($key === 'as_is')
                        <p class="mt-0.5 text-[0.63rem] text-slate-500">% AS IS: <span data-as-is-percent class="tabular-nums">{{ number_format((float) $segment['persen_as_is'], 2, ',', '.') }}%</span></p>
                    @endif
                </div>
            @endforeach
        </dl>

        <div class="min-w-0 border-l border-[#E7EFF8] pl-3 text-center sm:pl-5">
            <svg viewBox="0 0 240 140" class="mx-auto w-full max-w-52 overflow-visible" role="img" aria-label="Pencapaian prognosis {{ $segmentName }} {{ number_format((float) $segment['persen_pencapaian'], 2, ',', '.') }} persen">
                <defs>
                    <linearGradient id="gauge-gradient-{{ $segmentSlug }}" x1="0" y1="0" x2="1" y2="0">
                        <stop offset="0%" stop-color="#005EB8"/>
                        <stop offset="100%" stop-color="#00AEEF"/>
                    </linearGradient>
                </defs>
                <path d="M 22 116 A 98 98 0 0 1 218 116" fill="none" stroke="#E2E8F0" stroke-width="13" stroke-linecap="round"/>
                <path
                    data-gauge-arc
                    class="gauge-arc"
                    d="M 22 116 A 98 98 0 0 1 218 116"
                    fill="none"
                    stroke="url(#gauge-gradient-{{ $segmentSlug }})"
                    stroke-width="13"
                    stroke-linecap="round"
                    stroke-dasharray="{{ number_format($gaugeValue * 3.08, 2, '.', '') }} 308"
                />
                <text data-gauge-value x="120" y="93" text-anchor="middle" class="fill-[#003A70] text-[25px] font-bold tabular-nums">{{ number_format((float) $segment['persen_pencapaian'], 2, ',', '.') }}%</text>
                <text x="120" y="113" text-anchor="middle" class="fill-slate-500 text-[10px] font-medium">Pencapaian target</text>
            </svg>
            <p class="-mt-1 text-[0.65rem] font-medium uppercase tracking-wide text-slate-500">Prognosis Pendapatan</p>
            <p data-segment-prognosis class="mt-1 break-words text-sm font-bold text-[#005EB8] tabular-nums">{{ \App\Support\Currency::format($segment['prognosis']) }}</p>
            <p data-segment-gap class="mt-1 text-[0.65rem] leading-4 text-slate-500">
                @if((float) $segment['gap_target'] > 0)
                    Kurang {{ \App\Support\Currency::formatShort($segment['gap_target']) }} menuju Target
                @else
                    Target tercapai
                @endif
            </p>
        </div>
    </div>

    <div
        class="progress-group relative mt-5 border-t border-[#E7EFF8] pt-4"
        tabindex="0"
        role="img"
        aria-label="Perbandingan prognosis dan realisasi terhadap target RKAP"
        data-progress-group
    >
        <div class="relative h-3 overflow-visible rounded-full bg-[#E2E8F0]">
            <div data-prognosis-bar class="absolute inset-y-0 left-0 rounded-full bg-[#93C5FD]" style="width: {{ number_format($prognosisWidth, 2, '.', '') }}%"></div>
            <div data-asis-bar class="absolute inset-y-0 left-0 rounded-full bg-[#005EB8]" style="width: {{ number_format($asIsWidth, 2, '.', '') }}%"></div>
            <span class="absolute -right-px -top-1 h-5 w-px bg-[#003A70]" aria-hidden="true"></span>
        </div>
        <div class="mt-2 flex justify-between text-[0.62rem] text-slate-500">
            <span>Realisasi AS IS</span>
            <span>Prognosis</span>
            <span>Target RKAP</span>
        </div>

        <div
            id="progress-tooltip-{{ $segmentSlug }}"
            role="tooltip"
            class="progress-tooltip absolute bottom-full left-1/2 z-20 mb-2 w-64 max-w-[calc(100vw-3rem)] rounded-xl border border-[#D0E1F9] bg-white p-3 text-left shadow-[0_10px_30px_rgba(0,58,112,0.14)]"
        >
            <p class="mb-2 text-xs font-bold text-[#003A70]">Rincian {{ $segmentName }}</p>
            <dl class="grid grid-cols-[1fr_auto] gap-x-3 gap-y-1.5 text-[0.68rem] text-slate-500">
                @foreach([
                    'realisasi_2026' => 'Realisasi',
                    'baa_open' => 'BAA Open',
                    'so_open' => 'SO Open',
                    'prognosis' => 'Prognosis',
                    'target_rkap' => 'Target RKAP',
                    'gap_target' => 'Sisa Target',
                ] as $key => $label)
                    <dt>{{ $label }}</dt>
                    <dd data-tooltip-value="{{ $key }}" class="text-right font-semibold text-[#003A70] tabular-nums">
                        {{ \App\Support\Currency::format($segment[$key]) }}
                    </dd>
                @endforeach
            </dl>
        </div>
    </div>
</article>
