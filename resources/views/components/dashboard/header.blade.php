@props(['year', 'years', 'totalPrognosis'])

<header class="flex flex-col justify-between gap-5 border-b border-[#D0E1F9] pb-6 sm:flex-row sm:items-center">
    <div class="max-w-3xl">
        <p class="text-xs font-bold uppercase tracking-[0.16em] text-[#005EB8]">Ringkasan eksekutif</p>
        <h2 class="mt-1 text-xl font-bold tracking-tight text-[#003A70] sm:text-2xl">
            REALISASI &amp; PROGNOSA PENDAPATAN GABUNGAN
        </h2>
        <p class="mt-2 text-sm leading-6 text-slate-500">
            Angka dihitung dari transaksi LK, layanan aktif, BAA Open, SO Open, dan target RKAP.
        </p>
    </div>
    <div class="flex flex-wrap items-center gap-2">
        <label class="inline-flex items-center gap-2 rounded-full border border-[#D0E1F9] bg-white px-3 py-2 text-xs font-semibold tracking-wide text-[#003A70] shadow-sm">
            <span>TAHUN</span>
            <select id="revenue-year-picker" aria-label="Pilih tahun laporan" class="cursor-pointer bg-transparent font-bold text-[#005EB8] outline-none">
                @foreach($years as $availableYear)
                    <option value="{{ $availableYear }}" @selected((int) $year === (int) $availableYear)>{{ $availableYear }}</option>
                @endforeach
            </select>
        </label>
        <span class="inline-flex items-center rounded-full border border-[#D0E1F9] bg-[#F4F8FC] px-3 py-2 text-xs font-semibold text-[#003A70]">
            Total Prognosa:
            <span id="revenue-header-total" class="ml-1 tabular-nums">{{ $totalPrognosis === null ? 'Rp —' : \App\Support\Currency::formatShort($totalPrognosis) }}</span>
        </span>
    </div>
</header>
