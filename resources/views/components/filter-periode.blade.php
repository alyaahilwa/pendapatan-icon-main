@props([
    'periodLabel' => 'Tahun 2026',
    'exportQuery' => [],
    'latestImport' => null,
])

<section class="card p-4 sm:p-5" data-filter-bar data-print-hide>
    <div class="flex flex-col gap-4 2xl:flex-row 2xl:items-end 2xl:justify-between">
        <div class="min-w-0 flex-1">
            {{ $slot }}
        </div>
        <div class="relative shrink-0 self-start 2xl:self-end" data-dropdown>
            <button type="button" class="btn btn-outline" data-dropdown-toggle aria-haspopup="menu" aria-expanded="false">
                <x-icon name="download" class="size-4" />
                <span>Export Laporan</span>
                <x-icon name="chevron-down" class="size-4 opacity-70" />
            </button>
            <div class="dropdown-menu left-0 right-auto hidden w-64 2xl:left-auto 2xl:right-0" data-dropdown-menu role="menu">
                <p class="px-3 pb-2 pt-1 text-[11px] leading-snug text-muted">
                    Mengikuti filter aktif:<br>
                    <b class="text-ink">{{ $periodLabel }}</b>
                </p>
                <button type="button" role="menuitem" class="dropdown-item" data-dropdown-item data-print-report>
                    <span class="grid size-8 shrink-0 place-items-center rounded-lg bg-rose-50 text-rose-600">
                        <x-icon name="file-text" class="size-4" />
                    </span>
                    <span>
                        <span class="block font-semibold">Export PDF</span>
                        <span class="text-[11px] text-muted">Laporan siap cetak</span>
                    </span>
                </button>
                <a href="{{ route('reports.export', $exportQuery) }}" role="menuitem" class="dropdown-item" data-dropdown-item>
                    <span class="grid size-8 shrink-0 place-items-center rounded-lg bg-emerald-50 text-emerald-600">
                        <x-icon name="file-spreadsheet" class="size-4" />
                    </span>
                    <span>
                        <span class="block font-semibold">Export Excel</span>
                        <span class="text-[11px] text-muted">Tabel detail (.csv)</span>
                    </span>
                </a>
            </div>
        </div>
    </div>
    <div class="mt-4 flex flex-wrap items-center gap-x-3 gap-y-2 border-t border-line pt-3 text-xs text-muted">
        <span class="inline-flex items-center gap-1.5">
            <x-icon name="calendar" class="size-3.5" />
            Periode aktif:
        </span>
        <span class="badge badge-brand num">{{ $periodLabel }}</span>
        <span class="hidden h-3 w-px bg-line sm:block"></span>
        <span class="inline-flex items-center gap-1.5">
            <x-icon name="refresh-cw" class="size-3.5" />
            @if($latestImport)
                Data diperbarui {{ ($latestImport->completed_at ?? $latestImport->created_at)?->format('d/m/Y H:i') }} WIB
            @else
                Belum ada upload data
            @endif
        </span>
    </div>
</section>
