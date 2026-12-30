@extends('layouts.app')

@section('title', 'Upload Excel')
@section('breadcrumb', 'Upload Excel')
@section('page-heading', 'Upload Excel')

@section('content')
    <section class="flex flex-col gap-1">
        <h2 class="text-xl font-extrabold text-ink">Import Data Excel</h2>
        <p class="text-sm text-muted">
            Unggah workbook sumber pendapatan (.xlsx / .xls, maks 100 MB). Setiap upload disimpan sebagai satu versi atomik; data lama tetap tersimpan dan dashboard memakai versi terbaru.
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
            <ul class="list-inside list-disc space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="grid grid-cols-1 gap-5 xl:grid-cols-12">
        {{-- Kolom Kiri: Form Drag & Drop Upload 6-Sheet --}}
        <form action="{{ route('admin.upload.store') }}" method="POST" enctype="multipart/form-data" class="card flex flex-col xl:col-span-7" data-upload-form>
            @csrf
            <div class="card-header">
                <div>
                    <h3 class="card-title">Form Import Workbook</h3>
                    <p class="card-sub">1 file workbook multi-sheet berisi 6 sheet sumber wajib</p>
                </div>
                <span class="badge badge-brand">
                    <x-icon name="file-spreadsheet" class="size-3" />
                    .xlsx / .xls
                </span>
            </div>

            <div class="flex flex-col gap-5 p-5">
                <div>
                    <p class="field-label">6 Sheet Wajib dalam Workbook</p>
                    <div class="flex flex-wrap gap-1.5">
                        @foreach(['LK *', 'PLN Aktif', 'Publik Aktif', 'List BAA Open', 'SO Open', 'Potensi Publik'] as $sheet)
                            <span class="badge badge-neutral">{{ $sheet }}</span>
                        @endforeach
                    </div>
                </div>

                <div>
                    <p class="field-label">File Excel <span class="text-rose-600">*</span></p>
                    <label
                        for="file"
                        data-dropzone
                        class="group flex cursor-pointer flex-col items-center justify-center rounded-2xl border-2 border-dashed border-soft bg-ice/50 px-6 py-10 text-center transition-colors hover:border-brand/50 hover:bg-ice"
                    >
                        <span class="grid size-14 place-items-center rounded-2xl bg-white text-brand-700 shadow-sm ring-1 ring-soft transition-transform group-hover:-translate-y-0.5">
                            <x-icon name="cloud-upload" class="size-7" />
                        </span>
                        <p class="mt-4 text-sm font-semibold text-ink">
                            Tarik &amp; lepas file di sini, atau <span class="text-brand-700 underline underline-offset-2">pilih file</span>
                        </p>
                        <p class="mt-1 text-xs text-muted">Format .xlsx atau .xls · maksimal 100 MB · sheet rekap lain diabaikan otomatis</p>
                        <input id="file" name="file" type="file" accept=".xlsx,.xls" required class="sr-only">
                    </label>

                    <div data-file-card class="mt-3 hidden">
                        <div class="flex items-center gap-3 rounded-xl border border-soft bg-white p-3">
                            <span class="grid size-10 shrink-0 place-items-center rounded-lg bg-emerald-50 text-emerald-600">
                                <x-icon name="file-spreadsheet" class="size-5" />
                            </span>
                            <div class="min-w-0 flex-1">
                                <p data-file-name class="truncate text-sm font-semibold text-ink"></p>
                                <p data-file-size class="text-[11px] text-muted"></p>
                            </div>
                            <button type="button" data-remove-file class="btn btn-ghost btn-sm px-2" aria-label="Hapus file">
                                <x-icon name="x" class="size-4" />
                            </button>
                        </div>
                    </div>

                    <p data-file-client-error class="mt-1.5 hidden text-xs font-medium text-rose-600"></p>
                </div>
            </div>

            <div class="mt-auto flex flex-col-reverse gap-2 border-t border-line bg-ice/40 px-5 py-4 sm:flex-row sm:justify-between">
                <a href="{{ route('dashboard') }}" class="btn btn-outline">
                    <x-icon name="arrow-left" class="size-4" />
                    Kembali ke Dashboard
                </a>
                <button type="submit" class="btn btn-primary" data-upload-submit>
                    <span data-upload-label class="inline-flex items-center gap-2">
                        <x-icon name="upload" class="size-4" />
                        Impor &amp; Validasi Data
                    </span>
                    <span data-upload-loading class="hidden items-center gap-2" role="status">
                        <span class="animate-spin-slow inline-block size-4 rounded-full border-2 border-white/40 border-t-white"></span>
                        Memproses workbook…
                    </span>
                </button>
            </div>
        </form>

        {{-- Kolom Kanan: Ringkasan Hasil Validasi + Aturan Validasi --}}
        <div class="flex flex-col gap-5 xl:col-span-5">
            @if(session('import_result'))
                @php
                    $importResult = session('import_result');
                    $totalStored = array_sum($importResult['rows_stored'] ?? []);
                    $totalSkipped = collect($importResult['rows_skipped'] ?? [])->flatten()->sum();
                    $totalRead = array_sum($importResult['rows_read'] ?? []) ?: ($totalStored + $totalSkipped);
                @endphp
                <section class="card">
                    <div class="card-header">
                        <div>
                            <h3 class="card-title">Ringkasan Hasil Validasi</h3>
                            <p class="card-sub">Hasil unggahan terbaru</p>
                        </div>
                        <span class="badge badge-success">Berhasil</span>
                    </div>
                    <div class="p-5">
                        <div class="flex items-start gap-3 rounded-xl bg-emerald-50 p-4">
                            <span class="grid size-10 shrink-0 place-items-center rounded-full bg-emerald-500 text-white">
                                <x-icon name="circle-check" class="size-5" />
                            </span>
                            <div>
                                <p class="font-display font-bold text-emerald-800">Validasi &amp; Impor Berhasil</p>
                                <p class="mt-0.5 text-xs text-emerald-700">Seluruh sheet valid dan dashboard langsung memakai batch terbaru.</p>
                            </div>
                        </div>

                        <div class="mt-4 grid grid-cols-3 gap-2.5">
                            <div class="rounded-xl border border-line p-3">
                                <p class="text-[11px] text-muted">Dibaca</p>
                                <p class="num mt-0.5 text-lg font-bold text-ink">{{ number_format($totalRead) }}</p>
                            </div>
                            <div class="rounded-xl border border-line p-3">
                                <p class="text-[11px] text-muted">Tersimpan</p>
                                <p class="num mt-0.5 text-lg font-bold text-emerald-600">{{ number_format($totalStored) }}</p>
                            </div>
                            <div class="rounded-xl border border-line p-3">
                                <p class="text-[11px] text-muted">Dilewati</p>
                                <p class="num mt-0.5 text-lg font-bold text-amber-600">{{ number_format($totalSkipped) }}</p>
                            </div>
                        </div>

                        <dl class="mt-4 space-y-2 border-t border-line pt-4 text-xs">
                            @foreach($importResult['rows_stored'] as $sheet => $count)
                                <div class="flex justify-between gap-3">
                                    <dt class="font-medium text-muted">{{ $sheet }}</dt>
                                    <dd class="num font-semibold text-ink">
                                        {{ number_format($count) }} tersimpan / {{ number_format(array_sum($importResult['rows_skipped'][$sheet] ?? [])) }} dilewati
                                    </dd>
                                </div>
                            @endforeach
                        </dl>

                        @if(! empty($importResult['sheet_totals']))
                            <div class="mt-4 border-t border-line pt-3">
                                <h4 class="text-xs font-bold uppercase tracking-wider text-muted">Total Nominal per Sheet</h4>
                                <dl class="mt-2 space-y-1.5 text-xs">
                                    @foreach($importResult['sheet_totals'] as $sheet => $totals)
                                        @foreach($totals as $column => $amount)
                                            <div class="flex justify-between gap-3">
                                                <dt class="text-muted">{{ $sheet }} · {{ str_replace('_', ' ', $column) }}</dt>
                                                <dd class="num font-semibold text-ink">{{ \App\Support\Currency::format($amount) }}</dd>
                                            </div>
                                        @endforeach
                                    @endforeach
                                </dl>
                            </div>
                        @endif

                        @if(! empty($importResult['anomalies']['unrecognized_sales']))
                            <p class="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs text-amber-800">
                                <b>Nama sales belum dikenal:</b> {{ implode(', ', $importResult['anomalies']['unrecognized_sales']) }}
                            </p>
                        @endif
                        @if(! empty($importResult['anomalies']['duplicate_id_pa_baa_so']))
                            <p class="mt-2 rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs text-amber-800">
                                <b>ID PA terdapat di BAA dan SO:</b> {{ implode(', ', $importResult['anomalies']['duplicate_id_pa_baa_so']) }}
                            </p>
                        @endif

                        <a href="{{ route('admin.import-history.index') }}" class="btn btn-outline mt-4 w-full">
                            <x-icon name="history" class="size-4" />
                            Lihat Riwayat Upload
                        </a>
                    </div>
                </section>
            @endif

            <section class="card p-5">
                <h3 class="card-title flex items-center gap-2">
                    <x-icon name="info" class="size-4 text-brand-700" />
                    Aturan Validasi Impor
                </h3>
                <ul class="mt-3 flex flex-col gap-2.5 text-xs text-muted">
                    @foreach([
                        'Workbook wajib memuat 6 sheet sumber: LK *, PLN Aktif, Publik Aktif, List BAA Open, SO Open, dan Potensi Publik.',
                        'Sheet rekap lain (Pivot, Summary Publik, MARDONI, Picture) dilewati otomatis.',
                        'Nama segmen dinormalisasi ke PLN / PUBLIK dan nama sales dicocokkan dengan daftar sales & alias di Kelola Data.',
                        'Duplikat file (berdasarkan hash SHA-256) tidak akan menggandakan baris.',
                        'Seluruh proses berjalan dalam satu transaksi database: jika ada baris/sheet gagal, data sebelumnya tetap utuh.',
                    ] as $rule)
                        <li class="flex gap-2">
                            <span class="mt-0.5 shrink-0 text-emerald-500"><x-icon name="check" class="size-3.5" /></span>
                            <span>{{ $rule }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>
        </div>
    </section>

    {{-- Riwayat Upload Terbaru --}}
    <section class="card overflow-hidden">
        <div class="card-header">
            <div>
                <h3 class="card-title">Riwayat Upload Terbaru</h3>
                <p class="card-sub">10 unggahan terakhir</p>
            </div>
            <a href="{{ route('admin.import-history.index') }}" class="btn btn-outline btn-sm">Lihat Semua</a>
        </div>
        @if($imports->isEmpty())
            <p class="px-5 py-8 text-center text-sm text-muted">Belum ada riwayat upload.</p>
        @else
            <div class="scrollbar-thin overflow-x-auto">
                <table class="table-base">
                    <thead>
                        <tr>
                            <th>Nama File</th>
                            <th>Waktu</th>
                            <th>Pengunggah</th>
                            <th>Status</th>
                            <th class="text-right">Jumlah Baris</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($imports as $import)
                            <tr>
                                <td class="whitespace-nowrap font-semibold text-ink">{{ $import->source_filename }}</td>
                                <td class="num whitespace-nowrap text-muted">{{ ($import->completed_at ?? $import->created_at)?->format('d/m/Y H:i') }} WIB</td>
                                <td>{{ $import->importer?->name ?? '—' }}</td>
                                <td>
                                    <span class="badge {{ $import->status === 'completed' ? 'badge-success' : 'badge-danger' }}">
                                        {{ $import->status === 'completed' ? 'Berhasil' : 'Gagal' }}
                                    </span>
                                </td>
                                <td class="num text-right font-semibold">{{ number_format(array_sum($import->row_counts ?? [])) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
