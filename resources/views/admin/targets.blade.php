@extends('layouts.app')

@section('title', 'Input Target Tahunan')
@section('breadcrumb', 'Input Target Tahunan')
@section('page-heading', 'Input Target Tahunan')

@section('content')
    <section class="flex flex-col gap-1">
        <h2 class="text-xl font-extrabold text-ink">Kelola target pendapatan</h2>
        <p class="text-sm text-muted">
            Target unik per segmen dan periode; nilai yang disimpan sebelumnya akan diperbarui otomatis dan langsung dipakai di seluruh dashboard.
        </p>
    </section>

    @if(session('success'))
        <div role="status" class="flex items-start gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            <x-icon name="circle-check" class="mt-0.5 size-4 shrink-0 text-emerald-600" />
            <p>{{ session('success') }}</p>
        </div>
    @endif

    @if($errors->any())
        <div role="alert" class="flex items-start gap-2.5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
            <x-icon name="circle-x" class="mt-0.5 size-4 shrink-0 text-rose-600" />
            <div class="space-y-1">
                @foreach($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        </div>
    @endif

    <section class="grid grid-cols-1 gap-5 xl:grid-cols-12">
        <form method="POST" action="{{ route('admin.targets.store') }}" class="card flex flex-col xl:col-span-5">
            @csrf
            <div class="card-header">
                <div>
                    <h3 class="card-title">Form Target RKAP</h3>
                    <p class="card-sub">Kolom bertanda <span class="text-rose-600">*</span> wajib diisi</p>
                </div>
                <span class="badge badge-brand">
                    <x-icon name="target" class="size-3" />
                    Rupiah
                </span>
            </div>

            <div class="flex flex-col gap-4 p-5">
                <div>
                    <label for="frekuensi" class="field-label">Frekuensi <span class="text-rose-600">*</span></label>
                    <select id="frekuensi" name="frekuensi" class="select" required>
                        <option value="tahunan" @selected(old('frekuensi') === 'tahunan')>Tahunan</option>
                        <option value="bulanan" @selected(old('frekuensi') === 'bulanan')>Bulanan</option>
                        <option value="mingguan" @selected(old('frekuensi') === 'mingguan')>Mingguan</option>
                    </select>
                </div>

                <div>
                    <label for="periode_mulai" class="field-label">Tanggal periode <span class="text-rose-600">*</span></label>
                    <input
                        id="periode_mulai"
                        name="periode_mulai"
                        type="date"
                        value="{{ old('periode_mulai', now()->startOfYear()->toDateString()) }}"
                        required
                        class="input num"
                    >
                </div>

                <div>
                    <label for="segmen" class="field-label">Segmen <span class="text-rose-600">*</span></label>
                    <select id="segmen" name="segmen" class="select" required>
                        <option value="PLN" @selected(old('segmen') === 'PLN')>PLN</option>
                        <option value="PUBLIK" @selected(old('segmen') === 'PUBLIK')>Publik</option>
                    </select>
                </div>

                <div>
                    <label for="target_nominal" class="field-label">Target RKAP (Rp) <span class="text-rose-600">*</span></label>
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-xs font-semibold text-muted">Rp</span>
                        <input
                            id="target_nominal"
                            name="target_nominal"
                            type="number"
                            step="0.01"
                            value="{{ old('target_nominal') }}"
                            required
                            class="input num pl-10"
                            placeholder="0"
                        >
                    </div>
                    <p id="target-nominal-hint" class="num mt-1.5 text-[11px] text-muted">Masukkan nominal target dalam Rupiah</p>
                </div>
            </div>

            <div class="mt-auto flex flex-col-reverse gap-2 border-t border-line bg-ice/40 px-5 py-4 sm:flex-row sm:justify-between">
                <a href="{{ route('dashboard') }}" class="btn btn-outline">
                    <x-icon name="arrow-left" class="size-4" />
                    Kembali
                </a>
                <button type="submit" class="btn btn-primary">
                    <x-icon name="check" class="size-4" />
                    Simpan target
                </button>
            </div>
        </form>

        <section class="card overflow-hidden xl:col-span-7">
            <div class="card-header">
                <div>
                    <h3 class="card-title">Daftar Target Tersimpan</h3>
                    <p class="card-sub">Rekap target RKAP per periode dan segmen</p>
                </div>
            </div>
            <div class="scrollbar-thin overflow-x-auto">
                <table class="table-base">
                    <thead>
                        <tr>
                            <th>Periode</th>
                            <th>Frekuensi</th>
                            <th>Segmen</th>
                            <th class="text-right">Target RKAP</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($targets as $target)
                            <tr>
                                <td class="num font-semibold text-ink">{{ $target->periode_mulai?->format('d/m/Y') ?? $target->tahun }}</td>
                                <td class="capitalize text-muted">{{ $target->frekuensi }}</td>
                                <td>
                                    <span class="badge {{ $target->segmen === 'PLN' ? 'badge-brand' : 'bg-soft/60 text-brand-700' }}">
                                        {{ $target->segmen === 'PUBLIK' ? 'Publik' : $target->segmen }}
                                    </span>
                                </td>
                                <td class="num text-right font-bold text-ink" title="{{ \App\Support\Currency::format($target->target_nominal) }}">
                                    {{ \App\Support\Currency::format($target->target_nominal) }}
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="py-10 text-center text-sm text-muted">Belum ada target yang tersimpan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($targets->hasPages())
                <div class="border-t border-line px-5 py-4">{{ $targets->links() }}</div>
            @endif
        </section>
    </section>
@endsection
