@extends('layouts.app')

@section('title', 'Laporan Rekap')
@section('breadcrumb', 'Laporan Rekap')
@section('page-heading', 'Laporan Rekap Pendapatan')

@section('content')
    <x-filter-periode :period-label="'Rekap '.ucfirst($type).' · '.$filters['tahun']" :export-query="request()->query()" :latest-import="$latestImport ?? null">
        <form method="GET" class="flex flex-wrap items-end gap-3">
            <div>
                <label class="field-label" for="r-frekuensi">Jenis Laporan</label>
                <select id="r-frekuensi" name="frekuensi" class="select w-36">
                    <option value="mingguan" @selected($type === 'mingguan')>Mingguan</option>
                    <option value="bulanan" @selected($type === 'bulanan')>Bulanan</option>
                    <option value="tahunan" @selected($type === 'tahunan')>Tahunan</option>
                </select>
            </div>
            <div>
                <label class="field-label" for="r-tahun">Tahun</label>
                <select id="r-tahun" name="tahun" class="select w-28">
                    @foreach(array_unique(array_merge($years, [$filters['tahun']])) as $year)
                        <option value="{{ $year }}" @selected($filters['tahun'] === (int) $year)>{{ $year }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="field-label" for="r-bulan">Bulan</label>
                <select id="r-bulan" name="bulan" class="select w-40">
                    <option value="">Semua bulan</option>
                    @foreach($months as $number => $month)
                        <option value="{{ $number }}" @selected($filters['bulan'] === $number)>{{ $month }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="field-label" for="r-segmen">Segmen</label>
                <select id="r-segmen" name="segmen" class="select w-36">
                    <option value="SEMUA" @selected($filters['segmen'] === 'SEMUA')>Semua segmen</option>
                    <option value="PUBLIK" @selected($filters['segmen'] === 'PUBLIK')>Publik</option>
                    <option value="PLN" @selected($filters['segmen'] === 'PLN')>PLN</option>
                </select>
            </div>
            <button type="submit" class="btn btn-primary">
                <x-icon name="filter" class="size-4" />
                Tampilkan
            </button>
        </form>
    </x-filter-periode>

    <section class="card overflow-hidden">
        <div class="card-header">
            <div>
                <h2 class="card-title">Rekap Pendapatan ({{ ucfirst($type) }})</h2>
                <p class="card-sub">Ringkasan Carry Over, New Revenue, Realisasi, Recurring Desember, dan Pipeline.</p>
            </div>
        </div>
        @if($rows->isEmpty())
            <p class="px-5 py-12 text-center text-sm text-muted">Belum ada data untuk laporan ini.</p>
        @else
            <div class="scrollbar-thin overflow-x-auto">
                <table class="table-base">
                    <thead>
                        <tr>
                            @if($type === 'mingguan')
                                <th>Bulan</th>
                                <th>Minggu</th>
                            @elseif($type === 'bulanan')
                                <th>Bulan</th>
                            @else
                                <th>Tahun</th>
                            @endif
                            <th>Segmen</th>
                            <th class="text-right">Carry Over</th>
                            <th class="text-right">New Revenue</th>
                            <th class="text-right">Realisasi</th>
                            <th class="text-right">Recurring Des</th>
                            <th class="text-right">Pipeline</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($rows as $row)
                            <tr>
                                @if($type === 'mingguan')
                                    <td>{{ $months[$row->bulan] }}</td>
                                    <td class="num">Minggu {{ $row->minggu_ke }}</td>
                                @elseif($type === 'bulanan')
                                    <td>{{ $months[$row->bulan] }}</td>
                                @else
                                    <td class="num">{{ $row->tahun }}</td>
                                @endif
                                <td><span class="badge badge-brand">{{ $row->segmen }}</span></td>
                                <td class="num text-right">{{ \App\Support\Currency::format($row->carry_over) }}</td>
                                <td class="num text-right">{{ \App\Support\Currency::format($row->new_revenue) }}</td>
                                <td class="num text-right font-semibold text-ink">{{ \App\Support\Currency::format($row->realisasi) }}</td>
                                <td class="num text-right">{{ \App\Support\Currency::format($row->recurring_des) }}</td>
                                <td class="num text-right">{{ \App\Support\Currency::format($row->pipeline) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
