@extends('layouts.app')

@section('title', 'Laporan Rekap')
@section('page-heading', 'Laporan rekap pendapatan')

@section('content')
    <section class="mb-7 flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <h2 class="text-2xl font-bold tracking-tight text-slate-900">Rekap pendapatan</h2>
            <p class="mt-1 text-sm text-slate-500">Lihat ringkasan mingguan, bulanan, atau tahunan.</p>
        </div>
        <form method="GET" class="print-hidden grid grid-cols-2 gap-3 rounded-2xl border border-slate-200 bg-white p-3 sm:grid-cols-4">
            <label class="text-xs font-medium text-slate-500">Jenis laporan
                <select name="frekuensi" class="filter-select">
                    <option value="mingguan" @selected($type === 'mingguan')>Mingguan</option>
                    <option value="bulanan" @selected($type === 'bulanan')>Bulanan</option>
                    <option value="tahunan" @selected($type === 'tahunan')>Tahunan</option>
                </select>
            </label>
            <label class="text-xs font-medium text-slate-500">Tahun
                <select name="tahun" class="filter-select">
                    @foreach(array_unique(array_merge($years, [$filters['tahun']])) as $year)
                        <option value="{{ $year }}" @selected($filters['tahun'] === (int) $year)>{{ $year }}</option>
                    @endforeach
                </select>
            </label>
            <label class="text-xs font-medium text-slate-500">Bulan
                <select name="bulan" class="filter-select">
                    <option value="">Semua bulan</option>
                    @foreach($months as $number => $month)
                        <option value="{{ $number }}" @selected($filters['bulan'] === $number)>{{ $month }}</option>
                    @endforeach
                </select>
            </label>
            <label class="text-xs font-medium text-slate-500">Segmen
                <select name="segmen" class="filter-select">
                    <option value="SEMUA" @selected($filters['segmen'] === 'SEMUA')>Semua segmen</option>
                    <option value="PUBLIK" @selected($filters['segmen'] === 'PUBLIK')>Publik</option>
                    <option value="PLN" @selected($filters['segmen'] === 'PLN')>PLN</option>
                </select>
            </label>
            <button class="self-end rounded-xl bg-[#0F4C5C] px-4 py-2.5 text-sm font-semibold text-white">Tampilkan</button>
        </form>
        <div class="print-hidden flex flex-wrap gap-2">
            <button type="button" data-print-report class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Cetak / Simpan PDF</button>
            <a href="{{ route('reports.export', request()->query()) }}" class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-center text-sm font-semibold text-slate-700 hover:bg-slate-50">Export CSV</a>
        </div>
    </section>

    <section class="panel overflow-hidden">
        @if($rows->isEmpty())
            <p class="rounded-xl bg-slate-50 px-4 py-10 text-center text-sm text-slate-500">Belum ada data untuk laporan ini.</p>
        @else
            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            @if($type === 'mingguan')<th>Bulan</th><th>Minggu</th>
                            @elseif($type === 'bulanan')<th>Bulan</th>
                            @else<th>Tahun</th>@endif
                            <th>Segmen</th><th>Carry Over</th><th>New Revenue</th><th>Realisasi</th><th>Recurring Des</th><th>Pipeline</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($rows as $row)
                            <tr>
                                @if($type === 'mingguan')<td>{{ $months[$row->bulan] }}</td><td>Minggu {{ $row->minggu_ke }}</td>
                                @elseif($type === 'bulanan')<td>{{ $months[$row->bulan] }}</td>
                                @else<td>{{ $row->tahun }}</td>@endif
                                <td><span class="rounded-full bg-[#E6F4F1] px-2.5 py-1 text-xs font-semibold text-[#0F4C5C]">{{ $row->segmen }}</span></td>
                                <td>{{ \App\Support\Currency::format($row->carry_over) }}</td>
                                <td>{{ \App\Support\Currency::format($row->new_revenue) }}</td>
                                <td class="font-semibold">{{ \App\Support\Currency::format($row->realisasi) }}</td>
                                <td>{{ \App\Support\Currency::format($row->recurring_des) }}</td>
                                <td>{{ \App\Support\Currency::format($row->pipeline) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
