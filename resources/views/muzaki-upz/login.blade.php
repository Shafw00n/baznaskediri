<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/webp" href="{{ asset('img/garuda.webp') }}">

    <title>Masuk Portal Muzaki UPZ — BAZNAS Kota Kediri</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&family=JetBrains+Mono:wght@500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/dist/tabler-icons.min.css">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="h-full font-sans antialiased bg-slate-50 text-slate-800" x-data="{ showPass: false }">

    <div class="min-h-screen bg-slate-50 flex flex-col md:flex-row relative overflow-hidden">

        {{-- Background glows --}}
        <div class="absolute top-0 left-0 w-80 h-80 bg-emerald-100 rounded-full blur-3xl opacity-50 -translate-x-12 -translate-y-12 pointer-events-none"></div>
        <div class="absolute bottom-0 right-0 w-96 h-96 bg-amber-100 rounded-full blur-3xl opacity-40 translate-x-12 translate-y-12 pointer-events-none"></div>

        {{-- Left Column: Login Form --}}
        <div class="w-full md:w-6/12 lg:w-5/12 min-h-screen flex flex-col justify-between p-6 sm:p-10 md:p-14 bg-white shadow-2xl z-10">

            {{-- Top Header Logo --}}
            <div class="flex items-center justify-between">
                <a href="{{ route('landing') }}" class="flex items-center gap-3 group">
                    <img src="{{ asset('img/garuda.webp') }}" alt="Garuda" class="w-11 h-11 object-contain drop-shadow">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="font-display font-black text-xl text-emerald-800 tracking-tight leading-none">BAZNAS</span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 uppercase tracking-wider">
                                UPZ
                            </span>
                        </div>
                        <p class="text-[11px] font-semibold text-slate-500 tracking-wider">KOTA KEDIRI</p>
                    </div>
                </a>
                <a href="{{ route('landing') }}" class="text-xs font-semibold text-slate-500 hover:text-emerald-700 transition-colors inline-flex items-center gap-1">
                    <i class="ti ti-arrow-left text-sm"></i> Beranda
                </a>
            </div>

            {{-- Form Container --}}
            <div class="my-auto max-w-sm w-full mx-auto py-8">

                <div class="mb-7">
                    <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 text-xs font-bold mb-3">
                        <i class="ti ti-shield-lock text-sm"></i> Portal Khusus Muzaki UPZ
                    </div>
                    <h2 class="font-display font-extrabold text-2xl sm:text-3xl text-slate-900 tracking-tight">Masuk Akun Donatur</h2>
                    <p class="text-slate-500 text-xs sm:text-sm mt-2 leading-relaxed">
                        Masuk untuk memantau riwayat kas masuk ZIS Anda, unduh bukti setor, dan tunaikan ZIS secara terdata.
                    </p>
                </div>

                {{-- Status Alerts --}}
                @if (session('success'))
                    <div class="mb-5 p-3.5 bg-emerald-50 border border-emerald-200 rounded-xl flex items-start gap-2.5 text-emerald-800 text-xs font-medium">
                        <i class="ti ti-circle-check text-base text-emerald-600 shrink-0"></i>
                        <span>{{ session('success') }}</span>
                    </div>
                @endif

                @if (session('error'))
                    <div class="mb-5 p-3.5 bg-red-50 border border-red-200 rounded-xl flex items-start gap-2.5 text-red-800 text-xs font-medium">
                        <i class="ti ti-alert-circle text-base text-red-600 shrink-0"></i>
                        <span>{{ session('error') }}</span>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="mb-5 p-3.5 bg-red-50 border border-red-200 rounded-xl text-red-800 text-xs space-y-1">
                        <div class="flex items-center gap-1.5 font-bold">
                            <i class="ti ti-alert-triangle text-base text-red-600"></i> Terjadi Kesalahan:
                        </div>
                        <ul class="list-disc list-inside pl-1 text-[11px] space-y-0.5">
                            @foreach ($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('muzaki-upz.login.store') }}" class="space-y-4">
                    @csrf

                    {{-- Login Field (Email or Phone) --}}
                    <div>
                        <label for="login" class="block text-xs font-bold text-slate-700 mb-1.5 uppercase tracking-wider">
                            Email atau No. WhatsApp / HP
                        </label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                <i class="ti ti-user text-base"></i>
                            </span>
                            <input id="login"
                                   type="text"
                                   name="login"
                                   value="{{ old('login') }}"
                                   required
                                   autofocus
                                   placeholder="nama@email.com atau 08123456789"
                                   class="w-full pl-10 pr-4 py-2.5 bg-slate-50 border border-slate-200 focus:bg-white focus:border-emerald-600 focus:ring-2 focus:ring-emerald-500/20 rounded-xl text-sm transition-all outline-none">
                        </div>
                    </div>

                    {{-- Password Field --}}
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label for="password" class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
                                Kata Sandi
                            </label>
                        </div>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                <i class="ti ti-lock text-base"></i>
                            </span>
                            <input id="password"
                                   :type="showPass ? 'text' : 'password'"
                                   name="password"
                                   required
                                   placeholder="••••••••"
                                   class="w-full pl-10 pr-11 py-2.5 bg-slate-50 border border-slate-200 focus:bg-white focus:border-emerald-600 focus:ring-2 focus:ring-emerald-500/20 rounded-xl text-sm transition-all outline-none">
                            <button type="button"
                                    @click="showPass = !showPass"
                                    class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-slate-600 focus:outline-none">
                                <i class="ti" :class="showPass ? 'ti-eye-off' : 'ti-eye'"></i>
                            </button>
                        </div>
                    </div>

                    {{-- Remember Me --}}
                    <div class="flex items-center justify-between text-xs pt-1">
                        <label class="flex items-center gap-2 cursor-pointer text-slate-600">
                            <input type="checkbox"
                                   name="remember"
                                   class="w-4 h-4 rounded text-emerald-600 focus:ring-emerald-500 border-slate-300">
                            <span>Ingat saya di perangkat ini</span>
                        </label>
                    </div>

                    {{-- Submit Button --}}
                    <button type="submit"
                            class="w-full mt-2 py-3 px-4 rounded-xl font-bold text-sm text-white bg-gradient-to-r from-emerald-600 to-teal-700 hover:from-emerald-700 hover:to-teal-800 shadow-lg shadow-emerald-700/20 active:scale-[0.99] transition-all flex items-center justify-center gap-2">
                        <span>Masuk ke Dashboard</span>
                        <i class="ti ti-arrow-right text-base"></i>
                    </button>
                </form>

                {{-- Quick Link Divider --}}
                <div class="mt-8 pt-6 border-t border-slate-100 text-center space-y-3">
                    <p class="text-xs text-slate-500">
                        Belum punya akun Muzaki UPZ?
                        <a href="{{ route('muzaki-upz.register') }}" class="font-bold text-emerald-700 hover:text-emerald-800 hover:underline">
                            Daftar Muzaki UPZ Sekarang
                        </a>
                    </p>

                    <div class="p-3 bg-amber-50 rounded-xl border border-amber-100 text-xs text-amber-900 flex items-center justify-between gap-2">
                        <span class="text-left font-medium">Ingin bayar ZIS langsung tanpa login?</span>
                        <a href="{{ route('public.bayar-zis') }}" class="px-2.5 py-1 bg-amber-600 hover:bg-amber-700 text-white font-bold rounded-lg shrink-0 transition-colors">
                            Bayar Langsung
                        </a>
                    </div>
                </div>

            </div>

            {{-- Footer Note --}}
            <div class="text-center text-[11px] text-slate-400">
                &copy; {{ date('Y') }} BAZNAS Kota Kediri &bull; Amanah, Transparan, Profesional
            </div>

        </div>

        {{-- Right Column: Showcase / Feature Highlights (7/12) --}}
        <div class="hidden md:flex flex-1 bg-gradient-to-br from-emerald-900 via-emerald-800 to-teal-950 p-12 lg:p-16 flex-col justify-between text-white relative overflow-hidden">

            {{-- Glow circles --}}
            <div class="absolute -right-20 -top-20 w-96 h-96 rounded-full bg-emerald-500/20 blur-3xl pointer-events-none"></div>
            <div class="absolute -left-20 -bottom-20 w-96 h-96 rounded-full bg-amber-500/10 blur-3xl pointer-events-none"></div>

            {{-- Top Tagline --}}
            <div class="relative z-10 flex items-center justify-between">
                <span class="px-3.5 py-1.5 rounded-full bg-white/10 backdrop-blur-md text-xs font-semibold border border-white/20 tracking-wide text-emerald-200">
                    Sistem Informasi Manajemen BAZNAS (SIMBAZNAS)
                </span>
                <span class="text-xs text-emerald-200/70 font-mono">Kota Kediri</span>
            </div>

            {{-- Center Hero Banner --}}
            <div class="relative z-10 max-w-lg my-auto space-y-6">
                <div class="inline-flex p-3 rounded-2xl bg-white/10 backdrop-blur-md border border-white/20 text-emerald-300 text-3xl">
                    <i class="ti ti-receipt-tax"></i>
                </div>
                <h1 class="font-display font-extrabold text-3xl lg:text-4xl leading-tight">
                    Transparansi ZIS Anda Terjaga dengan Nyata
                </h1>
                <p class="text-emerald-100/90 text-sm leading-relaxed">
                    Setiap rupiah Zakat, Infaq, dan Sedekah yang Anda tunaikan melalui UPZ tercatat langsung di pembukuan kas masuk BAZNAS Kota Kediri. Pantau status verifikasi dan simpan kuitansi digital Anda kapan saja.
                </p>

                {{-- Feature Cards --}}
                <div class="grid grid-cols-2 gap-3.5 pt-4">
                    <div class="p-4 rounded-2xl bg-white/5 backdrop-blur border border-white/10">
                        <div class="w-8 h-8 rounded-lg bg-emerald-500/20 flex items-center justify-center text-emerald-300 mb-2">
                            <i class="ti ti-history text-lg"></i>
                        </div>
                        <h4 class="font-bold text-xs text-white">Riwayat Kas Masuk</h4>
                        <p class="text-[11px] text-emerald-200/80 mt-1">Lacak setiap setoran ZIS beserta status dan nominalnya.</p>
                    </div>

                    <div class="p-4 rounded-2xl bg-white/5 backdrop-blur border border-white/10">
                        <div class="w-8 h-8 rounded-lg bg-amber-500/20 flex items-center justify-center text-amber-300 mb-2">
                            <i class="ti ti-certificate text-lg"></i>
                        </div>
                        <h4 class="font-bold text-xs text-white">Bukti Setor Resmi</h4>
                        <p class="text-[11px] text-emerald-200/80 mt-1">Unduh & cetak kuitansi ber-NPWZ sah BAZNAS Kediri.</p>
                    </div>
                </div>
            </div>

            {{-- Bottom Quote --}}
            <div class="relative z-10 pt-6 border-t border-white/10 text-xs text-emerald-200/80 italic">
                "Ambillah zakat dari sebagian harta mereka, dengan zakat itu kamu membersihkan dan mensucikan mereka..." (QS. At-Taubah: 103)
            </div>

        </div>

    </div>

</body>
</html>
