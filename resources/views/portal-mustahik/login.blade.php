<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/webp" href="{{ asset('img/garuda.webp') }}">

    <title>Masuk Portal Mustahik — BAZNAS Kota Kediri</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="h-full font-sans antialiased bg-slate-50 text-slate-800" x-data="{ showPass: false }">

    <div class="min-h-screen bg-slate-50 flex flex-col md:flex-row relative overflow-hidden">

        {{-- Left Column: Login Form --}}
        <div class="w-full md:w-6/12 lg:w-5/12 min-h-screen flex flex-col justify-between p-6 sm:p-10 md:p-14 bg-white shadow-2xl z-10">

            <div class="flex items-center justify-between">
                <a href="{{ route('landing') }}" class="flex items-center gap-3 group">
                    <img src="{{ asset('img/garuda.webp') }}" alt="Garuda" class="w-11 h-11 object-contain drop-shadow">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="font-display font-black text-xl text-emerald-800 tracking-tight leading-none">BAZNAS</span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 uppercase tracking-wider">
                                Mustahik
                            </span>
                        </div>
                        <p class="text-[11px] font-semibold text-slate-500 tracking-wider">KOTA KEDIRI</p>
                    </div>
                </a>
                <a href="{{ route('landing.mustahik') }}" class="text-xs font-semibold text-slate-500 hover:text-emerald-700 transition-colors inline-flex items-center gap-1">
                    <i class="ti ti-arrow-left text-sm"></i> Kembali
                </a>
            </div>

            <div class="my-auto max-w-sm w-full mx-auto py-8">
                <div class="mb-7">
                    <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-50 text-amber-800 text-xs font-bold mb-3">
                        <i class="ti ti-heart-handshake text-sm"></i> Portal Khusus Mustahik
                    </div>
                    <h2 class="font-display font-extrabold text-2xl sm:text-3xl text-slate-900 tracking-tight">Masuk Akun Mustahik</h2>
                    <p class="text-slate-500 text-xs sm:text-sm mt-2 leading-relaxed">
                        Pantau status verifikasi, riwayat pengajuan bantuan, dan bantuan yang disalurkan oleh BAZNAS Kota Kediri.
                    </p>
                </div>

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

                <form method="POST" action="{{ route('portal-mustahik.login.store') }}" class="space-y-4">
                    @csrf

                    <div>
                        <label for="login" class="block text-xs font-bold text-slate-700 mb-1.5 uppercase tracking-wider">
                            Email, No. HP, atau NIK (16 Digit)
                        </label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                <i class="ti ti-user text-base"></i>
                            </span>
                            <input id="login" type="text" name="login" value="{{ old('login') }}" required autofocus
                                   placeholder="nama@email.com / 08xxx / NIK 16 digit"
                                   class="w-full pl-10 pr-4 py-2.5 bg-slate-50 border border-slate-200 focus:bg-white focus:border-emerald-600 focus:ring-2 focus:ring-emerald-500/20 rounded-xl text-sm transition-all outline-none">
                        </div>
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label for="password" class="block text-xs font-bold text-slate-700 uppercase tracking-wider">
                                Kata Sandi
                            </label>
                            <a href="{{ route('portal-mustahik.password.request') }}"
                               class="text-xs font-semibold text-emerald-700 hover:text-emerald-800 hover:underline">
                                Lupa kata sandi?
                            </a>
                        </div>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                <i class="ti ti-lock text-base"></i>
                            </span>
                            <input id="password" :type="showPass ? 'text' : 'password'" name="password" required
                                   placeholder="••••••••"
                                   class="w-full pl-10 pr-11 py-2.5 bg-slate-50 border border-slate-200 focus:bg-white focus:border-emerald-600 focus:ring-2 focus:ring-emerald-500/20 rounded-xl text-sm transition-all outline-none">
                            <button type="button" @click="showPass = !showPass"
                                    class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-slate-600">
                                <i class="ti" :class="showPass ? 'ti-eye-off' : 'ti-eye'"></i>
                            </button>
                        </div>
                    </div>

                    <label class="flex items-center gap-2 cursor-pointer text-xs text-slate-600 pt-1">
                        <input type="checkbox" name="remember" class="w-4 h-4 rounded text-emerald-600 focus:ring-emerald-500 border-slate-300">
                        <span>Ingat saya di perangkat ini</span>
                    </label>

                    <button type="submit"
                            class="w-full mt-2 py-3 px-4 rounded-xl font-bold text-sm text-white bg-gradient-to-r from-emerald-600 to-teal-700 hover:from-emerald-700 hover:to-teal-800 shadow-lg shadow-emerald-700/20 transition-all flex items-center justify-center gap-2">
                        <span>Masuk ke Dashboard Mustahik</span>
                        <i class="ti ti-arrow-right text-base"></i>
                    </button>
                </form>

                <div class="mt-8 pt-6 border-t border-slate-100 text-center space-y-3">
                    <p class="text-xs text-slate-500">
                        Belum punya akun Portal Mustahik?
                        <a href="{{ route('portal-mustahik.register') }}" class="font-bold text-emerald-700 hover:text-emerald-800 hover:underline">
                            Daftar Akun Mustahik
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

        {{-- Right Column: Trust Panel --}}
        <div class="hidden md:flex md:w-6/12 lg:w-7/12 bg-gradient-to-br from-emerald-950 via-emerald-900 to-teal-800 text-white p-12 lg:p-16 flex-col justify-between relative overflow-hidden">
            <div class="relative z-10 flex items-center justify-between text-xs text-emerald-200">
                <span class="px-3 py-1 rounded-full bg-white/10 border border-white/15 font-semibold">Portal Layanan Mustahik (SIMBAZNAS)</span>
                <span>Kota Kediri</span>
            </div>

            <div class="relative z-10 max-w-lg space-y-6">
                <div class="w-14 h-14 rounded-2xl bg-amber-400/20 border border-amber-300/30 flex items-center justify-center text-amber-300 text-3xl">
                    <i class="ti ti-clipboard-check"></i>
                </div>
                <h1 class="font-display font-black text-3xl lg:text-4xl leading-tight">
                    Pantau Status Bantuan Anda Secara Transparan
                </h1>
                <p class="text-emerald-100 text-sm lg:text-base leading-relaxed">
                    Setelah mendaftar, Anda dapat meninjau perkembangan verifikasi permohonan bantuan, melihat catatan dari petugas BAZNAS, serta riwayat bantuan yang telah disalurkan kapan saja.
                </p>
                <div class="grid grid-cols-2 gap-4 pt-2">
                    <div class="p-4 rounded-2xl bg-white/10 border border-white/15">
                        <i class="ti ti-progress-check text-2xl text-amber-300 mb-2 block"></i>
                        <h3 class="font-bold text-sm">Lacak Tahapan Real-time</h3>
                        <p class="text-xs text-emerald-100/80 mt-1">Lihat progres dari pengajuan, verifikasi, persetujuan hingga penyaluran.</p>
                    </div>
                    <div class="p-4 rounded-2xl bg-white/10 border border-white/15">
                        <i class="ti ti-shield-lock text-2xl text-emerald-300 mb-2 block"></i>
                        <h3 class="font-bold text-sm">Data Pribadi Terlindungi</h3>
                        <p class="text-xs text-emerald-100/80 mt-1">NIK, nomor HP, dan alamat disimpan aman dalam bentuk terenkripsi.</p>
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
