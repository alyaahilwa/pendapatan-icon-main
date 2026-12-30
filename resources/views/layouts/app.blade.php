<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='8' fill='%23FFED00'/%3E%3Cg fill='none' stroke='%2300A2E9' stroke-width='5.5' stroke-linecap='round'%3E%3Cpath d='M10 22 Q18 16 26 22 T42 22 T54 22'/%3E%3Cpath d='M10 34 Q18 28 26 34 T42 34 T54 34'/%3E%3Cpath d='M10 46 Q18 40 26 46 T42 46 T54 46'/%3E%3C/g%3E%3Cpolygon points='37,6 19,36 31,36 26,58 45,28 33,28' fill='%23E31E24'/%3E%3C/svg%3E">
    <title>@yield('title', 'Dashboard Utama') · PLN Icon Plus Sumbagsel</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
@php
    $user = auth()->user();
    $isAdminUser = $user && $user->role === 'admin';
    $previewingAsPimpinan = $isAdminUser && session('preview_role') === 'pimpinan';
    $showAdminArea = $isAdminUser && ! $previewingAsPimpinan;
    $isExecutiveHero = ! $showAdminArea
        && request()->routeIs('dashboard')
        && ! request()->hasAny(['bulan', 'minggu', 'segmen', 'frekuensi']);
    $userInitials = $user
        ? collect(preg_split('/\s+/', trim($user->name), -1, PREG_SPLIT_NO_EMPTY) ?: [])
            ->take(2)
            ->map(static fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
            ->implode('')
        : 'P';
@endphp

@if($showAdminArea)
    {{-- =====================================================================
         LAYOUT ADMIN: Sidebar Kiri (Menu Utama + Admin Area)
         ===================================================================== --}}
    <body class="min-h-screen bg-ice font-sans text-ink antialiased">
        <aside id="primary-sidebar" data-print-hide
            class="fixed inset-y-0 left-0 z-50 flex w-[272px] -translate-x-full flex-col border-r border-line bg-white transition-transform duration-200 lg:translate-x-0">
            <div class="flex h-16 items-center justify-between gap-2 border-b border-line px-5">
                <a href="{{ route('dashboard') }}" aria-label="Beranda">
                    <x-logo lockup />
                </a>
                <button id="sidebar-close" type="button" data-sidebar-close class="btn btn-ghost btn-sm px-2 lg:hidden" aria-label="Tutup menu">
                    <x-icon name="x" class="size-4" />
                </button>
            </div>

            <nav class="scrollbar-thin flex-1 overflow-y-auto px-3 py-5" aria-label="Navigasi utama">
                <p class="px-3 pb-2 text-[10px] font-bold uppercase tracking-[0.12em] text-muted/80">Menu Utama</p>
                <div class="flex flex-col gap-1">
                    <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'is-active' : '' }}" @if(request()->routeIs('dashboard')) aria-current="page" @endif>
                        <x-icon name="layout-dashboard" class="size-[18px] shrink-0" />
                        <span class="flex-1">Dashboard Utama</span>
                        <span class="rounded-md px-1.5 py-0.5 text-[10px] font-semibold {{ request()->routeIs('dashboard') ? 'bg-white/20 text-white' : 'bg-ice text-muted' }}">PLN + Publik</span>
                    </a>
                    <a href="{{ route('segment.pln') }}" class="nav-link {{ request()->routeIs('segment.pln') ? 'is-active' : '' }}" @if(request()->routeIs('segment.pln')) aria-current="page" @endif>
                        <x-icon name="zap" class="size-[18px] shrink-0" />
                        <span class="flex-1">Segmen PLN</span>
                    </a>
                    <a href="{{ route('segment.publik') }}" class="nav-link {{ request()->routeIs('segment.publik') ? 'is-active' : '' }}" @if(request()->routeIs('segment.publik')) aria-current="page" @endif>
                        <x-icon name="building-2" class="size-[18px] shrink-0" />
                        <span class="flex-1">Segmen Publik</span>
                    </a>
                    <a href="{{ route('sales.index') }}" class="nav-link {{ request()->routeIs('sales.*') || request()->routeIs('performance.*') ? 'is-active' : '' }}" @if(request()->routeIs('sales.*') || request()->routeIs('performance.*')) aria-current="page" @endif>
                        <x-icon name="users" class="size-[18px] shrink-0" />
                        <span class="flex-1">Sales</span>
                    </a>
                </div>

                <div class="mt-7">
                    <p class="flex items-center gap-2 px-3 pb-2 text-[10px] font-bold uppercase tracking-[0.12em] text-muted/80">
                        Admin Area
                        <span class="rounded bg-amber-100 px-1.5 py-px text-[9px] tracking-wider text-amber-700">ADMIN</span>
                    </p>
                    <div class="flex flex-col gap-1">
                        <a href="{{ route('admin.upload.index') }}" class="nav-link {{ request()->routeIs('admin.upload.*') ? 'is-active' : '' }}">
                            <x-icon name="upload" class="size-[18px] shrink-0" />
                            <span class="flex-1">Upload Excel</span>
                        </a>
                        <a href="{{ route('admin.import-history.index') }}" class="nav-link {{ request()->routeIs('admin.import-history.*') ? 'is-active' : '' }}">
                            <x-icon name="history" class="size-[18px] shrink-0" />
                            <span class="flex-1">Riwayat Upload</span>
                        </a>
                        <a href="{{ route('admin.data.index') }}" class="nav-link {{ request()->routeIs('admin.data.*') ? 'is-active' : '' }}">
                            <x-icon name="database" class="size-[18px] shrink-0" />
                            <span class="flex-1">Kelola Data</span>
                        </a>
                        <a href="{{ route('admin.targets.annual') }}" class="nav-link {{ request()->routeIs('admin.targets.*') ? 'is-active' : '' }}">
                            <x-icon name="target" class="size-[18px] shrink-0" />
                            <span class="flex-1">Input Target Tahunan</span>
                        </a>
                    </div>
                </div>
            </nav>

            <div class="border-t border-line px-4 py-3 text-[11px] leading-5 text-muted">
                <p class="font-semibold text-ink">Pembaruan data terakhir</p>
                @if($latestImport)
                    <p class="num">{{ ($latestImport->completed_at ?? $latestImport->created_at)?->format('d/m/Y H:i') }} WIB</p>
                    <p class="truncate" title="{{ $latestImport->source_filename }}">{{ $latestImport->source_filename }}</p>
                @else
                    <p>Belum ada upload data.</p>
                @endif
            </div>

            <div class="border-t border-line p-4">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-outline w-full">
                        <x-icon name="log-out" class="size-4" />
                        <span>Logout</span>
                    </button>
                </form>
            </div>
        </aside>

        <button id="sidebar-overlay" type="button" data-sidebar-close data-print-hide
            class="fixed inset-0 z-40 hidden bg-ink/30 backdrop-blur-[1px] lg:hidden" aria-label="Tutup menu"></button>

        <div id="app-main" class="min-h-screen lg:pl-[272px]">
            <header data-print-hide class="sticky top-0 z-30 border-b border-line bg-white/85 backdrop-blur-md">
                <div class="flex h-16 items-center gap-3 px-4 sm:px-6 lg:px-8">
                    <button id="sidebar-toggle" type="button" class="btn btn-ghost -ml-2 px-2 lg:hidden" aria-controls="primary-sidebar" aria-expanded="false" aria-label="Buka menu">
                        <x-icon name="menu" class="size-5" />
                    </button>
                    <div class="min-w-0 flex-1">
                        <nav aria-label="Breadcrumb" class="hidden items-center gap-1 text-[11px] font-medium text-muted sm:flex">
                            <span>Beranda</span>
                            <x-icon name="chevron-right" class="size-3 opacity-60" />
                            <span class="text-brand-700">@yield('breadcrumb', 'Dashboard Utama')</span>
                        </nav>
                        <h1 class="truncate text-base font-bold text-ink sm:text-lg">@yield('page-heading', 'Dashboard Utama')</h1>
                    </div>

                    <div class="flex items-center gap-3">
                        <form method="POST" action="{{ route('admin.preview.update') }}" class="hidden items-center gap-2 sm:flex">
                            @csrf
                            <label for="preview-mode" class="text-xs font-medium text-muted">Pratinjau</label>
                            <select id="preview-mode" name="mode" class="select h-8 w-auto py-0 text-xs">
                                <option value="admin" selected>Admin</option>
                                <option value="internal">Pengguna Internal</option>
                            </select>
                            <button type="submit" class="btn btn-outline btn-sm">Terapkan</button>
                        </form>

                        <div class="flex items-center gap-2.5">
                            <span class="grid size-9 shrink-0 place-items-center rounded-full bg-brand-700 text-xs font-bold text-white ring-2 ring-soft" aria-hidden="true">{{ $userInitials }}</span>
                            <span class="hidden leading-tight sm:block">
                                <span class="block text-sm font-semibold text-ink">{{ $user->name }}</span>
                                <span class="mt-0.5 inline-flex items-center gap-1 rounded-md bg-soft/60 px-1.5 py-px text-[10px] font-bold uppercase tracking-wider text-brand-700">
                                    <x-icon name="shield-check" class="size-3" />
                                    Admin
                                </span>
                            </span>
                        </div>
                    </div>
                </div>
            </header>

            <main class="mx-auto flex w-full max-w-[1600px] flex-col gap-5 px-4 py-5 sm:px-6 lg:px-8 lg:py-7">
                <div class="hidden print:block">
                    <p class="text-xs text-muted">PT Indonesia Comnets Plus · SBU Regional Sumbagsel</p>
                    <h1 class="text-xl font-bold text-ink">@yield('page-heading', 'Dashboard Utama')</h1>
                </div>
                @yield('content')
            </main>

            <footer data-print-hide class="mx-auto max-w-[1600px] px-4 pb-8 text-[11px] text-muted sm:px-6 lg:px-8">
                © {{ now()->year }} PT Indonesia Comnets Plus (PLN Icon Plus) · SBU Regional Sumbagsel — Dashboard internal, data bersifat rahasia perusahaan.
            </footer>
        </div>

        @if(session('success'))
            <script>
                window.flashToast = {{ \Illuminate\Support\Js::from(['message' => session('success'), 'type' => 'success']) }};
            </script>
        @endif
    </body>
@else
    {{-- =====================================================================
         LAYOUT PIMPINAN / PELIHAT: Floating Rounded Top Navbar + Corporate Hero
         ===================================================================== --}}
    <body class="viewer-body min-h-screen font-sans text-ink antialiased">
        {{-- Floating Sticky Navbar (seperti plniconplus.co.id) --}}
        <header data-print-hide class="fixed inset-x-0 top-0 z-40 px-4 pt-3.5 sm:px-6 lg:px-8">
            <div class="mx-auto max-w-[1440px]">
                <div class="viewer-navbar flex h-[64px] items-center justify-between gap-3 px-4 sm:px-6">
                    {{-- Kiri: Logo Resmi PLN Icon Plus --}}
                    <div class="flex items-center gap-3">
                        <a href="{{ route('dashboard') }}" aria-label="Beranda PLN Icon Plus" class="flex items-center gap-3">
                            <x-logo size="sm" />
                            <div class="hidden border-l border-line pl-3 leading-tight xl:block">
                                <p class="text-[11px] font-bold text-[#0A3D6B]">SBU Regional</p>
                                <p class="text-[10.5px] font-medium text-muted">Sumbagsel</p>
                            </div>
                        </a>
                    </div>

                    {{-- Tengah: Menu Navigasi Horizontal --}}
                    <nav class="hidden items-center gap-1 lg:flex" aria-label="Navigasi utama">
                        <a href="{{ route('dashboard') }}" class="viewer-nav-link {{ request()->routeIs('dashboard') ? 'is-active' : '' }}" @if(request()->routeIs('dashboard')) aria-current="page" @endif>
                            Dashboard Utama
                        </a>
                        <a href="{{ route('segment.pln') }}" class="viewer-nav-link {{ request()->routeIs('segment.pln') ? 'is-active' : '' }}" @if(request()->routeIs('segment.pln')) aria-current="page" @endif>
                            Segmen PLN
                        </a>
                        <a href="{{ route('segment.publik') }}" class="viewer-nav-link {{ request()->routeIs('segment.publik') ? 'is-active' : '' }}" @if(request()->routeIs('segment.publik')) aria-current="page" @endif>
                            Segmen Publik
                        </a>
                        <a href="{{ route('sales.index') }}" class="viewer-nav-link {{ request()->routeIs('sales.*') || request()->routeIs('performance.*') ? 'is-active' : '' }}" @if(request()->routeIs('sales.*') || request()->routeIs('performance.*')) aria-current="page" @endif>
                            Sales
                        </a>
                    </nav>

                    {{-- Kanan: Aksi Login Admin / Profil / Switcher Pratinjau + Mobile Menu --}}
                    <div class="flex items-center gap-2.5">
                        @if($isAdminUser)
                            <form method="POST" action="{{ route('admin.preview.update') }}" class="hidden items-center gap-1.5 md:flex">
                                @csrf
                                <label for="preview-mode" class="text-[11px] font-semibold text-muted">Pratinjau</label>
                                <select id="preview-mode" name="mode" class="select h-8 w-auto rounded-full py-0 text-xs">
                                    <option value="admin">Admin</option>
                                    <option value="internal" selected>Pengguna Internal</option>
                                </select>
                                <button type="submit" class="btn btn-outline btn-sm rounded-full">Terapkan</button>
                            </form>
                        @endif

                        @auth
                            <div class="hidden items-center gap-2 sm:flex">
                                <span class="grid size-8 shrink-0 place-items-center rounded-full bg-brand-700 text-[11px] font-bold text-white ring-2 ring-soft" aria-hidden="true">{{ $userInitials }}</span>
                                <span class="leading-tight">
                                    <span class="block text-xs font-semibold text-ink">{{ $user->name }}</span>
                                    <span class="block text-[10px] font-medium text-muted">{{ $previewingAsPimpinan ? 'Pengguna Internal (pratinjau)' : ucfirst($user->role) }}</span>
                                </span>
                            </div>
                            <form method="POST" action="{{ route('logout') }}" class="hidden sm:block">
                                @csrf
                                <button type="submit" class="btn btn-outline btn-sm rounded-full">
                                    <x-icon name="log-out" class="size-3.5" />
                                    <span>Logout</span>
                                </button>
                            </form>
                        @else
                            <a href="{{ route('login') }}" class="btn-pln-gradient hidden px-4 py-2 text-xs sm:inline-flex">
                                <x-icon name="log-in" class="size-3.5" />
                                <span>Login Admin</span>
                            </a>
                        @endauth

                        <button id="sidebar-toggle" type="button" class="btn btn-ghost btn-sm rounded-full px-2.5 lg:hidden" aria-controls="viewer-mobile-menu" aria-expanded="false" aria-label="Buka menu">
                            <x-icon name="menu" class="size-5 text-[#0A3D6B]" />
                        </button>
                    </div>
                </div>

                {{-- Dropdown Menu Mobile (< lg) --}}
                <div id="viewer-mobile-menu" class="viewer-navbar mt-2 hidden p-3 lg:hidden">
                    <nav class="flex flex-col gap-1" aria-label="Navigasi mobile">
                        <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'is-active' : '' }}">
                            <x-icon name="layout-dashboard" class="size-4 shrink-0" />
                            <span class="flex-1">Dashboard Utama</span>
                        </a>
                        <a href="{{ route('segment.pln') }}" class="nav-link {{ request()->routeIs('segment.pln') ? 'is-active' : '' }}">
                            <x-icon name="zap" class="size-4 shrink-0" />
                            <span class="flex-1">Segmen PLN</span>
                        </a>
                        <a href="{{ route('segment.publik') }}" class="nav-link {{ request()->routeIs('segment.publik') ? 'is-active' : '' }}">
                            <x-icon name="building-2" class="size-4 shrink-0" />
                            <span class="flex-1">Segmen Publik</span>
                        </a>
                        <a href="{{ route('sales.index') }}" class="nav-link {{ request()->routeIs('sales.*') || request()->routeIs('performance.*') ? 'is-active' : '' }}">
                            <x-icon name="users" class="size-4 shrink-0" />
                            <span class="flex-1">Sales</span>
                        </a>
                    </nav>

                    <div class="mt-3 border-t border-line pt-3">
                        @if($isAdminUser)
                            <form method="POST" action="{{ route('admin.preview.update') }}" class="mb-3 flex items-center gap-2">
                                @csrf
                                <select name="mode" class="select h-9 flex-1 text-xs">
                                    <option value="admin">Mode Admin</option>
                                    <option value="internal" selected>Pengguna Internal (pratinjau)</option>
                                </select>
                                <button type="submit" class="btn btn-outline btn-sm">Terapkan</button>
                            </form>
                        @endif

                        @auth
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="btn btn-outline w-full rounded-full">
                                    <x-icon name="log-out" class="size-4" />
                                    <span>Logout ({{ $user->name }})</span>
                                </button>
                            </form>
                        @else
                            <a href="{{ route('login') }}" class="btn-pln-gradient w-full">
                                <x-icon name="log-in" class="size-4" />
                                <span>Login Admin</span>
                            </a>
                        @endauth
                    </div>
                </div>
            </div>
        </header>

        {{-- Hero Banner Korporat PLN Icon Plus --}}
        <section data-print-hide class="viewer-hero overflow-hidden">
            <div class="relative z-10 mx-auto max-w-[1440px] px-4 sm:px-6 lg:px-8 {{ $isExecutiveHero ? 'pb-16 pt-28 sm:pb-20 sm:pt-32 lg:pb-24 lg:pt-36' : 'pb-12 pt-24 sm:pb-14 sm:pt-28' }}">
                @if($isExecutiveHero)
                    <div class="max-w-2xl">
                        <span class="inline-flex items-center gap-2 rounded-full border border-white/25 bg-white/15 px-3.5 py-1 text-[11px] font-semibold uppercase tracking-[0.14em] text-white backdrop-blur-sm">
                            <span class="size-1.5 rounded-full bg-emerald-300"></span>
                            PLN Icon Plus · SBU Regional Sumbagsel
                        </span>
                        <h1 class="mt-4 font-display text-3xl font-extrabold leading-[1.15] tracking-tight text-white drop-shadow-sm sm:text-4xl lg:text-[42px]">
                            Dashboard Pendapatan &amp; Kinerja Sumbagsel
                        </h1>
                        <p class="mt-3 max-w-xl text-sm leading-relaxed text-white/90 sm:text-base">
                            Pantau realisasi pendapatan, proyeksi tahunan, dan performa sales Segmen PLN serta Segmen Publik secara akurat dan transparan.
                        </p>
                        <div class="mt-6 flex flex-wrap items-center gap-3">
                            <button type="button" data-scroll-to="#revenue-dashboard" class="btn-pln-gradient px-6 py-2.5">
                                <span>Lihat Ringkasan</span>
                                <x-icon name="chevron-down" class="size-4" />
                            </button>
                            <span class="inline-flex items-center gap-2 rounded-full border border-white/25 bg-white/15 px-4 py-2 text-xs font-medium text-white backdrop-blur-sm">
                                <x-icon name="refresh-cw" class="size-3.5" />
                                @if($latestImport)
                                    Data diperbarui {{ ($latestImport->completed_at ?? $latestImport->created_at)?->format('d/m/Y H:i') }} WIB
                                @else
                                    Belum ada upload data
                                @endif
                            </span>
                        </div>
                    </div>
                @else
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                        <div>
                            <nav aria-label="Breadcrumb" class="flex items-center gap-1.5 text-xs font-medium text-white/80">
                                <a href="{{ route('dashboard') }}" class="hover:text-white">Beranda</a>
                                <x-icon name="chevron-right" class="size-3 opacity-75" />
                                <span class="font-semibold text-white">@yield('breadcrumb', 'Dashboard')</span>
                            </nav>
                            <h1 class="mt-2 font-display text-2xl font-extrabold tracking-tight text-white drop-shadow-sm sm:text-3xl">
                                @yield('page-heading', 'Dashboard Utama')
                            </h1>
                        </div>
                        <span class="inline-flex w-fit items-center gap-2 rounded-full border border-white/25 bg-white/15 px-3.5 py-1.5 text-xs font-medium text-white backdrop-blur-sm">
                            <x-icon name="refresh-cw" class="size-3.5" />
                            @if($latestImport)
                                Diperbarui {{ ($latestImport->completed_at ?? $latestImport->created_at)?->format('d/m/Y H:i') }} WIB
                            @else
                                Belum ada upload data
                            @endif
                        </span>
                    </div>
                @endif
            </div>
        </section>

        {{-- Konten Utama (Seluruh fitur, chart, tabel, dan modal 100% utuh) --}}
        <div id="app-main" class="relative z-10 -mt-6">
            <main class="mx-auto flex w-full max-w-[1440px] flex-col gap-5 px-4 pb-10 sm:px-6 lg:px-8">
                <div class="hidden print:block">
                    <p class="text-xs text-muted">PT Indonesia Comnets Plus · SBU Regional Sumbagsel</p>
                    <h1 class="text-xl font-bold text-ink">@yield('page-heading', 'Dashboard Utama')</h1>
                </div>
                @yield('content')
            </main>

            <footer data-print-hide class="border-t border-line/80 bg-white/60 backdrop-blur-sm">
                <div class="mx-auto flex max-w-[1440px] flex-col items-center justify-between gap-2 px-4 py-5 text-[11px] text-muted sm:flex-row sm:px-6 lg:px-8">
                    <p>© {{ now()->year }} PT Indonesia Comnets Plus (PLN Icon Plus) · SBU Regional Sumbagsel</p>
                    <p>Dashboard internal, data bersifat rahasia perusahaan.</p>
                </div>
            </footer>
        </div>

        @if(session('success'))
            <script>
                window.flashToast = {{ \Illuminate\Support\Js::from(['message' => session('success'), 'type' => 'success']) }};
            </script>
        @endif
    </body>
@endif
</html>
