@extends('layouts.app')

@section('title', 'Riwayat Upload')
@section('breadcrumb', 'Riwayat Upload')
@section('page-heading', 'Riwayat Upload')

@section('content')
    @php
        $items = $batches->getCollection();
        $completedCount = $items->where('status', 'completed')->count();
        $failedCount = $items->where('status', '!=', 'completed')->count();
        $storedRows = $items->where('status', 'completed')->sum(fn ($b) => array_sum($b->rows_stored ?? $b->row_counts ?? []));
    @endphp

    <section class="flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h2 class="text-xl font-extrabold text-ink">Riwayat impor workbook</h2>
            <p class="text-sm text-muted">Log seluruh file Excel yang pernah diunggah, status batch, rekonsiliasi per sheet, dan anomali.</p>
        </div>
        <a href="{{ route('admin.upload.index') }}" class="btn btn-primary w-fit">
            <x-icon name="upload" class="size-4" />
            Upload Workbook
        </a>
    </section>

    <section class="grid grid-cols-2 gap-4 xl:grid-cols-4">
        <div class="card flex items-center gap-3.5 p-4">
            <span class="grid size-10 place-items-center rounded-xl bg-ice text-brand-700"><x-icon name="upload" class="size-5" /></span>
            <div class="min-w-0">
                <p class="text-xs text-muted">Total Upload (Halaman)</p>
                <p class="num truncate text-lg font-bold text-ink">{{ number_format($items->count()) }}</p>
            </div>
        </div>
        <div class="card flex items-center gap-3.5 p-4">
            <span class="grid size-10 place-items-center rounded-xl bg-emerald-50 text-emerald-600"><x-icon name="circle-check" class="size-5" /></span>
            <div class="min-w-0">
                <p class="text-xs text-muted">Berhasil</p>
                <p class="num truncate text-lg font-bold text-ink">{{ number_format($completedCount) }}</p>
            </div>
        </div>
        <div class="card flex items-center gap-3.5 p-4">
            <span class="grid size-10 place-items-center rounded-xl bg-rose-50 text-rose-600"><x-icon name="circle-x" class="size-5" /></span>
            <div class="min-w-0">
                <p class="text-xs text-muted">Gagal</p>
                <p class="num truncate text-lg font-bold text-ink">{{ number_format($failedCount) }}</p>
            </div>
        </div>
        <div class="card flex items-center gap-3.5 p-4">
            <span class="grid size-10 place-items-center rounded-xl bg-soft/60 text-brand-700"><x-icon name="database" class="size-5" /></span>
            <div class="min-w-0">
                <p class="text-xs text-muted">Baris Tersimpan</p>
                <p class="num truncate text-lg font-bold text-ink">{{ number_format($storedRows) }}</p>
            </div>
        </div>
    </section>

    <section class="card overflow-hidden">
        <div class="card-header">
            <div>
                <h3 class="card-title">Log Historis Upload</h3>
                <p class="card-sub">Urut dari unggahan terbaru</p>
            </div>
        </div>
        <div class="scrollbar-thin overflow-x-auto">
            <table class="table-base min-w-[920px]">
                <thead>
                    <tr>
                        <th>Nama File</th>
                        <th>Tanggal Upload</th>
                        <th>Pengunggah</th>
                        <th>Status</th>
                        <th class="text-right">Tersimpan</th>
                        <th class="text-right">Dilewati</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($batches as $batch)
                        @php
                            $stored = array_sum($batch->rows_stored ?? $batch->row_counts ?? []);
                            $skipped = collect($batch->rows_skipped ?? [])->flatten()->sum();
                            $modalPayload = [
                                'source_filename' => $batch->source_filename,
                                'created_at' => ($batch->completed_at ?? $batch->created_at)?->format('d/m/Y H:i')
                                    ? ($batch->completed_at ?? $batch->created_at)->format('d/m/Y H:i').' WIB'
                                    : '—',
                                'importer' => $batch->importer?->name ?? '—',
                                'status' => $batch->status,
                                'rows_read' => $batch->rows_read ?? [],
                                'rows_stored' => $batch->rows_stored ?? $batch->row_counts ?? [],
                                'rows_skipped' => $batch->rows_skipped ?? [],
                                'sheet_totals' => $batch->sheet_totals ?? [],
                                'anomalies' => $batch->anomalies ?? [],
                            ];
                        @endphp
                        <tr>
                            <td>
                                <div class="flex items-center gap-3">
                                    <span class="grid size-8 shrink-0 place-items-center rounded-lg {{ $batch->status === 'completed' ? 'bg-emerald-50 text-emerald-600' : 'bg-rose-50 text-rose-600' }}">
                                        <x-icon :name="$batch->status === 'completed' ? 'file-spreadsheet' : 'file-x'" class="size-4" />
                                    </span>
                                    <span class="max-w-xs truncate font-semibold text-ink" title="{{ $batch->source_filename }}">{{ $batch->source_filename }}</span>
                                </div>
                            </td>
                            <td class="num whitespace-nowrap text-muted">{{ ($batch->completed_at ?? $batch->created_at) ? ($batch->completed_at ?? $batch->created_at)->format('d/m/Y H:i').' WIB' : '—' }}</td>
                            <td>{{ $batch->importer?->name ?? '—' }}</td>
                            <td>
                                <span class="badge {{ $batch->status === 'completed' ? 'badge-success' : 'badge-danger' }}">
                                    <x-icon :name="$batch->status === 'completed' ? 'circle-check' : 'circle-x'" class="size-3" />
                                    {{ $batch->status === 'completed' ? 'Berhasil' : 'Gagal' }}
                                </span>
                            </td>
                            <td class="num text-right font-semibold">{{ number_format($stored) }}</td>
                            <td class="num text-right text-muted">{{ number_format($skipped) }}</td>
                            <td class="text-center">
                                <button type="button" class="btn btn-outline btn-sm" data-batch-detail="{{ json_encode($modalPayload) }}">
                                    <x-icon name="eye" class="size-3.5" />
                                    Lihat Detail
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-10 text-center text-sm text-muted">Belum ada riwayat upload.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($batches->hasPages())
            <div class="border-t border-line px-5 py-4">{{ $batches->links() }}</div>
        @endif
    </section>
@endsection
