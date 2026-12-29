@extends('layouts.app')

@section('title', 'Target RKAP')
@section('page-heading', 'Target RKAP')

@section('content')
    <section class="mx-auto max-w-5xl">
        <div class="mb-7">
            <h2 class="text-2xl font-bold tracking-tight text-slate-900">Kelola target pendapatan</h2>
            <p class="mt-1 text-sm text-slate-500">Target unik per segmen dan periode; nilai yang disimpan sebelumnya akan diperbarui, bukan digandakan.</p>
        </div>

        @if(session('success'))
            <div role="status" class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
        @endif
        @if($errors->any())
            <div role="alert" class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('admin.targets.store') }}" class="panel grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @csrf
            <label class="text-sm font-medium text-slate-700">Frekuensi
                <select name="frekuensi" class="filter-select" required>
                    <option value="tahunan" @selected(old('frekuensi') === 'tahunan')>Tahunan</option>
                    <option value="bulanan" @selected(old('frekuensi') === 'bulanan')>Bulanan</option>
                    <option value="mingguan" @selected(old('frekuensi') === 'mingguan')>Mingguan</option>
                </select>
            </label>
            <label class="text-sm font-medium text-slate-700">Tanggal periode
                <input name="periode_mulai" type="date" value="{{ old('periode_mulai', now()->startOfYear()->toDateString()) }}" required class="filter-select">
            </label>
            <label class="text-sm font-medium text-slate-700">Segmen
                <select name="segmen" class="filter-select" required>
                    <option value="PLN" @selected(old('segmen') === 'PLN')>PLN</option>
                    <option value="PUBLIK" @selected(old('segmen') === 'PUBLIK')>Publik</option>
                </select>
            </label>
            <label class="text-sm font-medium text-slate-700">Target RKAP (Rp)
                <input name="target_nominal" type="number" step="0.01" value="{{ old('target_nominal') }}" required class="filter-select">
            </label>
            <div class="sm:col-span-2 lg:col-span-4">
                <button class="rounded-xl bg-[#0F4C5C] px-5 py-3 text-sm font-semibold text-white transition hover:bg-[#0b3c49]">Simpan target</button>
            </div>
        </form>

        <section class="panel mt-6 overflow-hidden">
            <h3 class="font-semibold text-slate-900">Daftar target</h3>
            <div class="mt-4 overflow-x-auto">
                <table class="data-table">
                    <thead><tr><th>Periode</th><th>Frekuensi</th><th>Segmen</th><th>Target RKAP</th></tr></thead>
                    <tbody>
                        @forelse($targets as $target)
                            <tr>
                                <td>{{ $target->periode_mulai?->format('d/m/Y') ?? $target->tahun }}</td>
                                <td class="capitalize">{{ $target->frekuensi }}</td>
                                <td>{{ $target->segmen === 'PUBLIK' ? 'Publik' : $target->segmen }}</td>
                                <td class="font-semibold">{{ \App\Support\Currency::format($target->target_nominal) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-slate-500">Belum ada target yang tersimpan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-5">{{ $targets->links() }}</div>
        </section>
    </section>
@endsection
