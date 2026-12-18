@props(['title' => 'Portal Mustahik'])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/webp" href="{{ asset('img/garuda.webp') }}">

    <title>{{ $title }} — BAZNAS Kota Kediri</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>[x-cloak]{display:none!important}</style>
    @stack('styles')
    <script>
        (function () {
            var t = localStorage.getItem('theme');
            if (t === 'dark') {
                document.documentElement.classList.add('dark');
            }
        })();
    </script>
</head>

<body class="font-sans antialiased bg-slate-50 text-slate-800 dark:bg-neutral-900 dark:text-neutral-100 min-h-screen flex flex-col"
      x-data="{ mobileMenuOpen: false, isDark: document.documentElement.classList.contains('dark'), toggleTheme() { this.isDark = !this.isDark; document.documentElement.classList.toggle('dark', this.isDark); localStorage.setItem('theme', this.isDark ? 'dark' : 'light'); } }">

    {{-- Toast Alert --}}
    @if (session('success') || session('error'))
        <div x-data="{ show: true }"
            x-init="setTimeout(() => show = false, 7000)"
            x-show="show"
            x-cloak
            x-transition
            class="fixed top-4 right-4 z-50 max-w-md w-full px-4">
            <div class="rounded-2xl shadow-xl border px-4 py-3.5 flex items-start gap-3 {{ session('error') ? 'bg-red-600 border-red-700 text-white' : 'bg-emerald-600 border-emerald-700 text-white' }}">
                <i class="ti {{ session('error') ? 'ti-alert-circle' : 'ti-circle-check' }} text-xl shrink-0 mt-0.5"></i>
                <div class="flex-1">
                    <p class="text-sm font-semibold">{{ session('error') ?? session('success') }}</p>
                </div>
                <button @click="show = false" class="text-white/80 hover:text-white" aria-label="Tutup">
                    <i class="ti ti-x text-base"></i>
                </button>
            </div>
        </div>
    @endif

    {{-- Top Header --}}
    <header class="sticky top-0 z-40 bg-white/95 dark:bg-neutral-900/95 backdrop-blur border-b border-slate-200 dark:border-neutral-800">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16 sm:h-20">

                {{-- Brand --}}
                <div class="flex items-center gap-3">
                    <a href="{{ route('portal-mustahik.dashboard') }}" class="flex items-center gap-3 group">
                        <img src="{{ asset('img/garuda.webp') }}" alt="BAZNAS" class="h-10 w-10 object-contain drop-shadow">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="font-display font-extrabold text-lg text-emerald-800 dark:text-emerald-400 leading-none">BAZNAS</span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 dark:bg-amber-950/60 text-amber-800 dark:text-amber-300 uppercase tracking-wider">
                                    Mustahik
                                </span>
                            </div>
                            <span class="text-[11px] font-semibold text-slate-500 dark:text-neutral-400 tracking-wider">Kota Kediri</span>
                        </div>
                    </a>
                </div>

                {{-- Desktop Navigation --}}
                <nav class="hidden lg:flex items-center gap-1">
                    @php
                        $curRoute = request()->route()?->getName() ?? '';
                    @endphp
                    <a href="{{ route('portal-mustahik.dashboard') }}"
                       class="px-3.5 py-2 rounded-xl text-sm font-semibold whitespace-nowrap transition-all {{ $curRoute === 'portal-mustahik.dashboard' || $curRoute === 'portal-mustahik.permohonan.show' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100 dark:text-neutral-300 dark:hover:bg-neutral-800' }}">
                        <i class="ti ti-layout-dashboard text-base mr-1.5 align-middle"></i>
                        Dashboard &amp; Bantuan
                    </a>
                    <a href="{{ route('portal-mustahik.ajukan') }}"
                       class="px-3.5 py-2 rounded-xl text-sm font-semibold whitespace-nowrap transition-all {{ $curRoute === 'portal-mustahik.ajukan' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100 dark:text-neutral-300 dark:hover:bg-neutral-800' }}">
                        <i class="ti ti-file-plus text-base mr-1.5 align-middle"></i>
                        Ajukan Bantuan
                    </a>
                    <a href="{{ route('portal-mustahik.profil') }}"
                       class="px-3.5 py-2 rounded-xl text-sm font-semibold whitespace-nowrap transition-all {{ $curRoute === 'portal-mustahik.profil' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100 dark:text-neutral-300 dark:hover:bg-neutral-800' }}">
                        <i class="ti ti-user text-base mr-1.5 align-middle"></i>
                        Profil Saya
                    </a>
                </nav>

                {{-- Right Actions --}}
                <div class="flex items-center gap-2 sm:gap-3">
                    <button @click="toggleTheme()" aria-label="Ganti tema"
                            class="p-2 rounded-xl text-slate-500 dark:text-neutral-400 hover:bg-slate-100 dark:hover:bg-neutral-800 transition-colors">
                        <i x-show="!isDark" class="ti ti-moon text-lg"></i>
                        <i x-show="isDark" x-cloak class="ti ti-sun text-lg"></i>
                    </button>

                    <a href="{{ route('portal-mustahik.ajukan') }}"
                       class="hidden lg:inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold text-white whitespace-nowrap shrink-0 bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 shadow-sm transition-all">
                        <i class="ti ti-plus text-sm"></i>
                        Ajukan Bantuan
                    </a>

                    {{-- User Dropdown --}}
                    <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                        <button @click="open = !open" type="button"
                                class="flex items-center gap-2.5 p-1.5 sm:px-3 sm:py-2 rounded-xl hover:bg-slate-100 dark:hover:bg-neutral-800 transition-colors">
                            <div class="w-8 h-8 rounded-full bg-amber-100 dark:bg-amber-900/60 text-amber-800 dark:text-amber-300 font-bold flex items-center justify-center text-sm">
                                {{ strtoupper(substr(Auth::user()->name ?? 'M', 0, 1)) }}
                            </div>
                            <div class="hidden xl:block text-left">
                                <span class="block text-xs font-bold text-slate-800 dark:text-neutral-200 truncate max-w-[160px]">
                                    {{ Auth::user()->name }}
                                </span>
                                <span class="block text-[10px] text-slate-500 dark:text-neutral-400 font-mono truncate max-w-[160px]">
                                    {{ Auth::user()->mustahik?->nrm ?? 'Menunggu NRM' }}
                                </span>
                            </div>
                            <i class="ti ti-chevron-down text-slate-400 text-xs hidden sm:block"></i>
                        </button>

                        <div x-show="open" x-cloak x-transition
                             class="absolute right-0 mt-2 w-56 rounded-2xl bg-white dark:bg-neutral-800 shadow-xl border border-slate-100 dark:border-neutral-700 py-2 z-50">
                            <div class="px-4 py-2 border-b border-slate-100 dark:border-neutral-700">
                                <p class="text-xs font-bold text-slate-800 dark:text-white truncate">{{ Auth::user()->name }}</p>
                                <p class="text-[11px] text-slate-500 dark:text-neutral-400 truncate">{{ Auth::user()->email }}</p>
                            </div>
                            <a href="{{ route('portal-mustahik.profil') }}"
                               class="flex items-center gap-2 px-4 py-2 text-xs font-semibold text-slate-700 dark:text-neutral-200 hover:bg-slate-50 dark:hover:bg-neutral-700/60">
                                <i class="ti ti-user text-sm"></i> Profil &amp; Kata Sandi
                            </a>
                            <a href="{{ route('landing') }}"
                               class="flex items-center gap-2 px-4 py-2 text-xs font-semibold text-slate-700 dark:text-neutral-200 hover:bg-slate-50 dark:hover:bg-neutral-700/60">
                                <i class="ti ti-home text-sm"></i> Halaman Beranda
                            </a>
                            <form method="POST" action="{{ route('portal-mustahik.logout') }}" class="mt-1 pt-1 border-t border-slate-100 dark:border-neutral-700">
                                @csrf
                                <button type="submit"
                                        class="w-full text-left flex items-center gap-2 px-4 py-2 text-xs font-semibold text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-950/30">
                                    <i class="ti ti-logout text-sm"></i> Keluar
                                </button>
                            </form>
                        </div>
                    </div>

                    {{-- Mobile Menu Toggle --}}
                    <button @click="mobileMenuOpen = !mobileMenuOpen" type="button"
                            class="lg:hidden p-2 rounded-xl text-slate-600 dark:text-neutral-300 hover:bg-slate-100 dark:hover:bg-neutral-800">
                        <i x-show="!mobileMenuOpen" class="ti ti-menu-2 text-xl"></i>
                        <i x-show="mobileMenuOpen" x-cloak class="ti ti-x text-xl"></i>
                    </button>
                </div>
            </div>
        </div>

        {{-- Mobile Nav --}}
        <div x-show="mobileMenuOpen" x-cloak x-transition
             class="lg:hidden border-t border-slate-200 dark:border-neutral-800 bg-white dark:bg-neutral-900 px-4 py-3 space-y-1">
            <a href="{{ route('portal-mustahik.dashboard') }}" class="block px-3.5 py-2.5 rounded-xl text-sm font-semibold text-slate-700 dark:text-neutral-200 hover:bg-emerald-50 dark:hover:bg-neutral-800">
                <i class="ti ti-layout-dashboard mr-2"></i> Dashboard &amp; Bantuan
            </a>
            <a href="{{ route('portal-mustahik.ajukan') }}" class="block px-3.5 py-2.5 rounded-xl text-sm font-semibold text-emerald-700 dark:text-emerald-400 hover:bg-emerald-50 dark:hover:bg-neutral-800">
                <i class="ti ti-file-plus mr-2"></i> Ajukan Bantuan Baru
            </a>
            <a href="{{ route('portal-mustahik.profil') }}" class="block px-3.5 py-2.5 rounded-xl text-sm font-semibold text-slate-700 dark:text-neutral-200 hover:bg-emerald-50 dark:hover:bg-neutral-800">
                <i class="ti ti-user mr-2"></i> Profil Saya
            </a>
        </div>
    </header>

    {{-- Main Content --}}
    <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8">
        {{ $slot }}
    </main>

    {{-- Footer --}}
    <footer class="border-t border-slate-200 dark:border-neutral-800 bg-white dark:bg-neutral-900 py-5 mt-10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-slate-500 dark:text-neutral-400">
            <span>&copy; {{ date('Y') }} BAZNAS Kota Kediri &middot; Portal Mustahik</span>
            <span class="inline-flex items-center gap-1.5 text-emerald-700 dark:text-emerald-400 font-medium">
                <i class="ti ti-shield-lock text-sm"></i> Data pribadi dilindungi dengan enkripsi AES-256
            </span>
        </div>
    </footer>

</body>

</html>
