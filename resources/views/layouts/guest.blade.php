<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <title>@yield('title', 'Login Admin') · PLN Icon Plus Sumbagsel</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-ice font-sans text-ink antialiased">
    <div class="relative flex min-h-screen items-center justify-center overflow-hidden bg-ice px-4 py-10">
        <div aria-hidden="true" class="pointer-events-none absolute inset-0">
            <div class="absolute -left-32 -top-32 size-[420px] rounded-full bg-soft/80 blur-3xl"></div>
            <div class="absolute -bottom-40 -right-24 size-[480px] rounded-full bg-[#9EDDE7]/60 blur-3xl"></div>
            <div class="absolute inset-0 bg-[linear-gradient(to_right,rgba(0,162,185,0.07)_1px,transparent_1px),linear-gradient(to_bottom,rgba(0,162,185,0.07)_1px,transparent_1px)] bg-[size:44px_44px] [mask-image:radial-gradient(ellipse_at_center,black_30%,transparent_75%)]"></div>
        </div>
        <main class="relative w-full max-w-[440px]">
            @yield('content')
        </main>
    </div>
</body>
</html>
