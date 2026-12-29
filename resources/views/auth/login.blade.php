@extends('layouts.guest')

@section('title', 'Login Admin')

@section('content')
    <div class="animate-fade-up">
        <div class="card overflow-hidden">
            <div class="h-1.5 bg-gradient-to-r from-brand via-[#4DBFD0] to-brand-700"></div>
            <div class="px-7 pb-7 pt-8 sm:px-9">
                <div class="flex flex-col items-center text-center">
                    <x-logo size="lg" />
                    <p class="mt-4 text-[11px] font-semibold uppercase tracking-[0.14em] text-brand-700">PLN Icon Plus · SBU Regional Sumbagsel</p>
                    <h1 class="mt-1.5 text-xl font-extrabold text-ink">Masuk Panel Admin</h1>
                    <p class="mt-1.5 max-w-xs text-sm text-muted">Kelola unggahan data pendapatan &amp; sales performance.</p>
                </div>

                @if($errors->any())
                    <div role="alert" class="mt-6 flex items-start gap-2.5 rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-3 text-sm text-rose-700">
                        <x-icon name="circle-x" class="mt-0.5 size-4 shrink-0" />
                        <div class="space-y-1">
                            @foreach($errors->all() as $error)
                                <p>{{ $error }}</p>
                            @endforeach
                        </div>
                    </div>
                @endif

                <form method="POST" action="{{ route('login.store') }}" class="mt-6 flex flex-col gap-4">
                    @csrf
                    <div>
                        <label for="email" class="field-label">Email</label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-muted">
                                <x-icon name="mail" class="size-4" />
                            </span>
                            <input
                                id="email"
                                name="email"
                                type="email"
                                value="{{ old('email') }}"
                                autocomplete="username"
                                required
                                autofocus
                                class="input h-11 pl-10 @error('email') input-error @enderror"
                                placeholder="nama@iconpln.co.id"
                            >
                        </div>
                    </div>

                    <div>
                        <div class="mb-1.5 flex items-center justify-between">
                            <label for="password" class="text-xs font-semibold text-ink">Password</label>
                            <span class="text-[11px] text-muted">Lupa password? Hubungi TI Regional</span>
                        </div>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-muted">
                                <x-icon name="lock" class="size-4" />
                            </span>
                            <input
                                id="password"
                                name="password"
                                type="password"
                                autocomplete="current-password"
                                required
                                class="input h-11 px-10 @error('password') input-error @enderror"
                                placeholder="Masukkan password"
                            >
                            <button
                                type="button"
                                data-toggle-pw
                                class="absolute inset-y-0 right-1 my-auto grid size-9 place-items-center rounded-lg text-muted hover:bg-ice hover:text-ink"
                                aria-label="Tampilkan password"
                            >
                                <span data-icon-eye><x-icon name="eye" class="size-4" /></span>
                                <span data-icon-eye-off class="hidden"><x-icon name="eye-off" class="size-4" /></span>
                            </button>
                        </div>
                    </div>

                    <label class="flex items-center gap-2 text-xs text-muted">
                        <input type="checkbox" name="remember" value="1" class="size-4 rounded border-soft accent-[#00A2B9]">
                        Ingat saya di perangkat ini
                    </label>

                    <button type="submit" class="btn btn-primary mt-1 h-11 w-full">
                        <x-icon name="log-in" class="size-4" />
                        <span>Masuk ke Panel Admin</span>
                    </button>
                </form>

                <div class="my-5 flex items-center gap-3 text-[11px] font-semibold uppercase tracking-wider text-muted">
                    <span class="h-px flex-1 bg-line"></span>
                    atau
                    <span class="h-px flex-1 bg-line"></span>
                </div>

                <a href="{{ route('dashboard') }}" class="btn btn-outline h-11 w-full">
                    <x-icon name="eye" class="size-4" />
                    <span>Masuk sebagai Pelihat</span>
                </a>
                <p class="mt-2 text-center text-[11px] text-muted">
                    Pelihat tidak memerlukan login dan hanya dapat melihat dashboard.
                </p>
            </div>
        </div>

        <a href="{{ route('dashboard') }}" class="mt-5 flex items-center justify-center gap-1.5 text-sm font-semibold text-brand-700 hover:text-brand-900">
            <x-icon name="arrow-left" class="size-4" />
            Kembali ke Dashboard
        </a>
    </div>
@endsection
