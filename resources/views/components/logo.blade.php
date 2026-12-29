@props(['size' => 'sm', 'lockup' => false])

@php
    $heightClass = $size === 'lg' ? 'h-14' : 'h-10';
@endphp

@if($lockup)
    <div class="flex items-center gap-3">
        <img src="{{ asset('img/logo-pln-iconplus.webp') }}" alt="PLN Icon Plus" draggable="false" class="{{ $heightClass }} w-auto shrink-0 select-none object-contain">
        <div class="border-l border-line pl-3 leading-tight">
            <p class="text-[11px] font-semibold text-ink">SBU Regional</p>
            <p class="text-[11px] font-medium text-muted">Sumbagsel</p>
        </div>
    </div>
@else
    <img src="{{ asset('img/logo-pln-iconplus.webp') }}" alt="PLN Icon Plus" draggable="false" class="{{ $heightClass }} w-auto shrink-0 select-none object-contain">
@endif
