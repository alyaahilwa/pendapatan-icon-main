@props(['segments', 'year'])

@php
    $bySegment = collect($segments)->keyBy('segmen');
    $ordered = [
        'PUBLIK' => [
            'title' => 'Segmen Publik',
            'sub' => 'Pemerintah, industri & institusi non-PLN',
            'icon' => 'building-2',
            'tile' => 'bg-soft/60 text-brand-700',
            'route' => route('segment.publik', ['tahun' => $year]),
            'data' => $bySegment->get('PUBLIK'),
        ],
        'PLN' => [
            'title' => 'Segmen PLN',
            'sub' => 'Unit & anak perusahaan grup PLN',
            'icon' => 'zap',
            'tile' => 'bg-ice text-brand-700',
            'route' => route('segment.pln', ['tahun' => $year]),
            'data' => $bySegment->get('PLN'),
        ],
    ];
@endphp

<section class="grid grid-cols-1 gap-5 xl:grid-cols-2" aria-label="Rincian per segmen">
    @foreach($ordered as $segKey => $meta)
        @php
            $seg = $meta['data'];
            $slug = strtolower($segKey);
        @endphp
        @if($seg)
            @php
                $gaugeValue = min(100, max(0, (float) $seg['persen_pencapaian']));
                $targetValue = (float) $seg['target_rkap'];
                $prognosisWidth = $targetValue > 0 ? min(100, max(0, (float) $seg['prognosis'] / $targetValue * 100)) : 0;
                $asIsWidth = $targetValue > 0 ? min(100, max(0, (float) $seg['as_is'] / $targetValue * 100)) : 0;
                $tiles = [
                    ['key' => 'realisasi_2026', 'label' => 'Realisasi', 'tag' => 'real', 'note' => null, 'isPct' => false],
                    ['key' => 'recurring', 'label' => 'Recurring', 'tag' => null, 'note' => 'Belum terealisasi', 'isPct' => false],
                    ['key' => 'as_is', 'label' => 'As Is', 'tag' => null, 'note' => 'Realisasi + Recurring', 'isPct' => false],
                    ['key' => 'target_rkap', 'label' => 'Target RKAP', 'tag' => null, 'note' => 'Target '.$year, 'isPct' => false],
                    ['key' => 'persen_as_is', 'label' => '% As Is', 'tag' => null, 'note' => 'As Is ÷ Target', 'isPct' => true],
                    ['key' => 'baa_open', 'label' => 'BAA Open', 'tag' => null, 'note' => 'Pipeline BAA', 'isPct' => false],
                    ['key' => 'so_open', 'label' => 'SO Open', 'tag' => null, 'note' => 'Pipeline SO', 'isPct' => false],
                    ['key' => 'prognosis', 'label' => 'Prognosa '.$year, 'tag' => 'proj', 'note' => null, 'isPct' => false],
                    ['key' => 'persen_pencapaian', 'label' => '% Pencapaian', 'tag' => null, 'note' => 'Prognosa ÷ Target', 'isPct' => true],
                ];
            @endphp
            <section class="card flex h-full flex-col" data-segment-card="{{ $segKey }}" aria-label="{{ $meta['title'] }}">
                <div class="card-header">
                    <div class="flex items-center gap-3">
                        <span class="grid size-10 shrink-0 place-items-center rounded-xl {{ $meta['tile'] }}">
                            <x-icon :name="$meta['icon']" class="size-5" />
                        </span>
                        <div>
                            <h2 class="card-title">{{ $meta['title'] }}</h2>
                            <p class="card-sub">{{ $meta['sub'] }} · Jan–Des <span data-summary-year>{{ $year }}</span></p>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <div class="seg" role="tablist" aria-label="Tampilan {{ $meta['title'] }}">
                            <button type="button" role="tab" data-seg-tab="{{ $segKey }}" data-seg-target="capaian" aria-selected="true" class="seg-btn is-active">
                                Capaian
                            </button>
                            <button type="button" role="tab" data-seg-tab="{{ $segKey }}" data-seg-target="tren" aria-selected="false" class="seg-btn">
                                Tren
                            </button>
                        </div>
                        <a href="{{ $meta['route'] }}" class="btn btn-outline btn-sm">
                            Lihat Detail
                            <x-icon name="arrow-up-right" class="size-3.5" />
                        </a>
                    </div>
                </div>

                {{-- TAB 1: Capaian (Ringkasan Metrik + Gauge Pencapaian Target) --}}
                <div data-seg-panel="{{ $segKey }}-capaian" class="flex flex-1 flex-col gap-4 p-5">
                    <div class="grid items-center gap-4 rounded-2xl border border-line bg-ice/50 p-4 sm:grid-cols-[minmax(0,1fr)_200px]">
                        <div class="min-w-0">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-muted">Prognosa Pendapatan <span data-summary-year>{{ $year }}</span></p>
                            <p data-segment-prognosis title="{{ \App\Support\Currency::format($seg['prognosis']) }}" class="num mt-1 truncate text-2xl font-extrabold text-ink">
                                {{ \App\Support\Currency::formatShort($seg['prognosis']) }}
                            </p>
                            <p data-segment-gap class="mt-1 text-xs font-medium text-muted">
                                @if((float) $seg['gap_target'] > 0)
                                    Kurang <b class="num text-ink">{{ \App\Support\Currency::formatShort($seg['gap_target']) }}</b> menuju Target RKAP
                                @else
                                    Target RKAP tercapai
                                @endif
                            </p>
                            <div class="mt-3">
                                <div class="relative h-2.5 overflow-hidden rounded-full bg-soft/70">
                                    <div data-prognosis-bar class="absolute inset-y-0 left-0 rounded-full bg-[#4DBFD0]" style="width: {{ number_format($prognosisWidth, 2, '.', '') }}%"></div>
                                    <div data-asis-bar class="absolute inset-y-0 left-0 rounded-full bg-brand-700" style="width: {{ number_format($asIsWidth, 2, '.', '') }}%"></div>
                                </div>
                                <div class="mt-1.5 flex justify-between text-[10px] font-medium text-muted">
                                    <span>As Is</span>
                                    <span>Prognosa</span>
                                    <span>Target</span>
                                </div>
                            </div>
                        </div>

                        <div class="text-center">
                            <svg viewBox="0 0 240 135" class="mx-auto w-full max-w-[190px] overflow-visible" role="img" aria-label="Pencapaian {{ $meta['title'] }} {{ number_format((float) $seg['persen_pencapaian'], 2, ',', '.') }} persen">
                                <defs>
                                    <linearGradient id="gauge-grad-{{ $slug }}" x1="0" y1="0" x2="1" y2="0">
                                        <stop offset="0%" stop-color="#035B71"/>
                                        <stop offset="100%" stop-color="#00A2B9"/>
                                    </linearGradient>
                                </defs>
                                <path d="M 22 114 A 98 98 0 0 1 218 114" fill="none" stroke="#D8EEF2" stroke-width="14" stroke-linecap="round"/>
                                <path
                                    data-gauge-arc
                                    d="M 22 114 A 98 98 0 0 1 218 114"
                                    fill="none"
                                    stroke="url(#gauge-grad-{{ $slug }})"
                                    stroke-width="14"
                                    stroke-linecap="round"
                                    stroke-dasharray="{{ number_format($gaugeValue * 3.08, 2, '.', '') }} 308"
                                    style="transition: stroke-dasharray 650ms cubic-bezier(0.22, 1, 0.36, 1);"
                                />
                                <text data-gauge-value x="120" y="92" text-anchor="middle" class="fill-[#035B71] text-[26px] font-extrabold tabular-nums">{{ number_format((float) $seg['persen_pencapaian'], 2, ',', '.') }}%</text>
                                <text x="120" y="112" text-anchor="middle" class="fill-[#4A7482] text-[10px] font-semibold">Pencapaian target</text>
                            </svg>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                        @foreach($tiles as $tile)
                            <div class="flex min-w-0 flex-col rounded-xl bg-ice/70 px-3.5 py-3">
                                <p class="truncate text-[11px] font-medium text-muted" title="{{ $tile['label'] }}">{{ $tile['label'] }}</p>
                                <p
                                    data-segment-metric="{{ $tile['key'] }}"
                                    @if(! $tile['isPct']) title="{{ \App\Support\Currency::format($seg[$tile['key']]) }}" @endif
                                    class="num mt-0.5 truncate text-base font-bold text-ink"
                                >
                                    {{ $tile['isPct'] ? number_format((float) $seg[$tile['key']], 2, ',', '.').'%' : \App\Support\Currency::formatShort($seg[$tile['key']]) }}
                                </p>
                                <div class="mt-1.5 flex min-h-[18px] flex-wrap items-center gap-1.5">
                                    @if($tile['tag'] === 'real')
                                        <span class="tag-real">Terealisasi</span>
                                    @elseif($tile['tag'] === 'proj')
                                        <span class="tag-proj">Proyeksi</span>
                                    @elseif($tile['note'])
                                        <span class="text-[10px] leading-tight text-muted">{{ $tile['note'] }}</span>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- TAB 2: Tren Bulanan Full-Width --}}
                <div data-seg-panel="{{ $segKey }}-tren" class="hidden flex-1 flex-col p-5">
                    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <p class="text-sm font-bold text-ink">Tren Pendapatan Bulanan <span data-summary-year>{{ $year }}</span></p>
                            <p class="text-xs text-muted">
                                Target RKAP: <b class="num text-ink" data-segment-target-label>{{ \App\Support\Currency::format($seg['target_rkap']) }}</b>
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px] font-medium text-muted">
                            <span class="inline-flex items-center gap-1.5">
                                <span class="size-2.5 rounded-[3px] {{ $segKey === 'PUBLIK' ? 'bg-brand-700' : 'bg-brand' }}"></span>
                                Terealisasi
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <span class="size-2.5 rounded-[3px] border border-[#4DBFD0] bg-[repeating-linear-gradient(135deg,#4DBFD0_0_1.5px,#E6F6F8_1.5px_4px)]"></span>
                                Recurring
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <span class="h-0 w-4 border-t-2 border-dashed border-amber-600"></span>
                                Proyeksi
                            </span>
                        </div>
                    </div>
                    <div class="relative min-h-[300px] flex-1">
                        <canvas id="brk-{{ $slug }}" role="img" aria-label="Grafik tren bulanan {{ $meta['title'] }}"></canvas>
                    </div>
                </div>
            </section>
        @endif
    @endforeach
</section>
