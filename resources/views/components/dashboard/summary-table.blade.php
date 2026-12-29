@props(['segments', 'total', 'year'])

<section class="executive-card overflow-hidden">
    <div class="border-b border-[#E7EFF8] px-4 py-4 sm:px-5">
        <h3 class="text-sm font-bold uppercase tracking-[0.08em] text-[#003A70]">REKAPITULASI GABUNGAN (TOTAL)</h3>
        <p class="mt-1 text-xs text-slate-500">Realisasi dan prognosa pendapatan tahun <span data-summary-year>{{ $year }}</span></p>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full min-w-[1080px] border-collapse text-left text-xs">
            <thead class="bg-[#F4F8FC] text-[0.63rem] uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-3 py-3 font-semibold">Segmen</th>
                    <th class="px-3 py-3 text-right font-semibold">Realisasi <span data-summary-year>{{ $year }}</span></th>
                    <th class="px-3 py-3 text-right font-semibold">Recurring</th>
                    <th class="px-3 py-3 text-right font-semibold">AS IS</th>
                    <th class="px-3 py-3 text-right font-semibold">Target RKAP</th>
                    <th class="px-3 py-3 text-right font-semibold">% AS IS</th>
                    <th class="px-3 py-3 text-right font-semibold">BAA Open</th>
                    <th class="px-3 py-3 text-right font-semibold">SO Open</th>
                    <th class="px-3 py-3 text-right font-semibold">Prognosis</th>
                    <th class="px-3 py-3 text-right font-semibold">% Pencapaian</th>
                </tr>
            </thead>
            <tbody>
                @foreach($segments as $row)
                    <tr data-summary-row="{{ $row['segmen'] }}" class="border-t border-[#E7EFF8] transition hover:bg-[#F8FAFC]">
                        <td class="px-3 py-3 font-semibold text-[#003A70]">{{ $row['segmen'] }}</td>
                        @foreach(['realisasi_2026', 'recurring', 'as_is', 'target_rkap'] as $column)
                            <td data-summary-value="{{ $column }}" class="px-3 py-3 text-right text-slate-600 tabular-nums">{{ \App\Support\Currency::format($row[$column]) }}</td>
                        @endforeach
                        <td data-summary-value="persen_as_is" class="px-3 py-3 text-right text-slate-600 tabular-nums">{{ number_format((float) $row['persen_as_is'], 2, ',', '.') }}%</td>
                        @foreach(['baa_open', 'so_open'] as $column)
                            <td data-summary-value="{{ $column }}" class="px-3 py-3 text-right text-slate-600 tabular-nums">{{ \App\Support\Currency::format($row[$column]) }}</td>
                        @endforeach
                        <td data-summary-value="prognosis" class="px-3 py-3 text-right font-semibold text-[#003A70] tabular-nums">{{ \App\Support\Currency::format($row['prognosis']) }}</td>
                        <td data-summary-value="persen_pencapaian" class="px-3 py-3 text-right font-semibold text-[#005EB8] tabular-nums">{{ number_format((float) $row['persen_pencapaian'], 2, ',', '.') }}%</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr data-summary-row="TOTAL" class="border-t border-[#D0E1F9] bg-[#EBF3FC] font-semibold text-[#003A70]">
                    <td class="px-3 py-3">TOTAL</td>
                    @foreach(['realisasi_2026', 'recurring', 'as_is', 'target_rkap'] as $column)
                        <td data-summary-value="{{ $column }}" class="px-3 py-3 text-right tabular-nums">{{ \App\Support\Currency::format($total[$column]) }}</td>
                    @endforeach
                    <td data-summary-value="persen_as_is" class="px-3 py-3 text-right tabular-nums">{{ number_format((float) $total['persen_as_is'], 2, ',', '.') }}%</td>
                    @foreach(['baa_open', 'so_open'] as $column)
                        <td data-summary-value="{{ $column }}" class="px-3 py-3 text-right tabular-nums">{{ \App\Support\Currency::format($total[$column]) }}</td>
                    @endforeach
                    <td data-summary-value="prognosis" class="px-3 py-3 text-right tabular-nums">{{ \App\Support\Currency::format($total['prognosis']) }}</td>
                    <td data-summary-value="persen_pencapaian" class="px-3 py-3 text-right tabular-nums">{{ number_format((float) $total['persen_pencapaian'], 2, ',', '.') }}%</td>
                </tr>
            </tfoot>
        </table>
    </div>
</section>
