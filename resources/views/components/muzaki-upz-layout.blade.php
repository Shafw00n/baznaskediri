@props(['title' => 'Portal Muzaki UPZ'])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/webp" href="{{ asset('img/garuda.webp') }}">

    <title>{{ $title }} — BAZNAS Kota Kediri</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&family=JetBrains+Mono:wght@500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/dist/tabler-icons.min.css">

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
      x-data="{ mobileMenuOpen: false, userDropdown: false }">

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
                <button @click="show = false" class="text-white/80 hover:text-white">
                    <i class="ti ti-x text-base"></i>
                </button>
            </div>
        </div>
    @endif

    {{-- Top Header --}}
    <header class="sticky top-0 z-40 bg-white/95 dark:bg-neutral-900/95 backdrop-blur border-b border-slate-200 dark:border-neutral-800">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16 sm:h-20">

                {{-- Left: Logo & Portal Tag --}}
                <div class="flex items-center gap-3">
                    <a href="{{ route('muzaki-upz.dashboard') }}" class="flex items-center gap-3 group">
                        <img src="{{ asset('img/garuda.webp') }}" alt="BAZNAS" class="h-10 w-10 object-contain drop-shadow">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="font-display font-extrabold text-lg text-emerald-800 dark:text-emerald-400 leading-none">BAZNAS</span>
                            </div>
                            <span class="text-[11px] font-semibold text-slate-500 dark:text-neutral-400 tracking-wider">Kota Kediri</span>
                        </div>
                    </a>
                </div>

                {{-- Desktop Navigation Links --}}
                <nav class="hidden lg:flex items-center gap-1">
                    @php
                        $curRoute = request()->route()?->getName() ?? '';
                    @endphp
                    <a href="{{ route('muzaki-upz.dashboard') }}"
                       class="px-3.5 py-2 rounded-xl text-sm font-semibold whitespace-nowrap transition-all {{ $curRoute === 'muzaki-upz.dashboard' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100 dark:text-neutral-300 dark:hover:bg-neutral-800' }}">
                        <i class="ti ti-layout-dashboard text-base mr-1.5 align-middle"></i>
                        Dashboard
                    </a>
                    <a href="{{ route('muzaki-upz.riwayat') }}"
                       class="px-3.5 py-2 rounded-xl text-sm font-semibold whitespace-nowrap transition-all {{ $curRoute === 'muzaki-upz.riwayat' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100 dark:text-neutral-300 dark:hover:bg-neutral-800' }}">
                        <i class="ti ti-receipt-2 text-base mr-1.5 align-middle"></i>
                        Riwayat Kas Masuk
                    </a>
                    <a href="{{ route('muzaki-upz.massal.index') }}"
                       class="px-3.5 py-2 rounded-xl text-sm font-semibold whitespace-nowrap transition-all {{ str_starts_with($curRoute, 'muzaki-upz.massal') ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100 dark:text-neutral-300 dark:hover:bg-neutral-800' }}">
                        <i class="ti ti-file-spreadsheet text-base mr-1.5 align-middle"></i>
                        Input Massal
                    </a>
                    <a href="{{ route('muzaki-upz.profil') }}"
                       class="px-3.5 py-2 rounded-xl text-sm font-semibold whitespace-nowrap transition-all {{ $curRoute === 'muzaki-upz.profil' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100 dark:text-neutral-300 dark:hover:bg-neutral-800' }}">
                        <i class="ti ti-user text-base mr-1.5 align-middle"></i>
                        Profil
                    </a>
                </nav>

                {{-- Right Actions (User menu & quick pay) --}}
                <div class="flex items-center gap-2 sm:gap-3">
                    <a href="{{ route('muzaki-upz.bayar') }}"
                       class="hidden lg:inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold text-white whitespace-nowrap shrink-0 bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 shadow-sm transition-all">
                        <i class="ti ti-plus text-sm"></i>
                        Bayar ZIS
                    </a>

                    {{-- User Dropdown --}}
                    <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                        <button @click="open = !open"
                                type="button"
                                class="flex items-center gap-2.5 p-1.5 sm:px-3 sm:py-2 rounded-xl hover:bg-slate-100 dark:hover:bg-neutral-800 transition-colors">
                            <div class="w-8 h-8 rounded-full bg-emerald-100 dark:bg-emerald-900 text-emerald-700 dark:text-emerald-300 font-bold flex items-center justify-center text-sm">
                                {{ strtoupper(substr(Auth::user()->name ?? 'U', 0, 1)) }}
                            </div>
                            <div class="hidden xl:block text-left">
                                <span class="block text-xs font-bold text-slate-800 dark:text-neutral-200 truncate max-w-[180px]" title="{{ Auth::user()->name }}">
                                    {{ Auth::user()->name }}
                                </span>
                                <span class="block text-[10px] text-slate-500 dark:text-neutral-400 truncate max-w-[180px]">
                                    {{ Auth::user()->muzaki?->npwz ?? 'Muzaki UPZ' }}
                                </span>
                            </div>
                            <i class="ti ti-chevron-down text-slate-400 text-xs hidden sm:block"></i>
                        </button>

                        <div x-show="open" x-cloak
                             x-transition:enter="transition ease-out duration-150"
                             x-transition:enter-start="opacity-0 scale-95"
                             x-transition:enter-end="opacity-100 scale-100"
                             x-transition:leave="transition ease-in duration-100"
                             x-transition:leave-start="opacity-100 scale-100"
                             x-transition:leave-end="opacity-0 scale-95"
                             class="absolute right-0 mt-2 w-56 rounded-2xl bg-white dark:bg-neutral-800 shadow-xl border border-slate-100 dark:border-neutral-700 py-2 z-50">
                            <div class="px-4 py-2 border-b border-slate-100 dark:border-neutral-700">
                                <p class="text-xs font-bold text-slate-800 dark:text-white truncate">{{ Auth::user()->name }}</p>
                                <p class="text-[11px] text-slate-500 dark:text-neutral-400 truncate">{{ Auth::user()->email }}</p>
                                @if(Auth::user()->muzaki?->lembaga_instansi)
                                    <p class="text-[10px] text-emerald-600 dark:text-emerald-400 font-medium truncate mt-0.5">
                                        <i class="ti ti-building text-xs mr-0.5"></i>{{ Auth::user()->muzaki->lembaga_instansi }}
                                    </p>
                                @endif
                            </div>
                            <a href="{{ route('muzaki-upz.profil') }}" class="flex items-center gap-2 px-4 py-2 text-xs font-medium text-slate-700 dark:text-neutral-300 hover:bg-slate-50 dark:hover:bg-neutral-700">
                                <i class="ti ti-user-cog text-base text-slate-400"></i> Pengaturan Profil
                            </a>
                            <a href="{{ route('landing') }}" class="flex items-center gap-2 px-4 py-2 text-xs font-medium text-slate-700 dark:text-neutral-300 hover:bg-slate-50 dark:hover:bg-neutral-700">
                                <i class="ti ti-external-link text-base text-slate-400"></i> Beranda Publik BAZNAS
                            </a>
                            <div class="border-t border-slate-100 dark:border-neutral-700 my-1"></div>
                            <form method="POST" action="{{ route('muzaki-upz.logout') }}">
                                @csrf
                                <button type="submit" class="w-full flex items-center gap-2 px-4 py-2 text-xs font-medium text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-950/40 text-left">
                                    <i class="ti ti-logout text-base"></i> Keluar
                                </button>
                            </form>
                        </div>
                    </div>

                    {{-- Mobile menu button --}}
                    <button @click="mobileMenuOpen = !mobileMenuOpen"
                            type="button"
                            aria-label="Buka menu navigasi"
                            :aria-expanded="mobileMenuOpen"
                            class="lg:hidden p-2 rounded-xl text-slate-500 hover:bg-slate-100 dark:hover:bg-neutral-800">
                        <i class="ti text-xl" :class="mobileMenuOpen ? 'ti-x' : 'ti-menu-2'"></i>
                    </button>
                </div>

            </div>
        </div>

        {{-- Mobile Navigation Dropdown --}}
        <div x-show="mobileMenuOpen" x-cloak
             class="lg:hidden border-t border-slate-200 dark:border-neutral-800 bg-white dark:bg-neutral-900 px-4 pt-2 pb-4 space-y-1">
            <a href="{{ route('muzaki-upz.dashboard') }}"
               class="flex items-center gap-2 px-3 py-2.5 rounded-xl text-sm font-semibold {{ $curRoute === 'muzaki-upz.dashboard' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' : 'text-slate-700 dark:text-neutral-300' }}">
                <i class="ti ti-layout-dashboard text-lg"></i> Dashboard
            </a>
            <a href="{{ route('muzaki-upz.riwayat') }}"
               class="flex items-center gap-2 px-3 py-2.5 rounded-xl text-sm font-semibold {{ $curRoute === 'muzaki-upz.riwayat' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' : 'text-slate-700 dark:text-neutral-300' }}">
                <i class="ti ti-receipt-2 text-lg"></i> Riwayat Kas Masuk
            </a>
            <a href="{{ route('muzaki-upz.massal.index') }}"
               class="flex items-center gap-2 px-3 py-2.5 rounded-xl text-sm font-semibold {{ str_starts_with($curRoute, 'muzaki-upz.massal') ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' : 'text-slate-700 dark:text-neutral-300' }}">
                <i class="ti ti-file-spreadsheet text-lg"></i> Input Massal
            </a>
            <a href="{{ route('muzaki-upz.bayar') }}"
               class="flex items-center gap-2 px-3 py-2.5 rounded-xl text-sm font-semibold {{ $curRoute === 'muzaki-upz.bayar' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' : 'text-slate-700 dark:text-neutral-300' }}">
                <i class="ti ti-heart-handshake text-lg"></i> Bayar ZIS
            </a>
            <a href="{{ route('muzaki-upz.profil') }}"
               class="flex items-center gap-2 px-3 py-2.5 rounded-xl text-sm font-semibold {{ $curRoute === 'muzaki-upz.profil' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' : 'text-slate-700 dark:text-neutral-300' }}">
                <i class="ti ti-user text-lg"></i> Profil
            </a>
            <div class="pt-2 border-t border-slate-100 dark:border-neutral-800">
                <form method="POST" action="{{ route('muzaki-upz.logout') }}">
                    @csrf
                    <button type="submit" class="w-full flex items-center gap-2 px-3 py-2 rounded-xl text-sm font-semibold text-red-600">
                        <i class="ti ti-logout text-lg"></i> Keluar
                    </button>
                </form>
            </div>
        </div>
    </header>

    {{-- Main Content --}}
    <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8">
        {{ $slot }}
    </main>

    {{-- Footer --}}
    <footer class="border-t border-slate-200 dark:border-neutral-800 py-6 text-center text-xs text-slate-500 dark:text-neutral-400 bg-white dark:bg-neutral-900 mt-auto">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-3">
            <p>&copy; {{ date('Y') }} Badan Amil Zakat Nasional (BAZNAS) Kota Kediri. Portal Muzaki UPZ.</p>
            <div class="flex items-center gap-4">
                <a href="{{ route('landing') }}" class="hover:text-emerald-600 transition-colors">Beranda Utama</a>
                <a href="{{ route('public.bayar-zis') }}" class="hover:text-emerald-600 transition-colors">Bayar ZIS Publik</a>
            </div>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>
