@props([
    'label',
    'value',
    'icon' => 'chart-column',
    'tone' => 'brand',
    'badge' => null,
    'sub' => null,
    'title' => null,
    'subTitle' => null,
    'kpiKey' => null,
])

@php
    $tones = [
        'brand' => 'bg-ice text-brand-700',
        'emerald' => 'bg-emerald-50 text-emerald-600',
        'amber' => 'bg-amber-50 text-amber-600',
        'violet' => 'bg-soft/60 text-brand-700',
        'sky' => 'bg-ice text-brand-700',
        'slate' => 'bg-slate-100 text-slate-600',
    ];
    $iconTone = $tones[$tone] ?? $tones['brand'];

    $edgeClass = match($badge) {
        'real', 'asis' => 'before:bg-emerald-500',
        'proj', 'potensi' => 'before:bg-[repeating-linear-gradient(90deg,#f59e0b_0_8px,transparent_8px_13px)]',
        'pipeline' => 'before:bg-sky-500',
        'estimasi' => 'before:bg-teal-500',
        default => 'before:bg-transparent',
    };
@endphp

<article class="card relative flex min-w-0 flex-col gap-3 overflow-hidden p-5 before:absolute before:inset-x-0 before:top-0 before:h-[3px] {{ $edgeClass }}" @if($title) title="{{ $title }}" @endif>
    <div class="flex items-start justify-between gap-2">
        <span class="grid size-10 shrink-0 place-items-center rounded-xl {{ $iconTone }}">
            <x-icon :name="$icon" class="size-5" />
        </span>
        @if($badge === 'real')
            <span class="tag-real"><x-icon name="check" class="size-3" />Terealisasi</span>
        @elseif($badge === 'asis')
            <span class="tag-asis">As Is</span>
        @elseif($badge === 'proj')
            <span class="tag-proj"><x-icon name="trending-up" class="size-3" />Proyeksi</span>
        @elseif($badge === 'potensi')
            <span class="tag-proj">Potensi</span>
        @elseif($badge === 'pipeline')
            <span class="tag-pipeline">Pipeline</span>
        @elseif($badge === 'estimasi')
            <span class="tag-est">Estimasi</span>
        @endif
    </div>
    <div class="min-w-0">
        <p @if($kpiKey) data-kpi-label="{{ $kpiKey }}" @endif class="text-xs font-medium text-muted">{{ $label }}</p>
        <p @if($kpiKey) data-kpi="{{ $kpiKey }}" @endif @if($title) title="{{ $title }}" @endif class="num mt-1 truncate text-[22px] font-bold leading-tight tracking-tight text-ink">
            {{ $value }}
        </p>
    </div>
    @if($sub)
        <p @if($kpiKey) data-kpi-description="{{ $kpiKey }}" @endif @if($subTitle) title="{{ $subTitle }}" @endif class="num mt-auto border-t border-line pt-3 text-xs text-muted">
            {!! $sub !!}
        </p>
    @endif
</article>
