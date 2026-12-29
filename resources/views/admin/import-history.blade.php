@extends('layouts.app')

@section('title', 'Riwayat Upload')
@section('page-heading', 'Riwayat Upload')

@section('content')
    <section class="panel overflow-hidden">
        <div class="mb-5 flex flex-wrap items-end justify-between gap-3">
            <div>
                <h2 class="text-xl font-bold text-slate-900">Riwayat impor workbook</h2>
                <p class="mt-1 text-sm text-slate-600">Status batch, rekonsiliasi per sheet, dan anomali yang ditemukan.</p>
            </div>
            <a href="{{ route('admin.upload.index') }}" class="rounded-xl bg-[#005EB8] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#004b93]">Upload workbook</a>
        </div>
        <div class="overflow-x-auto">
            <table class="data-table min-w-[900px]">
                <thead>
                    <tr><th>File</th><th>Waktu</th><th>Pengunggah</th><th>Status</th><th>Tersimpan</th><th>Dilewati</th><th>Rincian</th></tr>
                </thead>
                <tbody>
                    @forelse($batches as $batch)
                        <tr>
                            <td class="max-w-xs truncate font-medium text-slate-900">{{ $batch->source_filename }}</td>
                            <td class="whitespace-nowrap">{{ $batch->created_at?->format('d/m/Y H:i') ?? '—' }}</td>
                            <td>{{ $batch->importer?->name ?? '—' }}</td>
                            <td>
                                <span class="rounded-full px-2.5 py-1 text-xs font-bold {{ $batch->status === 'completed' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                    {{ $batch->status === 'completed' ? 'Berhasil' : 'Gagal' }}
                                </span>
                            </td>
                            <td>{{ number_format(array_sum($batch->rows_stored ?? $batch->row_counts ?? [])) }}</td>
                            <td>{{ number_format(collect($batch->rows_skipped ?? [])->flatten()->sum()) }}</td>
                            <td>
                                <details>
                                    <summary class="cursor-pointer font-semibold text-blue-800">Lihat</summary>
                                    <div class="mt-2 min-w-[320px] space-y-2 text-xs">
                                        @foreach($batch->rows_stored ?? $batch->row_counts ?? [] as $sheet => $count)
                                            <p><strong>{{ $sheet }}</strong>: {{ number_format($count) }} tersimpan,
                                                {{ number_format(collect($batch->rows_skipped[$sheet] ?? [])->sum()) }} dilewati,
                                                dibaca {{ number_format($batch->rows_read[$sheet] ?? $count) }}.</p>
                                            @foreach($batch->sheet_totals[$sheet] ?? [] as $column => $amount)
                                                <p class="pl-3 text-slate-600">{{ str_replace('_', ' ', $column) }}: {{ \App\Support\Currency::format($amount) }}</p>
                                            @endforeach
                                        @endforeach
                                        @if($batch->anomalies)
                                            <p class="font-semibold text-amber-800">Anomali</p>
                                            <pre class="max-w-xl overflow-x-auto whitespace-pre-wrap rounded-lg bg-amber-50 p-2 text-amber-900">{{ json_encode($batch->anomalies, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) }}</pre>
                                        @endif
                                    </div>
                                </details>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-8 text-center text-slate-600">Belum ada riwayat upload.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-5">{{ $batches->links() }}</div>
    </section>
@endsection
