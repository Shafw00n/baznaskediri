<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/webp" href="{{ asset('img/garuda.webp') }}">

    <title>Lupa Kata Sandi {{ $meta['label'] }} — BAZNAS Kota Kediri</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="h-full font-sans antialiased bg-slate-50 text-slate-800">

    <div class="min-h-screen bg-slate-50 flex flex-col md:flex-row relative overflow-hidden">

        {{-- Left Column: Request Form --}}
        <div class="w-full md:w-6/12 lg:w-5/12 min-h-screen flex flex-col justify-between p-6 sm:p-10 md:p-14 bg-white shadow-2xl z-10">

            <div class="flex items-center justify-between">
                <a href="{{ route('landing') }}" class="flex items-center gap-3 group">
                    <img src="{{ asset('img/garuda.webp') }}" alt="Garuda" class="w-11 h-11 object-contain drop-shadow">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="font-display font-black text-xl text-emerald-800 tracking-tight leading-none">BAZNAS</span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 uppercase tracking-wider">
                                {{ $meta['badge'] }}
                            </span>
                        </div>
                        <p class="text-[11px] font-semibold text-slate-500 tracking-wider">KOTA KEDIRI</p>
                    </div>
                </a>
                <a href="{{ route($meta['login_route']) }}" class="text-xs font-semibold text-slate-500 hover:text-emerald-700 transition-colors inline-flex items-center gap-1">
                    <i class="ti ti-arrow-left text-sm"></i> Kembali Login
                </a>
            </div>

            <div class="my-auto max-w-sm w-full mx-auto py-8">
                <div class="mb-7">
                    <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 text-xs font-bold mb-3">
                        <i class="ti ti-brand-whatsapp text-sm"></i> Pemulihan Akun via WhatsApp
                    </div>
                    <h2 class="font-display font-extrabold text-2xl sm:text-3xl text-slate-900 tracking-tight">Lupa Kata Sandi?</h2>
                    <p class="text-slate-500 text-xs sm:text-sm mt-2 leading-relaxed">
                        Masukkan identitas akun {{ $meta['label'] }} Anda. Tautan resmi untuk mengatur ulang kata sandi akan dikirim ke nomor <strong>WhatsApp</strong> yang terdaftar.
                    </p>
                </div>

                @if (session('status'))
                    <div class="mb-5 p-4 bg-emerald-50 border border-emerald-200 rounded-xl flex items-start gap-2.5 text-emerald-800 text-xs leading-relaxed font-medium">
                        <i class="ti ti-circle-check text-base text-emerald-600 shrink-0 mt-0.5"></i>
                        <span>{{ session('status') }}</span>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="mb-5 p-3.5 bg-red-50 border border-red-200 rounded-xl text-red-800 text-xs space-y-1">
                        <div class="flex items-center gap-1.5 font-bold">
                            <i class="ti ti-alert-triangle text-base text-red-600"></i> Perhatian:
                        </div>
                        <ul class="list-disc list-inside pl-1 text-[11px] space-y-0.5">
                            @foreach ($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route($meta['wa_route']) }}" class="space-y-4">
                    @csrf

                    <div>
                        <label for="login" class="block text-xs font-bold text-slate-700 mb-1.5 uppercase tracking-wider">
                            {{ $meta['login_label'] }}
                        </label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                <i class="ti ti-user text-base"></i>
                            </span>
                            <input id="login" type="text" name="login" value="{{ old('login') }}" required autofocus
                                   placeholder="{{ $meta['login_placeholder'] }}"
                                   class="w-full pl-10 pr-4 py-2.5 bg-slate-50 border border-slate-200 focus:bg-white focus:border-emerald-600 focus:ring-2 focus:ring-emerald-500/20 rounded-xl text-sm transition-all outline-none">
                        </div>
                    </div>

                    <button type="submit"
                            class="w-full py-3 px-4 rounded-xl font-bold text-sm text-white bg-gradient-to-r from-emerald-600 to-teal-700 hover:from-emerald-700 hover:to-teal-800 shadow-lg shadow-emerald-700/20 transition-all flex items-center justify-center gap-2">
                        <i class="ti ti-brand-whatsapp text-base"></i>
                        <span>Kirim Tautan Reset ke WhatsApp</span>
                    </button>
                </form>

                @if (! empty($settings['contact_whatsapp']))
                    <div class="mt-6 p-3.5 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-600 space-y-2">
                        <p class="font-semibold text-slate-700">Nomor WhatsApp Anda sudah ganti atau belum terdaftar?</p>
                        <p class="leading-relaxed text-[11px]">Hubungi admin BAZNAS Kota Kediri melalui WhatsApp resmi untuk bantuan verifikasi &amp; pembaruan kontak.</p>
                        <a href="https://wa.me/{{ $settings['contact_whatsapp'] }}?text={{ urlencode('Assalamualaikum, saya lupa kata sandi akun ' . $meta['label'] . ' dan membutuhkan bantuan reset akun.') }}"
                           target="_blank" rel="noopener noreferrer"
                           class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs transition-colors">
                            <i class="ti ti-brand-whatsapp text-sm"></i> Hubungi Admin BAZNAS
                        </a>
                    </div>
                @endif

                <div class="mt-8 pt-6 border-t border-slate-100 text-center">
                    <p class="text-xs text-slate-500">
                        Ingat kata sandi Anda?
                        <a href="{{ route($meta['login_route']) }}" class="font-bold text-emerald-700 hover:text-emerald-800 hover:underline">
                            Kembali ke Halaman Masuk
                        </a>
                    </p>
                </div>
            </div>

            <div class="text-[11px] text-slate-400 flex items-center justify-between">
                <span>&copy; {{ date('Y') }} BAZNAS Kota Kediri</span>
                <span class="inline-flex items-center gap-1 text-emerald-700 font-medium">
                    <i class="ti ti-shield-lock"></i> Enkripsi AES-256
                </span>
            </div>
        </div>

        {{-- Right Column: Security Info Panel --}}
        <div class="hidden md:flex md:w-6/12 lg:w-7/12 bg-gradient-to-br from-emerald-950 via-emerald-900 to-teal-800 text-white p-12 lg:p-16 flex-col justify-between relative overflow-hidden">
            <div class="relative z-10 flex items-center justify-between text-xs text-emerald-200">
                <span class="px-3 py-1 rounded-full bg-white/10 border border-white/15 font-semibold">{{ $meta['label'] }} (SIMBAZNAS)</span>
                <span>Kota Kediri</span>
            </div>

            <div class="relative z-10 max-w-lg space-y-6">
                <div class="w-14 h-14 rounded-2xl bg-emerald-400/20 border border-emerald-300/30 flex items-center justify-center text-emerald-300 text-3xl">
                    <i class="ti ti-key"></i>
                </div>
                <h1 class="font-display font-black text-3xl lg:text-4xl leading-tight">
                    Pemulihan Akun Cepat &amp; Aman via WhatsApp
                </h1>
                <p class="text-emerald-100 text-sm lg:text-base leading-relaxed">
                    Tautan atur ulang hanya berlaku sekali pakai dan akan kedaluwarsa otomatis demi menjaga keamanan data pribadi Anda.
                </p>
                <div class="grid grid-cols-2 gap-4 pt-2">
                    <div class="p-4 rounded-2xl bg-white/10 border border-white/15">
                        <i class="ti ti-clock-shield text-2xl text-amber-300 mb-2 block"></i>
                        <h3 class="font-bold text-sm">Berlaku Terbatas</h3>
                        <p class="text-xs text-emerald-100/80 mt-1">Tautan reset kedaluwarsa otomatis dalam 60 menit dan hangus setelah dipakai.</p>
                    </div>
                    <div class="p-4 rounded-2xl bg-white/10 border border-white/15">
                        <i class="ti ti-lock-check text-2xl text-emerald-300 mb-2 block"></i>
                        <h3 class="font-bold text-sm">Proteksi Lapis Ganda</h3>
                        <p class="text-xs text-emerald-100/80 mt-1">Akun dengan NIK tetap diverifikasi 4 digit terakhir NIK saat menyimpan sandi baru.</p>
                    </div>
                </div>
            </div>

            <div class="relative z-10 text-xs text-emerald-200/70">
                Badan Amil Zakat Nasional (BAZNAS) Kota Kediri
            </div>
        </div>
    </div>

</body>

</html>
