<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/webp" href="{{ asset('img/garuda.webp') }}">

    <title>{{ config('app.name', 'SIMBAZNAS Kediri') }} — {{ $title ?? 'Dashboard' }}</title>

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

{{--
    PENTING: Alpine store HARUS didefinisikan lewat event 'alpine:init'
    SEBELUM Alpine.start() dipanggil. Karena app.js (vite bundle) di-load
    dengan module/defer, kita taruh store init di sini menggunakan event listener.
    Alpine sendiri sudah di-window oleh app.js, jadi ini aman.
--}}
<body class="admin-body font-sans antialiased bg-gray-50/50 dark:bg-neutral-900" x-data>

    {{-- Toast notifikasi (success/error) — auto hilang 7 detik --}}
    @if (session('success') || session('error'))
        <div x-data="{ show: true }"
            x-init="setTimeout(() => show = false, 7000)"
            x-show="show"
            x-cloak
            x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="opacity-0 translate-x-8"
            x-transition:enter-end="opacity-100 translate-x-0"
            x-transition:leave="transition ease-in duration-500"
            x-transition:leave-start="opacity-100 translate-x-0"
            x-transition:leave-end="opacity-0 translate-x-8"
            class="fixed top-4 right-4 z-[60] max-w-sm w-full px-4">
            <div class="rounded-xl shadow-lg border px-4 py-3 flex items-start gap-3 {{ session('error') ? 'bg-red-600 border-red-700' : 'bg-emerald-600 border-emerald-700' }}">
                <svg class="w-5 h-5 shrink-0 text-white mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    @if (session('error'))
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                    @else
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    @endif
                </svg>
                <p class="text-sm font-semibold text-white flex-1">{{ session('error') ?? session('success') }}</p>
                <button @click="show = false" class="text-white/70 hover:text-white shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    @endif

    <script>
        // Daftarkan store sesegera mungkin via alpine:init event
        document.addEventListener('alpine:init', () => {
            Alpine.store('app', {
                activeTab: '{{ $activeTab ?? "ringkasan" }}',
                setTab(tab) {
                    this.activeTab = tab;
                },
                sidebarOpen: window.innerWidth >= 768,
                toggleSidebar() {
                    this.sidebarOpen = !this.sidebarOpen;
                },
            });
        });
    </script>

    {{-- ===================================================================
         UNIFIED HEADER — satu header untuk mobile & desktop, tampilan selaras
         ===================================================================== --}}
    <header class="fixed top-0 left-0 right-0 z-20 h-14 flex items-center justify-between
                   bg-white dark:bg-neutral-900 border-b border-gray-200 dark:border-neutral-800 shadow-sm px-4 md:px-5
                   md:relative md:z-10 md:shadow-none">

        {{-- Kiri: Hamburger + Brand (mobile) / Toggle (desktop) --}}
        <div class="flex items-center gap-3">

            {{-- Tombol hamburger/toggle — tampil di semua ukuran --}}
            <button @click="$store.app.toggleSidebar()"
                id="sidebar-toggle-btn"
                title="Toggle Sidebar"
                aria-label="Toggle Sidebar"
                class="inline-flex items-center justify-center w-9 h-9 rounded-xl
                       text-slate-500 hover:text-emerald-700 hover:bg-emerald-50
                       active:bg-emerald-100 transition-all focus:outline-none
                       focus:ring-2 focus:ring-emerald-300">
                {{-- Hamburger icon (sidebar tertutup) --}}
                <svg x-show="!$store.app.sidebarOpen" x-cloak
                    class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                </svg>
                {{-- Icon saat sidebar terbuka: modern sidebar collapse layout icon --}}
                <svg x-show="$store.app.sidebarOpen" x-cloak
                    class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 3.75v16.5" />
                </svg>
            </button>

        </div>

        {{-- Kanan: Jam (tersembunyi di layar kecil) + Toggle Tema + User Dropdown --}}
        <div class="flex items-center gap-3">

            {{-- Toggle Dark Mode --}}
            <button x-data="{ isDark: document.documentElement.classList.contains('dark') }"
                @click="isDark = !isDark; document.documentElement.classList.toggle('dark', isDark); localStorage.setItem('theme', isDark ? 'dark' : 'light')"
                aria-label="Ganti tema" title="Ganti tema"
                class="inline-flex items-center justify-center w-9 h-9 rounded-xl
                       text-slate-500 dark:text-neutral-400 hover:text-emerald-700 dark:hover:text-emerald-400
                       hover:bg-emerald-50 dark:hover:bg-emerald-900/40 transition-all focus:outline-none
                       focus:ring-2 focus:ring-emerald-300">
                <i x-show="!isDark" class="ti ti-moon text-xl"></i>
                <i x-show="isDark" x-cloak class="ti ti-sun text-xl"></i>
            </button>

            {{-- Jam — hanya desktop / tablet --}}
            <div class="hidden sm:flex items-center gap-1.5 text-sm text-gray-500 dark:text-neutral-400 font-medium tabular-nums
                        bg-gray-50 dark:bg-neutral-800 border border-gray-200 dark:border-neutral-700 rounded-lg px-3 py-1.5"
                 x-data="clockWidget()" x-init="init()">
                <svg class="w-3.5 h-3.5 text-emerald-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span x-text="time" class="font-mono text-gray-700 dark:text-neutral-300 text-xs"></span>
                <span class="text-gray-300 dark:text-neutral-600">·</span>
                <span x-text="date" class="text-xs text-gray-500 dark:text-neutral-400"></span>
            </div>

            {{-- Separator --}}
            <div class="w-px h-5 bg-gray-200 dark:bg-neutral-700 hidden sm:block"></div>

            {{-- User dropdown --}}
            <div x-data="{ open: false }" @click.outside="open = false" class="relative">
                <button @click="open = !open"
                    class="flex items-center gap-2 py-1.5 pl-1.5 pr-2.5 rounded-xl
                           hover:bg-gray-100 dark:hover:bg-neutral-800 active:bg-gray-200 dark:active:bg-neutral-700 transition-all">
                    <div class="w-7 h-7 rounded-full bg-emerald-700 flex items-center justify-center
                                text-white text-xs font-bold ring-2 ring-emerald-100 dark:ring-emerald-800 shrink-0">
                        {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                    </div>
                    <span class="text-sm font-medium text-gray-700 dark:text-neutral-300 hidden sm:block max-w-[120px] truncate">
                        {{ Auth::user()->name }}
                    </span>
                    <svg class="w-3.5 h-3.5 text-gray-400 shrink-0 transition-transform duration-200"
                         :class="open ? 'rotate-180' : ''"
                         fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                    </svg>
                </button>

                {{-- Dropdown menu --}}
                <div x-show="open" x-cloak
                    x-transition:enter="transition ease-out duration-150"
                    x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
                    x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                    x-transition:leave="transition ease-in duration-100"
                    x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                    x-transition:leave-end="opacity-0 scale-95 -translate-y-1"
                    class="absolute right-0 mt-2 w-52 bg-white dark:bg-neutral-800 rounded-xl shadow-lg border border-gray-200 dark:border-neutral-700 py-1.5 z-50">

                    {{-- User info header dalam dropdown --}}
                    <div class="px-4 py-2.5 border-b border-gray-100 dark:border-neutral-700 mb-1">
                        <p class="text-xs font-semibold text-gray-800 dark:text-neutral-200 truncate">{{ Auth::user()->name }}</p>
                        <p class="text-[10px] text-emerald-600 font-medium flex items-center gap-1 mt-0.5">
                            <span class="inline-block w-1.5 h-1.5 bg-emerald-500 rounded-full"></span>
                            {{ Auth::user()->role->label() }} · Online
                        </p>
                    </div>

                    <a href="{{ route('profile.edit') }}"
                        class="flex items-center gap-2.5 px-4 py-2.5 text-sm text-gray-600 dark:text-neutral-300
                               hover:bg-emerald-50 dark:hover:bg-emerald-900/40 hover:text-emerald-700 transition">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                        </svg>
                        Profil Saya
                    </a>

                    <div class="border-t border-gray-100 dark:border-neutral-700 mt-1 pt-1">
                        <form method="POST" action="{{ route('logout') }}" id="header-logout-form">
                            @csrf
                            <button type="button"
                                onclick="window.confirmLogout('header-logout-form')"
                                class="flex items-center gap-2.5 w-full text-left px-4 py-2.5 text-sm
                                       text-red-500 hover:bg-red-50 hover:text-red-600 transition">
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                                </svg>
                                Keluar
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </header>

    {{-- ===== Main Layout Wrapper ===== --}}
    <div class="flex overflow-hidden" style="height: calc(100vh - 3.5rem);">

        {{-- ===== Backdrop Overlay (Mobile only) ===== --}}
        <div x-show="$store.app.sidebarOpen" x-cloak
            x-transition:enter="transition-opacity duration-200 ease-out"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition-opacity duration-200 ease-in"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            @click="$store.app.sidebarOpen = false"
            class="fixed inset-0 top-14 bg-slate-900/50 backdrop-blur-sm z-30 md:hidden">
        </div>

        {{-- ===== Sidebar Mobile (Fixed Overlay, Slide-in dari atas header) ===== --}}
        <aside x-show="$store.app.sidebarOpen" x-cloak
            x-transition:enter="transition-transform duration-300 ease-out"
            x-transition:enter-start="-translate-x-full"
            x-transition:enter-end="translate-x-0"
            x-transition:leave="transition-transform duration-250 ease-in"
            x-transition:leave-start="translate-x-0"
            x-transition:leave-end="-translate-x-full"
            class="md:hidden fixed top-14 inset-y-0 left-0 z-40 w-72 max-w-[85vw] shadow-2xl flex flex-col">
            <x-sidebar />
        </aside>

        {{-- ===== Sidebar Desktop (Collapsible dengan CSS width transition) ===== --}}
        <aside
            :class="$store.app.sidebarOpen ? 'sidebar-desktop' : 'sidebar-desktop collapsed'"
            class="sidebar-desktop hidden md:flex md:flex-col shrink-0 border-r border-slate-200/80">
            <x-sidebar />
        </aside>

        {{-- ===== Main Panel ===== --}}
        <div class="flex flex-col flex-1 min-w-0 overflow-hidden">
            <main class="flex-1 overflow-y-auto">
                {{ $slot }}
            </main>
        </div>

    </div>

    <script>
        (function () {
            var KEY = 'simbaznas_sidebar_scroll';
            var containers = document.querySelectorAll('[data-sidebar-scroll]');
            var isRestoring = false;
            var readyToSave = false;

            function isVisible(el) {
                return el.clientHeight > 0 && window.getComputedStyle(el).display !== 'none';
            }

            function restoreVisible(allowAutoCenter) {
                var savedRaw = sessionStorage.getItem(KEY);
                var saved = savedRaw !== null ? parseInt(savedRaw, 10) : NaN;

                isRestoring = true;
                containers.forEach(function (el) {
                    if (!isVisible(el)) return;
                    if (!Number.isNaN(saved) && saved >= 0) {
                        var maxScroll = Math.max(0, el.scrollHeight - el.clientHeight);
                        el.scrollTop = Math.min(saved, maxScroll);
                    } else if (allowAutoCenter) {
                        var active = el.querySelector('[data-sidebar-active="1"]');
                        if (active) active.scrollIntoView({ block: 'nearest' });
                    }
                });
                requestAnimationFrame(function () {
                    isRestoring = false;
                });
            }

            // Pulihkan seketika sebelum first paint tanpa memicu overwrite ke sessionStorage
            restoreVisible(true);
            requestAnimationFrame(function () {
                restoreVisible(false);
            });

            document.addEventListener('alpine:initialized', function () {
                restoreVisible(false);
                requestAnimationFrame(function () {
                    restoreVisible(false);
                    readyToSave = true;
                });

                if (window.Alpine && Alpine.store('app')) {
                    Alpine.effect(function () {
                        if (Alpine.store('app').sidebarOpen) {
                            requestAnimationFrame(function () { restoreVisible(true); });
                        }
                    });
                }
            });

            // Fallback jika DOM siap tanpa Alpine atau modul tertunda
            window.addEventListener('load', function () {
                restoreVisible(false);
                readyToSave = true;
            });

            function saveScroll(el) {
                if (isVisible(el)) {
                    sessionStorage.setItem(KEY, String(Math.round(el.scrollTop)));
                }
            }

            containers.forEach(function (el) {
                el.addEventListener('wheel', function () { readyToSave = true; }, { passive: true });
                el.addEventListener('touchmove', function () { readyToSave = true; }, { passive: true });
                el.addEventListener('pointerdown', function () { readyToSave = true; }, { passive: true });

                el.addEventListener('scroll', function () {
                    if (!readyToSave || isRestoring) return;
                    saveScroll(el);
                }, { passive: true });

                el.addEventListener('click', function (e) {
                    if (e.target && e.target.closest('a, button')) {
                        saveScroll(el);
                    }
                });
            });
        })();
    </script>

    <script>
        function clockWidget() {
            return {
                date: '',
                time: '',
                init() {
                    this.update();
                    setInterval(() => this.update(), 1000);
                },
                update() {
                    const now = new Date();
                    const days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
                    const months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
                    this.date = `${days[now.getDay()]}, ${now.getDate()} ${months[now.getMonth()]} ${now.getFullYear()}`;
                    this.time = now.toLocaleTimeString('id-ID', {
                        hour: '2-digit',
                        minute: '2-digit',
                        second: '2-digit'
                    });
                }
            };
        }
    </script>

    @stack('scripts')
</body>

</html>
