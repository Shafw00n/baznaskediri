<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'SIMBAZNAS Kediri') }} — Masuk</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&family=JetBrains+Mono:wght@500;600&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="h-full font-sans antialiased bg-slate-50 overflow-hidden">

    <div class="min-h-screen bg-slate-50 flex flex-col md:flex-row relative overflow-hidden font-sans">

        {{-- Decorative blurred shapes --}}
        <div class="absolute top-0 left-0 w-64 h-64 bg-emerald-100 rounded-full blur-3xl opacity-40 -translate-x-10 -translate-y-10 pointer-events-none"></div>
        <div class="absolute bottom-0 right-0 w-96 h-96 bg-emerald-200 rounded-full blur-3xl opacity-30 translate-x-10 translate-y-10 pointer-events-none"></div>

        {{-- ===== LEFT COLUMN: Form (5/12) ===== --}}
        <div class="w-full md:w-5/12 min-h-screen md:min-h-0 flex flex-col justify-between p-6 sm:p-8 md:p-12 lg:p-16 bg-white shadow-xl z-10">

            {{-- Top Header Logo --}}
            <div class="flex items-center gap-3 mb-8">
                <img src="{{ asset('img/garuda.png') }}" alt="Garuda" class="w-12 h-12 object-contain">
                <div>
                    <h1 class="font-display font-extrabold text-xl text-emerald-800 tracking-tight leading-none">BAZNAS</h1>
                    <p class="text-xs font-semibold text-gold-600 tracking-wider">KOTA KEDIRI</p>
                </div>
            </div>

            {{-- Center: Login Form --}}
            <div class="my-auto max-w-sm w-full mx-auto">

                <div class="mb-8">
                    <h2 class="font-display font-bold text-2xl text-slate-800 tracking-tight">Selamat Datang👋</h2>
                    <p class="text-slate-500 text-sm mt-2">
                        Silakan masuk ke portal manajemen data zakat, infaq, dan sedekah BAZNAS Kota Kediri.
                    </p>
                </div>

                {{-- Error Alert --}}
                @if ($errors->any())
                <div x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 -translate-y-2" x-transition:enter-end="opacity-100 translate-y-0"
                    class="mb-6 p-4 bg-red-50 border border-red-100 rounded-xl flex items-start gap-3 text-red-700 text-xs">
                    <svg class="w-4 h-4 mt-0.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                    </svg>
                    <div>
                        <span class="font-semibold">Gagal masuk:</span>
                        <ul class="list-disc list-inside mt-0.5">
                            @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
                @endif

                @if (session('status'))
                <div x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 -translate-y-2" x-transition:enter-end="opacity-100 translate-y-0"
                    class="mb-6 p-4 bg-emerald-50 border border-emerald-100 rounded-xl flex items-start gap-3 text-emerald-700 text-xs">
                    <svg class="w-4 h-4 mt-0.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span>{{ session('status') }}</span>
                </div>
                @endif

                <form method="POST" action="{{ route('login') }}" class="space-y-5"
                    x-data="{ loading: false }"
                    @@submit="loading = true">
                    @csrf

                    {{-- Email --}}
                    <div>
                        <label for="email" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-2">Alamat E-mail</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                <svg class="w-[18px] h-[18px]" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75" />
                                </svg>
                            </div>
                            <input id="email"
                                type="email"
                                name="email"
                                value="{{ old('email') }}"
                                required autofocus autocomplete="username"
                                placeholder="admin@baznas.kediri.go.id"
                                class="w-full pl-11 pr-4 py-3 bg-slate-50 hover:bg-slate-100 focus:bg-white border border-slate-200 focus:border-emerald-600 rounded-xl text-sm text-slate-800 outline-none transition-all focus:ring-4 focus:ring-emerald-100 font-medium">
                        </div>
                    </div>

                    {{-- Password --}}
                    <div x-data="{ show: false }">
                        <div class="flex justify-between items-center mb-2">
                            <label for="password" class="block text-xs font-semibold text-slate-600 uppercase tracking-wider">Password</label>
                            <a href="#" onclick="alert('Fitur reset password silakan menghubungi Koordinator IT BAZNAS Kota Kediri.'); return false;"
                                class="text-xs text-emerald-600 hover:text-emerald-700 font-medium">Lupa Password?</a>
                        </div>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                <svg class="w-[18px] h-[18px]" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 5.25a3 3 0 013 3m3 0a6 6 0 01-7.029 5.912c-.563-.097-1.159.026-1.563.43L10.5 17.25H8.25v2.25H6v2.25H2.25v-2.818c0-.597.237-1.17.659-1.591l6.499-6.499c.404-.404.527-1 .43-1.563A6 6 0 1121.75 8.25z" />
                                </svg>
                            </div>
                            <input :type="show ? 'text' : 'password'"
                                id="password"
                                name="password"
                                required autocomplete="current-password"
                                placeholder="Masukkan password"
                                class="w-full pl-11 pr-10 py-3 bg-slate-50 hover:bg-slate-100 focus:bg-white border border-slate-200 focus:border-emerald-600 rounded-xl text-sm text-slate-800 outline-none transition-all focus:ring-4 focus:ring-emerald-100 font-medium font-mono">
                            <button type="button"
                                @@click="show = !show"
                                class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600">
                                <svg x-show="!show" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                                <svg x-show="show" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    {{-- Remember --}}
                    <div class="flex items-center">
                        <input id="remember" type="checkbox" name="remember"
                            class="h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500 accent-emerald-600"
                            {{ old('remember') ? 'checked' : '' }}>
                        <label for="remember" class="ml-2 text-xs text-slate-600 select-none">Ingat perangkat ini untuk 24 jam ke depan</label>
                    </div>

                    {{-- Submit --}}
                    <button type="submit"
                        :disabled="loading"
                        class="w-full py-3 px-4 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-sm font-semibold shadow-lg shadow-emerald-600/20 hover:shadow-xl transition-all flex items-center justify-center gap-2">
                        <template x-if="loading">
                            <svg class="animate-spin h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z" />
                            </svg>
                        </template>
                        <span x-text="loading ? 'Menghubungkan...' : 'Masuk Aplikasi'"></span>
                    </button>
                </form>

                {{-- Quick Admin Test Selectors --}}
                <div class="mt-8 pt-6 border-t border-slate-100">
                    <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-3 flex items-center gap-1">
                        <svg class="w-3.5 h-3.5 text-gold-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09zM18.259 8.715L18 9.75l-.259-1.035a3.375 3.375 0 00-2.455-2.456L14.25 6l1.036-.259a3.375 3.375 0 002.455-2.456L18 2.25l.259 1.035a3.375 3.375 0 002.455 2.456L21.75 6l-1.036.259a3.375 3.375 0 00-2.455 2.456zM16.894 20.567L16.5 21.75l-.394-1.183a2.25 2.25 0 00-1.423-1.423L13.5 18.75l1.183-.394a2.25 2.25 0 001.423-1.423l.394-1.183.394 1.183a2.25 2.25 0 001.423 1.423l1.183.394-1.183.394a2.25 2.25 0 00-1.423 1.423z" />
                        </svg>
                        Demo Akun Penguji
                    </p>
                    <div>
                        <button type="button"
                            onclick="document.getElementById('email').value='test@example.com';document.getElementById('password').value='password';"
                            class="w-full py-2.5 px-3 text-left rounded-xl border text-xs transition-all border-slate-200 bg-white text-slate-600 hover:bg-emerald-50 hover:border-emerald-200 flex items-center justify-between">
                            <div>
                                <span class="font-semibold block truncate text-emerald-700">Akun Penguji / Test</span>
                                <span class="text-[10px] text-slate-400">test@example.com</span>
                            </div>
                            <span class="text-[10px] px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 font-mono">password</span>
                        </button>
                    </div>
                </div>
            </div>

            {{-- Footer info --}}
            <div class="text-center md:text-left pt-6 text-[11px] text-slate-400 font-medium">
                BAZNAS Kota Kediri &copy; {{ date('Y') }}. Hak Cipta Dilindungi.
            </div>
        </div>

        {{-- ===== RIGHT COLUMN: Branding (7/12) ===== --}}
        <div x-data="{
                images: [
                    '{{ asset('img/login1.jpg') }}',
                    '{{ asset('img/login2.jpg') }}',
                    '{{ asset('img/login3.jpg') }}',
                    '{{ asset('img/login4.jpg') }}'
                ],
                currentIdx: 0,
                init() {
                    setInterval(() => {
                        this.currentIdx = (this.currentIdx + 1) % this.images.length;
                    }, 5000);
                }
            }"
            class="flex w-full md:w-7/12 min-h-[600px] md:min-h-0 bg-emerald-900 relative flex-col justify-between p-8 md:p-12 text-white overflow-hidden z-0">

            {{-- Background Image Slider --}}
            <template x-for="(image, index) in images" :key="index">
                <div x-show="currentIdx === index"
                     x-transition:enter="transition-opacity duration-1000 ease-in-out"
                     x-transition:enter-start="opacity-0"
                     x-transition:enter-end="opacity-100"
                     x-transition:leave="transition-opacity duration-1000 ease-in-out absolute inset-0"
                     x-transition:leave-start="opacity-100"
                     x-transition:leave-end="opacity-0"
                     class="absolute inset-0 bg-cover bg-center bg-no-repeat -z-20"
                     :style="`background-image: url('${image}')`">
                </div>
            </template>

            {{-- Translucent Green Overlay & Pattern --}}
            <div class="absolute inset-0 bg-emerald-900/70 mix-blend-multiply -z-10 pointer-events-none"></div>
            <div class="absolute inset-0 bg-gradient-to-tr from-emerald-900/90 via-emerald-800/70 to-emerald-600/40 -z-10 pointer-events-none"></div>
            <div class="absolute inset-0 bg-[radial-gradient(#ffffff_1px,transparent_1px)] [background-size:24px_24px] opacity-[0.06] -z-10 pointer-events-none"></div>

            {{-- Top Decorative Floating Element --}}
            <div class="flex justify-end z-10">
                <div class="px-4 py-1.5 bg-white/10 backdrop-blur-md rounded-full border border-white/20 text-xs font-semibold flex items-center gap-2">
                    <span class="w-2 h-2 bg-emerald-400 rounded-full animate-pulse"></span>
                    <span>Sistem Enkripsi Server Aktif</span>
                </div>
            </div>

            {{-- Center: Inspirational Branding Content --}}
            <div class="my-auto max-w-lg z-10">
                <div class="space-y-6">
                    <div class="inline-flex px-3 py-1 bg-gold-500/20 text-gold-500 text-xs font-bold uppercase tracking-widest rounded-lg border border-gold-500/30">
                        Gerakan Cinta Zakat
                    </div>

                    <h2 class="font-display font-extrabold text-3xl lg:text-4xl leading-tight">
                        Aman Syar'i,<br>Aman Regulasi,<br>Aman NKRI.
                    </h2>

                    <p class="text-emerald-100 text-sm leading-relaxed font-light">
                        Badan Amil Zakat Nasional (BAZNAS) Kota Kediri mengelola zakat, infaq, dan sedekah secara profesional, transparan, dan akuntabel demi mewujudkan kemaslahatan umat dan pengentasan kemiskinan di Kota Kediri.
                    </p>

                    {{-- Feature lists for BAZNAS integrity --}}
                    <div class="grid grid-cols-2 gap-4 pt-4">
                        <div class="flex items-start gap-3 bg-white/5 backdrop-blur-sm p-4 rounded-xl border border-white/10">
                            <svg class="w-5 h-5 text-gold-500 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" />
                            </svg>
                            <div>
                                <h4 class="font-semibold text-xs text-white">Transparan</h4>
                                <p class="text-[10px] text-emerald-200 mt-0.5">Pencatatan real-time dan terintegrasi secara nasional.</p>
                            </div>
                        </div>
                        <div class="flex items-start gap-3 bg-white/5 backdrop-blur-sm p-4 rounded-xl border border-white/10">
                            <svg class="w-5 h-5 text-gold-500 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12z" />
                            </svg>
                            <div>
                                <h4 class="font-semibold text-xs text-white">Tepat Sasaran</h4>
                                <p class="text-[10px] text-emerald-200 mt-0.5">Penyaluran terverifikasi bagi 8 asnaf penerima manfaat.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Dalil QS. At-Taubah: 60 --}}
            <div class="pt-6 border-t border-white/10 z-10">
                <blockquote class="bg-white/5 backdrop-blur-sm p-4 rounded-2xl border border-white/10 relative">
                    <p class="text-xs italic text-emerald-100 leading-relaxed">
                        "Sesungguhnya zakat itu hanyalah untuk orang-orang fakir, orang miskin, amil zakat, orang yang dilunakkan hatinya (mualaf), untuk memerdekakan hamba sahaya, untuk membebaskan orang yang berutang, untuk jalan Allah, dan untuk orang yang sedang dalam perjalanan — sebagai kewajiban dari Allah. Allah Maha Mengetahui, Maha Bijaksana."
                    </p>
                    <footer class="mt-2 text-[11px] font-semibold text-gold-400 flex items-center gap-1.5">
                        <span class="w-1.5 h-1.5 rounded-full bg-gold-400"></span>
                        <span>(QS. At-Taubah: 60)</span>
                    </footer>
                </blockquote>
            </div>
        </div>

    </div>

</body>

</html>