@extends('layouts.app')

@section('title', 'Kelola Data')
@section('page-heading', 'Kelola Data')

@section('content')
    @if(session('success'))
        <div role="status" class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div role="alert" class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
            @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
        </div>
    @endif

    <section class="grid gap-5 xl:grid-cols-[minmax(0,1.3fr)_minmax(320px,1fr)]">
        <div class="panel">
            <h2 class="text-lg font-bold text-slate-900">Normalisasi nama sales</h2>
            <p class="mt-1 text-sm text-slate-600">Variasi nama impor diarahkan ke salah satu sales kanonis.</p>
            <form method="POST" action="{{ route('admin.data.aliases.store') }}" class="mt-4 grid gap-3 sm:grid-cols-2">
                @csrf
                <label class="text-sm font-medium text-slate-700">Nama alias
                    <input name="alias" value="{{ old('alias') }}" required maxlength="150" class="filter-select" placeholder="Contoh: Elio Caesar">
                </label>
                <label class="text-sm font-medium text-slate-700">Nama kanonis
                    <select name="nama_kanonis" required class="filter-select">
                        @foreach($canonicalSales as $name)
                            <option value="{{ $name }}" @selected(old('nama_kanonis') === $name)>{{ $name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="text-sm font-medium text-slate-700 sm:col-span-2">PIC (opsional)
                    <input name="pic" value="{{ old('pic') }}" maxlength="150" class="filter-select">
                </label>
                <button class="w-fit rounded-xl bg-[#005EB8] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#004b93]">Simpan alias</button>
            </form>

            <div class="mt-5 overflow-x-auto">
                <table class="data-table min-w-[600px]">
                    <thead><tr><th>Alias</th><th>Sales kanonis</th><th>PIC</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                        @forelse($aliases as $alias)
                            <tr>
                                <td>{{ $alias->alias }}</td>
                                <td class="font-medium">{{ $alias->nama_kanonis }}</td>
                                <td>{{ $alias->pic ?? '—' }}</td>
                                <td>{{ $alias->aktif ? 'Aktif' : 'Nonaktif' }}</td>
                                <td>
                                    @if($alias->alias !== $alias->nama_kanonis)
                                        <form method="POST" action="{{ route('admin.data.aliases.destroy', $alias) }}" onsubmit="return confirm('Hapus alias ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="text-sm font-semibold text-rose-700 hover:underline">Hapus</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-6 text-center text-slate-600">Belum ada alias yang disimpan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $aliases->links() }}</div>
        </div>

        <form method="POST" action="{{ route('admin.data.settings.update') }}" class="panel h-fit">
            @csrf
            @method('PUT')
            <h2 class="text-lg font-bold text-slate-900">Parameter proyeksi</h2>
            <p class="mt-1 text-sm text-slate-600">Perubahan memengaruhi estimasi pada dashboard dan laporan.</p>
            <label class="mt-4 block text-sm font-medium text-slate-700">Retensi CO (%)
                <input type="number" name="co_retention_pct" min="0" max="100" step="0.01" required class="filter-select"
                    value="{{ old('co_retention_pct', $settings->get('co_retention_pct')?->value ?? '100') }}">
            </label>
            <label class="mt-4 block text-sm font-medium text-slate-700">Probabilitas NR (%)
                <input type="number" name="nr_probability_pct" min="0" max="100" step="0.01" required class="filter-select"
                    value="{{ old('nr_probability_pct', $settings->get('nr_probability_pct')?->value ?? '100') }}">
            </label>
            <label class="mt-4 block text-sm font-medium text-slate-700">Nilai pipeline BAA/SO
                <select name="pipeline_value_column" required class="filter-select">
                    <option value="selisih" @selected(old('pipeline_value_column', $settings->get('pipeline_value_column')?->value ?? 'selisih') === 'selisih')>Selisih</option>
                    <option value="harga_baru" @selected(old('pipeline_value_column', $settings->get('pipeline_value_column')?->value ?? 'selisih') === 'harga_baru')>Harga Baru</option>
                </select>
            </label>
            <button class="mt-5 rounded-xl bg-[#005EB8] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#004b93]">Simpan parameter</button>
        </form>
    </section>
@endsection
