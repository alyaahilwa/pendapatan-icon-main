<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Masuk · Pendapatan Icon+</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="grid min-h-screen place-items-center bg-slate-50 p-5 text-slate-800 antialiased">
    <main class="w-full max-w-md rounded-3xl border border-slate-200 bg-white p-7 shadow-sm sm:p-9">
        <div class="mb-8">
            <span class="grid size-12 place-items-center rounded-2xl bg-[#0F4C5C] text-lg font-bold text-emerald-200">I+</span>
            <p class="mt-5 text-xs font-semibold uppercase tracking-[0.16em] text-[#1B7F79]">SBU Regional Sumbagsel</p>
            <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900">Masuk ke dashboard</h1>
            <p class="mt-2 text-sm text-slate-500">Gunakan akun yang diberikan oleh administrator.</p>
        </div>

        @if($errors->any())
            <div role="alert" class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('login.store') }}" class="space-y-5">
            @csrf
            <label class="block text-sm font-medium text-slate-700">
                Email
                <input name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus class="filter-select">
            </label>
            <label class="block text-sm font-medium text-slate-700">
                Kata sandi
                <input name="password" type="password" autocomplete="current-password" required class="filter-select">
            </label>
            <label class="flex items-center gap-2 text-sm text-slate-600">
                <input name="remember" type="checkbox" value="1" class="rounded border-slate-300 text-[#0F4C5C] focus:ring-[#1B7F79]">
                Ingat saya
            </label>
            <button type="submit" class="w-full rounded-xl bg-[#0F4C5C] px-4 py-3 text-sm font-semibold text-white transition hover:bg-[#0b3c49]">Masuk</button>
        </form>
    </main>
</body>
</html>
