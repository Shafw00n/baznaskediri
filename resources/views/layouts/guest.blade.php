<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/webp" href="{{ asset('img/garuda.webp') }}">

    <title>{{ config('app.name', 'SIMBAZNAS Kediri') }} — {{ $title ?? 'Autentikasi' }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased min-h-screen bg-gradient-to-br from-emerald-950 via-emerald-900 to-emerald-700 flex items-center justify-center px-4 py-10">

    <div class="w-full max-w-md">
        {{-- Brand --}}
        <div class="mb-8 flex flex-col items-center text-center">
            <div class="flex h-16 w-16 items-center justify-center rounded-2xl bg-white/10 backdrop-blur-sm border border-white/20 mb-4">
                <img src="{{ asset('img/garuda.webp') }}" alt="{{ config('app.name') }}" class="h-11 w-11 object-contain">
            </div>
            <h1 class="font-display text-xl font-extrabold text-white tracking-tight">{{ config('app.name', 'SIMBAZNAS Kediri') }}</h1>
            <p class="mt-1 text-sm text-emerald-100/70">Badan Amil Zakat Nasional Kota Kediri</p>
        </div>

        <div class="rounded-3xl bg-white p-7 shadow-2xl shadow-emerald-950/30 border border-white/10">
            {{ $slot }}
        </div>

        <p class="mt-6 text-center text-xs text-emerald-100/50">
            &copy; {{ date('Y') }} BAZNAS Kota Kediri. Hak Cipta Dilindungi.
        </p>
    </div>
</body>
</html>
