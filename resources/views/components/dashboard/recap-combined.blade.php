@props(['segments', 'total', 'year'])

@php
    $bySegment = collect($segments)->keyBy('segmen');
    $rows = array_values(array_filter([
        $bySegment->get('PUBLIK'),
        $bySegment->get('PLN'),
    ]));
@endphp

<section class="card overflow-hidden" id="rekap-gabungan">
    <div class="card-header">
        <div>
            <h2 class="card-title">Rekapitulasi Gabungan (Total)</h2>
            <p class="card-sub">Segmen Publik + Segmen PLN · Jan–Des <span data-summary-year>{{ $year }}</span></p>
        </div>
        <span class="tag-proj">Termasuk proyeksi</span>
    </div>
    <div class="scrollbar-thin overflow-x-auto">
        <table class="table-base min-w-[1040px]">
            <thead>
                <tr>
                    <th>Segmen</th>
                    <th class="text-right">Target RKAP</th>
                    <th class="text-right">Realisasi <span data-summary-year>{{ $year }}</span></th>
                    <th class="text-right">Recurring</th>
                    <th class="text-right">As Is</th>
                    <th class="text-right">% As Is</th>
                    <th class="text-right">BAA Open</th>
                    <th class="text-right">SO Open</th>
                    <th class="text-right">Prognosa <span data-summary-year>{{ $year }}</span></th>
                    <th class="text-right">% Pencapaian</th>
                </tr>
            </thead>
            <tbody>
                @foreach($rows as $row)
                    @php
                        $dotTone = $row['segmen'] === 'PUBLIK' ? 'bg-brand-700' : 'bg-brand';
                        $label = $row['segmen'] === 'PUBLIK' ? 'Segmen Publik' : 'Segmen PLN';
                    @endphp
                    <tr data-summary-row="{{ $row['segmen'] }}">
                        <td>
                            <span class="inline-flex items-center gap-2">
                                <span class="size-2.5 rounded-sm {{ $dotTone }}"></span>
                                <span class="font-semibold text-ink">{{ $label }}</span>
                            </span>
                        </td>
                        <td data-summary-value="target_rkap" title="{{ \App\Support\Currency::format($row['target_rkap']) }}" class="num text-right">{{ \App\Support\Currency::formatShort($row['target_rkap']) }}</td>
                        <td data-summary-value="realisasi_2026" title="{{ \App\Support\Currency::format($row['realisasi_2026']) }}" class="num text-right">{{ \App\Support\Currency::formatShort($row['realisasi_2026']) }}</td>
                        <td data-summary-value="recurring" title="{{ \App\Support\Currency::format($row['recurring']) }}" class="num text-right">{{ \App\Support\Currency::formatShort($row['recurring']) }}</td>
                        <td data-summary-value="as_is" title="{{ \App\Support\Currency::format($row['as_is']) }}" class="num text-right font-semibold text-ink">{{ \App\Support\Currency::formatShort($row['as_is']) }}</td>
                        <td data-summary-value="persen_as_is" class="num text-right">{{ number_format((float) $row['persen_as_is'], 2, ',', '.') }}%</td>
                        <td data-summary-value="baa_open" title="{{ \App\Support\Currency::format($row['baa_open']) }}" class="num text-right">{{ \App\Support\Currency::formatShort($row['baa_open']) }}</td>
                        <td data-summary-value="so_open" title="{{ \App\Support\Currency::format($row['so_open']) }}" class="num text-right">{{ \App\Support\Currency::formatShort($row['so_open']) }}</td>
                        <td data-summary-value="prognosis" title="{{ \App\Support\Currency::format($row['prognosis']) }}" class="num text-right font-semibold text-amber-700">{{ \App\Support\Currency::formatShort($row['prognosis']) }}</td>
                        <td data-summary-value="persen_pencapaian" class="num text-right font-semibold text-brand-700">{{ number_format((float) $row['persen_pencapaian'], 2, ',', '.') }}%</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr data-summary-row="TOTAL" class="bg-ice/60 font-semibold text-ink">
                    <td>
                        <span class="inline-flex items-center gap-2">
                            <span class="size-2.5 rounded-sm bg-brand-900"></span>
                            <span>Total Gabungan</span>
                        </span>
                    </td>
                    <td data-summary-value="target_rkap" title="{{ \App\Support\Currency::format($total['target_rkap']) }}" class="num text-right">{{ \App\Support\Currency::formatShort($total['target_rkap']) }}</td>
                    <td data-summary-value="realisasi_2026" title="{{ \App\Support\Currency::format($total['realisasi_2026']) }}" class="num text-right">{{ \App\Support\Currency::formatShort($total['realisasi_2026']) }}</td>
                    <td data-summary-value="recurring" title="{{ \App\Support\Currency::format($total['recurring']) }}" class="num text-right">{{ \App\Support\Currency::formatShort($total['recurring']) }}</td>
                    <td data-summary-value="as_is" title="{{ \App\Support\Currency::format($total['as_is']) }}" class="num text-right">{{ \App\Support\Currency::formatShort($total['as_is']) }}</td>
                    <td data-summary-value="persen_as_is" class="num text-right">{{ number_format((float) $total['persen_as_is'], 2, ',', '.') }}%</td>
                    <td data-summary-value="baa_open" title="{{ \App\Support\Currency::format($total['baa_open']) }}" class="num text-right">{{ \App\Support\Currency::formatShort($total['baa_open']) }}</td>
                    <td data-summary-value="so_open" title="{{ \App\Support\Currency::format($total['so_open']) }}" class="num text-right">{{ \App\Support\Currency::formatShort($total['so_open']) }}</td>
                    <td data-summary-value="prognosis" title="{{ \App\Support\Currency::format($total['prognosis']) }}" class="num text-right text-amber-700">{{ \App\Support\Currency::formatShort($total['prognosis']) }}</td>
                    <td data-summary-value="persen_pencapaian" class="num text-right text-brand-700">{{ number_format((float) $total['persen_pencapaian'], 2, ',', '.') }}%</td>
                </tr>
            </tfoot>
        </table>
    </div>
</section>
