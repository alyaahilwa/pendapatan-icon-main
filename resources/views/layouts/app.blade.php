
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Dashboard') · Pendapatan Icon+</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        :root {
            --pln-blue: #0077B8;
            --pln-dark: #005B96;
            --pln-cyan: #00AEEF;
            --pln-yellow: #FFF000;
            --pln-red: #E62932;
            --pln-bg: #F3F8FD;
            --pln-border: #E4EDF5;
            --pln-text: #193B5B;
            --pln-muted: #8296AA;
        }

        body {
            background: var(--pln-bg);
            color: var(--pln-text);
        }

        /* SIDEBAR */
        #primary-sidebar {
            background: #FFFFFF;
            border-color: var(--pln-border);
            box-shadow: 4px 0 24px rgba(27, 74, 112, .025);
        }

        .pln-logo-area {
            min-height: 94px;
            display: flex;
            align-items: center;
            padding: 18px 23px;
            border-bottom: 1px solid #EDF2F7;
        }

        .pln-logo {
            display: block;
            width: 154px;
            height: auto;
            max-height: 58px;
            object-fit: contain;
            object-position: left center;
        }

        .pln-nav {
            display: flex;
            align-items: center;
            gap: 12px;
            width: 100%;
            min-height: 45px;
            padding: 8px 12px;
            border-radius: 11px;
            color: #637B91;
            font-size: 13px;
            font-weight: 500;
            transition: background .2s ease, color .2s ease;
            margin-bottom: 3px;
        }

        .pln-nav:hover {
            background: #F1F7FC;
            color: var(--pln-dark);
        }

        .pln-nav.active {
            color: var(--pln-dark);
            background: #EAF5FC;
            font-weight: 700;
            box-shadow: inset 3px 0 0 var(--pln-cyan);
        }

        .pln-icon {
            display: grid;
            width: 29px;
            height: 29px;
            flex-shrink: 0;
            place-items: center;
            border-radius: 9px;
            background: #F2F6FA;
            color: #718BA2;
            font-size: 16px;
        }

        .pln-nav.active .pln-icon {
            background: #D9EFFB;
            color: var(--pln-blue);
        }

        .pln-section {
            padding: 0 12px;
            margin: 23px 0 9px;
            color: #9AAABD;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: .13em;
            text-transform: uppercase;
        }

        /* UPDATE CARD */
        .pln-update {
            background: linear-gradient(135deg, #005B96 0%, #008BCB 100%);
            position: relative;
            overflow: hidden;
            border: 1px solid rgba(255,255,255,.12);
        }

        .pln-update::after {
            content: "";
            position: absolute;
            width: 115px;
            height: 115px;
            right: -42px;
            bottom: -62px;
            border: 18px solid rgba(255,255,255,.10);
            border-radius: 50%;
        }

        /* HEADER */
        .pln-header {
            border-bottom: 1px solid var(--pln-border);
            background: rgba(255,255,255,.96);
            backdrop-filter: blur(12px);
        }

        .pln-logout {
            border: 1px solid #DCE7F1;
            color: #526F89;
            background: #FFFFFF;
            transition: .2s;
        }

        .pln-logout:hover {
            color: var(--pln-red);
            border-color: #F4CACA;
            background: #FFF7F7;
        }

        .pln-preview-select {
            border: 1px solid #DCE7F1;
            background: #FFFFFF;
            color: #36536F;
            transition: .2s;
        }

        .pln-preview-select:focus {
            border-color: var(--pln-blue);
            outline: none;
            box-shadow: 0 0 0 3px rgba(0,119,184,.08);
        }

        .pln-preview-button {
            background: var(--pln-blue);
            transition: .2s;
        }

        .pln-preview-button:hover {
            background: var(--pln-dark);
        }

        @media (max-width: 640px) {
            .pln-header {
                align-items: flex-start;
            }

            .pln-logo {
                width: 140px;
            }
        }
    </style>
</head>

@php
    $previewingAsPimpinan = auth()->user()->role === 'admin'
        && session('preview_role') === 'pimpinan';
@endphp

<body class="min-h-screen font-sans antialiased">

<div class="min-h-screen lg:flex">

    <!-- SIDEBAR OVERLAY -->
    <button id="sidebar-overlay"
        type="button"
        class="fixed inset-0 z-40 hidden bg-slate-950/40 lg:hidden"
        aria-label="Tutup menu">
    </button>

    <!-- SIDEBAR -->
    <aside id="primary-sidebar"
        class="fixed inset-y-0 left-0 z-50 flex h-dvh w-[272px] -translate-x-full flex-col overflow-y-auto border-r transition-transform duration-200 lg:translate-x-0">

        <!-- LOGO -->
        <div class="pln-logo-area justify-between">

            <a href="{{ route('dashboard') }}" class="flex min-w-0 items-center">
                <img
                    src="{{ asset('images/logo-pln-iconplus.webp') }}"
                    alt="PLN Icon Plus"
                    class="pln-logo"
                >
            </a>

            <button id="sidebar-close"
                type="button"
                class="ml-2 grid size-9 shrink-0 place-items-center rounded-lg text-slate-400 hover:bg-slate-100 lg:hidden"
                aria-label="Tutup menu">
                ✕
            </button>
        </div>

        <!-- NAVIGATION -->
        <nav class="flex flex-1 flex-col px-4 pb-5 pt-5">

            <p class="pln-section mt-0">Menu Utama</p>

            <a href="{{ route('dashboard') }}"
                class="pln-nav {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <span class="pln-icon">▦</span>
                <span>Dashboard</span>
            </a>

            <a href="{{ route('segment.pln') }}"
                class="pln-nav {{ request()->routeIs('segment.pln') ? 'active' : '' }}">
                <span class="pln-icon">▤</span>
                <span>Segmen PLN</span>
            </a>

            <a href="{{ route('segment.publik') }}"
                class="pln-nav {{ request()->routeIs('segment.publik') ? 'active' : '' }}">
                <span class="pln-icon">▧</span>
                <span>Segmen Publik</span>
            </a>

            <a href="{{ route('sales.index') }}"
                class="pln-nav {{ request()->routeIs('sales.*') ? 'active' : '' }}">
                <span class="pln-icon">♙</span>
                <span>Sales</span>
            </a>

            <a href="{{ route('reports.index') }}"
                class="pln-nav {{ request()->routeIs('reports.*') ? 'active' : '' }}">
                <span class="pln-icon">▥</span>
                <span>Laporan</span>
            </a>

            @if(auth()->user()->role === 'admin' && !$previewingAsPimpinan)

                <p class="pln-section">Admin Area</p>

                <a href="{{ route('admin.upload.index') }}"
                    class="pln-nav {{ request()->routeIs('admin.upload.*') ? 'active' : '' }}">
                    <span class="pln-icon">⇧</span>
                    <span>Upload Excel</span>
                </a>

                <a href="{{ route('admin.import-history.index') }}"
                    class="pln-nav {{ request()->routeIs('admin.import-history.*') ? 'active' : '' }}">
                    <span class="pln-icon">◷</span>
                    <span>Riwayat Upload</span>
                </a>

                <a href="{{ route('admin.data.index') }}"
                    class="pln-nav {{ request()->routeIs('admin.data.*') ? 'active' : '' }}">
                    <span class="pln-icon">▣</span>
                    <span>Kelola Data</span>
                </a>

                <a href="{{ route('admin.targets.annual') }}"
                    class="pln-nav {{ request()->routeIs('admin.targets.*') ? 'active' : '' }}">
                    <span class="pln-icon">◎</span>
                    <span>Input Target Tahunan</span>
                </a>

            @endif
        </nav>

        <!-- LAST UPDATE -->
        <div class="px-4 pb-5">
            <div class="pln-update rounded-2xl p-4 text-white shadow-sm">

                <div class="relative z-10 flex items-center gap-2.5">
                    <div class="grid size-9 place-items-center rounded-xl bg-white/15 text-lg">
                        ↻
                    </div>

                    <p class="text-xs font-semibold">
                        Pembaruan Data Terakhir
                    </p>
                </div>

                @if($latestImport)
                    <p class="relative z-10 mt-4 text-sm font-bold">
                        {{ ($latestImport->completed_at ?? $latestImport->created_at)?->format('d/m/Y H:i') }}
                    </p>

                    <p class="relative z-10 mt-1 truncate text-[10px] text-blue-100"
                        title="{{ $latestImport->source_filename }}">
                        {{ $latestImport->source_filename }}
                    </p>
                @else
                    <p class="relative z-10 mt-4 text-xs text-blue-100">
                        Belum ada upload data.
                    </p>
                @endif

            </div>
        </div>

    </aside>

    <!-- MAIN -->
    <main class="min-w-0 flex-1 lg:ml-[272px]">

        <!-- HEADER -->
        <header class="pln-header sticky top-0 z-30 flex min-h-[74px] items-center justify-between gap-4 px-5 py-3.5 sm:px-8">

            <div class="flex min-w-0 items-center gap-3">

                <button id="sidebar-toggle"
                    type="button"
                    class="grid size-10 shrink-0 place-items-center rounded-xl border border-[#DCE7F1] text-[#005B96] transition hover:bg-[#F0F7FC] lg:hidden"
                    aria-controls="primary-sidebar"
                    aria-expanded="false"
                    aria-label="Buka menu">
                    ☰
                </button>

                <div class="min-w-0">
                    <p class="text-[11px] font-medium text-[#8A9DB0]">
                        PLN Icon Plus
                        <span class="mx-1 text-[#CBD5E1]">/</span>
                        SBU Regional Sumbagsel
                    </p>

                    <h1 class="mt-1 truncate text-lg font-bold text-[#173B5B] sm:text-xl">
                        @yield('page-heading', 'Dashboard')
                    </h1>
                </div>

            </div>

            <div class="flex shrink-0 items-center gap-3">

                <!-- ROLE PREVIEW -->
                @if(auth()->user()->role === 'admin')
                    <form method="POST"
                        action="{{ route('admin.preview.update') }}"
                        class="hidden items-center gap-2 lg:flex">

                        @csrf

                        <label for="preview-mode"
                            class="text-xs font-medium text-[#71869B]">
                            Pratinjau
                        </label>

                        <select id="preview-mode"
                            name="mode"
                            class="pln-preview-select rounded-lg px-3 py-2 text-xs">

                            <option value="admin" @selected(!$previewingAsPimpinan)>
                                Admin
                            </option>

                            <option value="internal" @selected($previewingAsPimpinan)>
                                Pengguna Internal
                            </option>

                        </select>

                        <button type="submit"
                            class="pln-preview-button rounded-lg px-3 py-2 text-xs font-semibold text-white">
                            Terapkan
                        </button>

                    </form>
                @endif

                <!-- USER PROFILE -->
                <div class="hidden items-center gap-3 border-l border-[#E5EDF6] pl-4 sm:flex">

                    <div class="grid size-10 place-items-center rounded-full bg-[#E7F3FC] text-sm font-bold text-[#0077B8]">
                        {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                    </div>

                    <div class="text-right">
                        <p class="text-xs font-bold text-[#23415F]">
                            {{ auth()->user()->name }}
                        </p>

                        <p class="mt-0.5 text-[10px] capitalize text-[#91A0B2]">
                            {{ $previewingAsPimpinan ? 'Pengguna Internal (pratinjau)' : auth()->user()->role }}
                        </p>
                    </div>

                </div>

                <!-- LOGOUT -->
                <form method="POST" action="{{ route('logout') }}">
                    @csrf

                    <button type="submit"
                        class="pln-logout rounded-xl px-3 py-2 text-xs font-semibold">
                        Keluar
                    </button>
                </form>

            </div>
        </header>

        <!-- PAGE CONTENT -->
        <div class="mx-auto max-w-[1500px] p-5 sm:p-8">
            @yield('content')
        </div>

    </main>
</div>

</body>
</html>
