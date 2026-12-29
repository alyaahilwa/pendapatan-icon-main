<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · Pendapatan Icon+</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
@php($previewingAsPimpinan = auth()->user()->role === 'admin' && session('preview_role') === 'pimpinan')
<body class="min-h-screen bg-[#F8FAFC] font-sans text-slate-800 antialiased">
    <div class="min-h-screen lg:flex">
        <button id="sidebar-overlay" type="button" class="fixed inset-0 z-40 hidden bg-slate-950/40 lg:hidden" aria-label="Tutup menu"></button>
        <aside id="primary-sidebar" class="fixed inset-y-0 left-0 z-50 flex h-dvh w-64 -translate-x-full flex-col overflow-y-auto border-r border-[#D0E1F9] bg-white text-[#003A70] transition-transform duration-200 lg:translate-x-0">
            <div class="flex items-center justify-between px-6 py-6">
                <a href="{{ route('dashboard') }}" class="flex min-w-0 items-center gap-3">
                    <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-[#EBF3FC] text-lg font-bold text-[#005EB8]">I+</span>
                    <span>
                        <span class="block text-sm font-semibold tracking-wide">PENDAPATAN</span>
                        <span class="block text-xs text-slate-500">ICON+ · SUMBAGSEL</span>
                    </span>
                </a>
                <button id="sidebar-close" type="button" class="grid size-9 shrink-0 place-items-center rounded-lg text-slate-500 hover:bg-slate-100 lg:hidden" aria-label="Tutup menu">
                    <svg aria-hidden="true" viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" d="m6 6 12 12M18 6 6 18" />
                    </svg>
                </button>
            </div>
            <nav class="flex flex-1 flex-col gap-1 px-3 pb-3 lg:px-4">
                <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'nav-link-active' : '' }}">Dashboard</a>
                <a href="{{ route('segment.publik') }}" class="nav-link {{ request()->routeIs('segment.publik') ? 'nav-link-active' : '' }}">Segmen Publik</a>
                <a href="{{ route('segment.pln') }}" class="nav-link {{ request()->routeIs('segment.pln') ? 'nav-link-active' : '' }}">Segmen PLN</a>
                <a href="{{ route('sales.index') }}" class="nav-link {{ request()->routeIs('sales.*') ? 'nav-link-active' : '' }}">Sales</a>
                <a href="{{ route('reports.index') }}" class="nav-link {{ request()->routeIs('reports.*') ? 'nav-link-active' : '' }}">Laporan</a>
                @if(auth()->user()->role === 'admin' && !$previewingAsPimpinan)
                    <span class="px-3 pt-4 text-[10px] font-bold uppercase tracking-[0.18em] text-slate-400">Admin Area</span>
                    <a href="{{ route('admin.upload.index') }}" class="nav-link {{ request()->routeIs('admin.upload.*') ? 'nav-link-active' : '' }}">Upload Excel</a>
                    <a href="{{ route('admin.import-history.index') }}" class="nav-link {{ request()->routeIs('admin.import-history.*') ? 'nav-link-active' : '' }}">Riwayat Upload</a>
                    <a href="{{ route('admin.data.index') }}" class="nav-link {{ request()->routeIs('admin.data.*') ? 'nav-link-active' : '' }}">Kelola Data</a>
                    <a href="{{ route('admin.targets.annual') }}" class="nav-link {{ request()->routeIs('admin.targets.*') ? 'nav-link-active' : '' }}">Input Target Tahunan</a>
                @endif
            </nav>
            <div class="mt-auto border-t border-[#D0E1F9] px-6 py-5 text-xs leading-5 text-slate-500">
                <span class="font-semibold text-slate-700">Pembaruan data terakhir</span>
                @if($latestImport)
                    <span class="mt-1 block">{{ ($latestImport->completed_at ?? $latestImport->created_at)?->format('d/m/Y H:i') }}</span>
                    <span class="mt-1 block truncate" title="{{ $latestImport->source_filename }}">{{ $latestImport->source_filename }}</span>
                @else
                    <span class="mt-1 block">Belum ada upload data.</span>
                @endif
            </div>
        </aside>

        <main class="min-w-0 flex-1 lg:ml-64">
            <header class="flex items-center justify-between border-b border-slate-200 bg-white px-5 py-4 sm:px-8">
                <div class="flex min-w-0 items-center gap-3">
                    <button id="sidebar-toggle" type="button" class="grid size-10 shrink-0 place-items-center rounded-xl border border-[#D0E1F9] text-[#003A70] transition hover:bg-[#F4F8FC] lg:hidden" aria-controls="primary-sidebar" aria-expanded="false" aria-label="Buka menu">
                        <svg aria-hidden="true" viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                    <div class="min-w-0">
                        <p class="text-xs font-semibold uppercase tracking-[0.16em] text-[#005EB8]">SBU Regional Sumbagsel</p>
                        <h1 class="mt-1 truncate text-lg font-semibold text-slate-900">@yield('page-heading', 'Dashboard')</h1>
                    </div>
                </div>
                <div class="flex items-center gap-3">
                    @if(auth()->user()->role === 'admin')
                        <form method="POST" action="{{ route('admin.preview.update') }}" class="hidden items-center gap-2 sm:flex">
                            @csrf
                            <label for="preview-mode" class="text-xs font-medium text-slate-600">Pratinjau</label>
                            <select id="preview-mode" name="mode" class="rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-xs">
                                <option value="admin" @selected(!$previewingAsPimpinan)>Admin</option>
                                <option value="internal" @selected($previewingAsPimpinan)>Pengguna Internal</option>
                            </select>
                            <button class="rounded-lg bg-blue-700 px-2.5 py-1.5 text-xs font-semibold text-white">Terapkan</button>
                        </form>
                    @endif
                    <span class="hidden text-right sm:block">
                        <span class="block text-sm font-medium text-slate-800">{{ auth()->user()->name }}</span>
                        <span class="block text-xs capitalize text-slate-500">{{ $previewingAsPimpinan ? 'Pengguna Internal (pratinjau)' : auth()->user()->role }}</span>
                    </span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="rounded-xl border border-[#D0E1F9] px-3 py-2 text-sm font-medium text-[#003A70] transition hover:bg-[#F4F8FC]">Keluar</button>
                    </form>
                </div>
            </header>
            <div class="mx-auto max-w-[1500px] p-5 sm:p-8">
                @yield('content')
            </div>
        </main>
    </div>
</body>
</html>
