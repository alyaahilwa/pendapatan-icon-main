@props(['cards'])

<section aria-label="Indikator utama" class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
    @foreach($cards as $key => $card)
        <article class="executive-card group relative min-h-28 p-4 sm:p-5">
            <div class="flex items-start justify-between gap-4">
                <p data-kpi-label="{{ $key }}" class="text-[0.68rem] font-semibold uppercase tracking-[0.09em] text-slate-500">{{ $card['label'] }}</p>
                <span class="grid size-8 shrink-0 place-items-center rounded-lg bg-[#F4F8FC] text-[#005EB8] transition group-hover:bg-[#EBF3FC]" aria-hidden="true">
                    <svg viewBox="0 0 24 24" class="size-[18px]" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                        @switch($card['icon'])
                            @case('target')
                                <circle cx="12" cy="12" r="8.5"/><circle cx="12" cy="12" r="4.5"/><path d="m12 12 7-7m-3 0h3v3"/>
                                @break
                            @case('calendar')
                                <rect x="3.5" y="5" width="17" height="15" rx="2"/><path d="M7.5 3.5v3M16.5 3.5v3M3.5 9.5h17"/>
                                @break
                            @case('forecast')
                                <path d="M4 18.5h16M5.5 15l4-4 3 2.5 6-7"/><path d="M15 6.5h3.5V10"/>
                                @break
                            @case('contract')
                                <rect x="4" y="4" width="16" height="16" rx="2"/><path d="M8 8h8M8 12h8M8 16h4"/>
                                @break
                            @case('potential')
                                <path d="M12 3.5 14.6 9l5.9.8-4.3 4.2 1 5.9-5.2-2.8-5.2 2.8 1-5.9-4.3-4.2L9.4 9 12 3.5Z"/>
                                @break
                            @default
                                <path d="M4 5h16v14H4zM8 9h8M8 13h5M8 16h8"/>
                        @endswitch
                    </svg>
                </span>
            </div>
            <p data-kpi="{{ $key }}" title="{{ $card['value_title'] ?? '' }}" class="mt-3 break-words text-xl font-bold tracking-tight text-[#003A70] tabular-nums sm:text-[1.35rem]">
                {{ $card['value'] === null ? 'Rp —' : \App\Support\Currency::format($card['value']) }}
            </p>
            @if(!empty($card['description']))
                <p data-kpi-description="{{ $key }}" title="{{ $card['description_title'] ?? '' }}" class="mt-1 text-xs text-slate-600">{{ $card['description'] }}</p>
            @endif
        </article>
    @endforeach
</section>
