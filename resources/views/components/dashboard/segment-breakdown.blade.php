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
        @endphp
        @if($seg)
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
                    <a href="{{ $meta['route'] }}" class="btn btn-outline btn-sm">
                        Lihat Detail
                        <x-icon name="arrow-up-right" class="size-3.5" />
                    </a>
                </div>

                <div class="grid grid-cols-2 gap-3 px-5 pt-4 sm:grid-cols-3">
                    @php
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

                <div class="mt-4 flex flex-wrap items-center gap-x-4 gap-y-2 border-t border-line px-5 pt-4 text-xs font-medium text-muted">
                    <span class="inline-flex items-center gap-2">
                        <span class="size-3 rounded-[4px] {{ $segKey === 'PUBLIK' ? 'bg-brand-700' : 'bg-brand' }}"></span>
                        Terealisasi
                    </span>
                    <span class="inline-flex items-center gap-2">
                        <span class="size-3 rounded-[4px] border border-[#4DBFD0] bg-[repeating-linear-gradient(135deg,#4DBFD0_0_1.5px,#E6F6F8_1.5px_4px)]"></span>
                        Recurring
                    </span>
                    <span class="inline-flex items-center gap-2">
                        <span class="h-0 w-5 border-t-2 border-dashed border-amber-600"></span>
                        Proyeksi
                    </span>
                </div>
                <div class="relative h-[250px] px-3 pb-4 pt-3 sm:px-5">
                    <canvas id="brk-{{ strtolower($segKey) }}" role="img" aria-label="Grafik ringkas {{ $meta['title'] }}"></canvas>
                </div>
            </section>
        @endif
    @endforeach
</section>
