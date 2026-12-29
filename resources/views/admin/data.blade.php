@extends('layouts.app')

@section('title', 'Kelola Data')
@section('breadcrumb', 'Kelola Data')
@section('page-heading', 'Kelola Data')

@section('content')
    <section class="flex flex-col gap-1">
        <h2 class="text-xl font-extrabold text-ink">Kelola Data Master &amp; Parameter</h2>
        <p class="text-sm text-muted">Kelola daftar nama sales aktif, normalisasi alias nama impor Excel, serta parameter proyeksi dashboard.</p>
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

    {{-- Bagian 1: Manajemen Daftar Nama Sales Kanonis (Baru!) --}}
    <section class="card overflow-hidden">
        <div class="card-header">
            <div class="flex items-center gap-3">
                <span class="grid size-10 place-items-center rounded-xl bg-ice text-brand-700">
                    <x-icon name="user-plus" class="size-5" />
                </span>
                <div>
                    <h3 class="card-title">Daftar Nama Sales Kanonis</h3>
                    <p class="card-sub">Tambahkan nama sales baru agar otomatis tampil pada filter, laporan performa, dan validasi impor Excel.</p>
                </div>
            </div>
            <span class="badge badge-brand num">{{ count($canonicalSales) }} Sales Aktif</span>
        </div>

        <div class="grid gap-6 p-5 xl:grid-cols-12">
            <form method="POST" action="{{ route('admin.data.sales.store') }}" class="flex flex-col gap-4 rounded-2xl border border-line bg-ice/40 p-4 xl:col-span-4">
                @csrf
                <div>
                    <label for="nama_sales" class="field-label">Nama Sales Baru <span class="text-rose-600">*</span></label>
                    <input
                        id="nama_sales"
                        name="nama_sales"
                        value="{{ old('nama_sales') }}"
                        required
                        maxlength="150"
                        class="input"
                        placeholder="Contoh: BUDI SANTOSO"
                    >
                    <p class="mt-1 text-[11px] text-muted">Otomatis dinormalisasi ke huruf kapital tanpa spasi berlebih.</p>
                </div>
                <div>
                    <label for="sales_pic" class="field-label">PIC / Unit (opsional)</label>
                    <input
                        id="sales_pic"
                        name="pic"
                        value="{{ old('pic') }}"
                        maxlength="150"
                        class="input"
                        placeholder="Contoh: SBU Sumbagsel"
                    >
                </div>
                <button type="submit" class="btn btn-primary w-full sm:w-fit">
                    <x-icon name="user-plus" class="size-4" />
                    Tambah Nama Sales
                </button>
            </form>

            <div class="scrollbar-thin overflow-x-auto rounded-xl border border-line xl:col-span-8">
                <table class="table-base">
                    <thead>
                        <tr>
                            <th class="w-12">No</th>
                            <th>Nama Sales Kanonis</th>
                            <th>PIC / Keterangan</th>
                            <th>Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($canonicalSalesRecords as $index => $record)
                            <tr>
                                <td class="num text-muted">{{ $index + 1 }}</td>
                                <td class="font-semibold text-ink">{{ $record->nama_kanonis }}</td>
                                <td class="text-muted">{{ $record->pic ?? '—' }}</td>
                                <td>
                                    <span class="badge {{ $record->aktif ? 'badge-success' : 'badge-neutral' }}">
                                        {{ $record->aktif ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="text-right">
                                    <form method="POST" action="{{ route('admin.data.sales.destroy', $record) }}" onsubmit="return confirm('Hapus nama sales {{ $record->nama_kanonis }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm border border-rose-200 bg-white text-rose-600 hover:bg-rose-50">
                                            <x-icon name="trash-2" class="size-3.5" />
                                            Hapus
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-6 text-center text-sm text-muted">Belum ada daftar sales di database.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    {{-- Bagian 2: Normalisasi Alias Nama Sales & Parameter Proyeksi --}}
    <section class="grid gap-5 xl:grid-cols-12">
        <div class="card overflow-hidden xl:col-span-8">
            <div class="card-header">
                <div>
                    <h3 class="card-title">Normalisasi nama sales</h3>
                    <p class="card-sub">Variasi penulisan nama pada file Excel diarahkan ke salah satu sales kanonis.</p>
                </div>
            </div>

            <div class="p-5">
                <form method="POST" action="{{ route('admin.data.aliases.store') }}" class="grid gap-3 rounded-2xl border border-line bg-ice/40 p-4 sm:grid-cols-2">
                    @csrf
                    <div>
                        <label for="alias" class="field-label">Nama alias <span class="text-rose-600">*</span></label>
                        <input id="alias" name="alias" value="{{ old('alias') }}" required maxlength="150" class="input" placeholder="Contoh: Elio Caesar">
                    </div>
                    <div>
                        <label for="nama_kanonis" class="field-label">Nama kanonis <span class="text-rose-600">*</span></label>
                        <select id="nama_kanonis" name="nama_kanonis" required class="select">
                            @foreach($canonicalSales as $name)
                                <option value="{{ $name }}" @selected(old('nama_kanonis') === $name)>{{ $name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label for="alias_pic" class="field-label">PIC (opsional)</label>
                        <input id="alias_pic" name="pic" value="{{ old('pic') }}" maxlength="150" class="input">
                    </div>
                    <div class="sm:col-span-2">
                        <button type="submit" class="btn btn-primary">
                            <x-icon name="check" class="size-4" />
                            Simpan alias
                        </button>
                    </div>
                </form>

                <div class="scrollbar-thin mt-5 overflow-x-auto rounded-xl border border-line">
                    <table class="table-base min-w-[600px]">
                        <thead>
                            <tr>
                                <th>Alias</th>
                                <th>Sales kanonis</th>
                                <th>PIC</th>
                                <th>Status</th>
                                <th class="text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($aliases as $alias)
                                <tr>
                                    <td class="font-medium text-ink">{{ $alias->alias }}</td>
                                    <td class="font-semibold text-brand-700">{{ $alias->nama_kanonis }}</td>
                                    <td class="text-muted">{{ $alias->pic ?? '—' }}</td>
                                    <td>
                                        <span class="badge {{ $alias->aktif ? 'badge-success' : 'badge-neutral' }}">
                                            {{ $alias->aktif ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </td>
                                    <td class="text-right">
                                        @if($alias->alias !== $alias->nama_kanonis)
                                            <form method="POST" action="{{ route('admin.data.aliases.destroy', $alias) }}" onsubmit="return confirm('Hapus alias ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-xs font-semibold text-rose-600 hover:underline">Hapus</button>
                                            </form>
                                        @else
                                            <span class="badge badge-neutral text-[10px]">Kanonis</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="py-6 text-center text-sm text-muted">Belum ada alias yang disimpan.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($aliases->hasPages())
                    <div class="mt-4">{{ $aliases->links() }}</div>
                @endif
            </div>
        </div>

        <form method="POST" action="{{ route('admin.data.settings.update') }}" class="card flex h-fit flex-col xl:col-span-4">
            @csrf
            @method('PUT')
            <div class="card-header">
                <div>
                    <h3 class="card-title">Parameter proyeksi</h3>
                    <p class="card-sub">Perubahan memengaruhi estimasi pada dashboard dan laporan.</p>
                </div>
            </div>
            <div class="flex flex-col gap-4 p-5">
                <div>
                    <label for="co_retention_pct" class="field-label">Retensi CO (%)</label>
                    <input
                        id="co_retention_pct"
                        type="number"
                        name="co_retention_pct"
                        min="0"
                        max="100"
                        step="0.01"
                        required
                        class="input num"
                        value="{{ old('co_retention_pct', $settings->get('co_retention_pct')?->value ?? '100') }}"
                    >
                </div>
                <div>
                    <label for="nr_probability_pct" class="field-label">Probabilitas NR (%)</label>
                    <input
                        id="nr_probability_pct"
                        type="number"
                        name="nr_probability_pct"
                        min="0"
                        max="100"
                        step="0.01"
                        required
                        class="input num"
                        value="{{ old('nr_probability_pct', $settings->get('nr_probability_pct')?->value ?? '100') }}"
                    >
                </div>
                <div>
                    <label for="pipeline_value_column" class="field-label">Nilai pipeline BAA/SO</label>
                    <select id="pipeline_value_column" name="pipeline_value_column" required class="select">
                        <option value="selisih" @selected(old('pipeline_value_column', $settings->get('pipeline_value_column')?->value ?? 'selisih') === 'selisih')>Selisih</option>
                        <option value="harga_baru" @selected(old('pipeline_value_column', $settings->get('pipeline_value_column')?->value ?? 'selisih') === 'harga_baru')>Harga Baru</option>
                    </select>
                </div>
            </div>
            <div class="border-t border-line bg-ice/40 px-5 py-4">
                <button type="submit" class="btn btn-primary w-full">
                    <x-icon name="check" class="size-4" />
                    Simpan parameter
                </button>
            </div>
        </form>
    </section>
@endsection
