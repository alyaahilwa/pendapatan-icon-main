@extends('layouts.app')

@section('title', 'Upload Excel')
@section('page-heading', 'Upload data Excel')

@section('content')
    <section class="mx-auto max-w-3xl">
        <div class="mb-7">
            <h2 class="text-2xl font-bold tracking-tight text-slate-900">Impor workbook sumber pendapatan</h2>
            <p class="mt-1 text-sm text-slate-500">Setiap upload disimpan sebagai satu versi atomik. Data lama tetap tersimpan; dashboard menggunakan versi impor terbaru.</p>
        </div>

        @if(session('success'))
            <div role="status" class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
        @endif
        @if($errors->any())
            <div role="alert" class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                <ul class="list-inside list-disc space-y-1">
                    @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                </ul>
            </div>
        @endif
        @if(session('import_result'))
            @php($importResult = session('import_result'))
            <div class="panel mb-5">
                <h3 class="font-semibold text-slate-900">Ringkasan impor berhasil</h3>
                <dl class="mt-3 grid gap-2 sm:grid-cols-2">
                    @foreach($importResult['rows_stored'] as $sheet => $count)
                        <div class="flex justify-between gap-3 text-sm">
                            <dt class="text-slate-600">{{ $sheet }}</dt>
                            <dd class="text-right font-semibold text-slate-900">
                                {{ number_format($count) }} tersimpan /
                                {{ number_format(array_sum($importResult['rows_skipped'][$sheet] ?? [])) }} dilewati
                            </dd>
                        </div>
                    @endforeach
                </dl>
                @if(!empty($importResult['sheet_totals']))
                    <div class="mt-4 border-t border-slate-200 pt-3">
                        <h4 class="text-sm font-semibold text-slate-800">Total nominal per sheet</h4>
                        <dl class="mt-2 grid gap-2 sm:grid-cols-2">
                            @foreach($importResult['sheet_totals'] as $sheet => $totals)
                                @foreach($totals as $column => $amount)
                                    <div class="flex justify-between gap-3 text-sm">
                                        <dt class="text-slate-600">{{ $sheet }} · {{ str_replace('_', ' ', $column) }}</dt>
                                        <dd class="font-medium text-slate-900">{{ \App\Support\Currency::format($amount) }}</dd>
                                    </div>
                                @endforeach
                            @endforeach
                        </dl>
                    </div>
                @endif
                @if(!empty($importResult['anomalies']['unrecognized_sales']))
                    <p class="mt-4 text-sm text-amber-800">
                        Nama sales belum dikenal: {{ implode(', ', $importResult['anomalies']['unrecognized_sales']) }}
                    </p>
                @endif
                @if(!empty($importResult['anomalies']['duplicate_id_pa_baa_so']))
                    <p class="mt-2 text-sm text-amber-800">
                        ID PA terdapat di BAA dan SO: {{ implode(', ', $importResult['anomalies']['duplicate_id_pa_baa_so']) }}
                    </p>
                @endif
            </div>
        @endif

        <form action="{{ route('admin.upload.store') }}" method="POST" enctype="multipart/form-data" class="panel" data-upload-form>
            @csrf
            <label for="file" class="mb-2 block text-sm font-semibold text-slate-800">File Excel</label>
            <input id="file" name="file" type="file" accept=".xlsx,.xls" required class="block w-full rounded-xl border border-slate-300 bg-white text-sm text-slate-700 file:mr-4 file:border-0 file:bg-[#E6F4F1] file:px-4 file:py-3 file:font-semibold file:text-[#0F4C5C] hover:file:bg-emerald-100">
            <p class="mt-3 text-xs leading-5 text-slate-500">Format .xlsx atau .xls, maksimal 100 MB. Sheet data wajib: <span class="font-medium">LK *</span>, <span class="font-medium">PLN Aktif</span>, <span class="font-medium">Publik Aktif</span>, <span class="font-medium">List BAA Open</span>, <span class="font-medium">SO Open</span>, dan <span class="font-medium">Potensi Publik</span>. Sheet rekap dan sheet lain diabaikan.</p>
            <button type="submit" class="mt-6 inline-flex items-center gap-2 rounded-xl bg-[#0F4C5C] px-5 py-3 text-sm font-semibold text-white transition hover:bg-[#0b3c49]" data-upload-submit>
                <span data-upload-label>Impor data</span>
                <span class="hidden" data-upload-loading role="status">Memproses workbook…</span>
            </button>
        </form>

        <div class="panel mt-6">
            <h3 class="font-semibold text-slate-900">Riwayat upload</h3>
            @if($imports->isEmpty())
                <p class="mt-3 text-sm text-slate-500">Belum ada riwayat upload.</p>
            @else
                <div class="mt-4 overflow-x-auto">
                    <table class="data-table">
                        <thead><tr><th>Nama file</th><th>Waktu</th><th>Pengunggah</th><th>Jumlah baris</th></tr></thead>
                        <tbody>
                            @foreach($imports as $import)
                                <tr>
                                    <td class="whitespace-nowrap">{{ $import->source_filename }}</td>
                                    <td class="whitespace-nowrap">{{ $import->created_at->format('d/m/Y H:i') }}</td>
                                    <td>{{ $import->importer?->name ?? '—' }}</td>
                                    <td>{{ number_format(array_sum($import->row_counts ?? [])) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </section>
    <script>
        document.querySelector('[data-upload-form]')?.addEventListener('submit', () => {
            const button = document.querySelector('[data-upload-submit]');
            button.disabled = true;
            button.querySelector('[data-upload-label]').classList.add('hidden');
            button.querySelector('[data-upload-loading]').classList.remove('hidden');
        });
    </script>
@endsection
