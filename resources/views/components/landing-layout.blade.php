@props([
    'title' => 'BAZNAS Kota Kediri',
    'metaDescription' => 'BAZNAS Kota Kediri - Mengelola zakat, infaq, dan sedekah secara profesional, transparan, dan akuntabel.',
    'settings' => [],
])

@php
    $layoutSettings = $settings;
    $schema = [
        '@context' => 'https://schema.org',
        '@type' => 'Organization',
        'name' => 'BAZNAS Kota Kediri',
        'url' => url('/'),
        'logo' => asset('img/garuda.webp'),
        'description' => 'Badan Amil Zakat Nasional Kota Kediri - lembaga resmi pengelola zakat, infaq, dan sedekah.',
        'address' => ['@type' => 'PostalAddress', 'addressLocality' => 'Kota Kediri', 'addressRegion' => 'Jawa Timur', 'addressCountry' => 'ID'],
    ];
    if (!empty($layoutSettings['contact_address'])) {
        $schema['address']['streetAddress'] = $layoutSettings['contact_address'];
    }
    if (!empty($layoutSettings['contact_phone'])) {
        $schema['contactPoint'] = ['@type' => 'ContactPoint', 'telephone' => $layoutSettings['contact_phone'], 'contactType' => 'customer service'];
    }
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="{{ $metaDescription }}">
    <link rel="canonical" href="{{ url()->current() }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="BAZNAS Kota Kediri">
    <meta property="og:title" content="{{ $title }}">
    <meta property="og:description" content="{{ $metaDescription }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="{{ asset('img/garuda.webp') }}">
    <meta name="twitter:card" content="summary">
    <link rel="icon" type="image/webp" href="{{ asset('img/garuda.webp') }}">
    <title>{{ $title }}</title>
    <script>
        (function () {
            var t = localStorage.getItem('theme');
            if (t === 'dark') {
                document.documentElement.classList.add('dark');
            }
        })();
    </script>
    <script type="application/ld+json">@json($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        [x-cloak] { display: none !important; }
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: #f1f5f9; }
        ::-webkit-scrollbar-thumb { background: #047857; border-radius: 3px; }
        .reveal { opacity: 0; transform: translateY(16px); transition: opacity 0.6s ease, transform 0.6s ease; }
        .reveal.visible { opacity: 1; transform: translateY(0); }
        @media (prefers-reduced-motion: reduce) {
            .reveal { opacity: 1; transform: none; transition: none; }
        }
        .stat-number { font-variant-numeric: tabular-nums; }
        .dot-pattern { background-image: radial-gradient(circle, #d1fae5 1px, transparent 1px); background-size: 28px 28px; }
        .dot-pattern-dark { background-image: radial-gradient(circle, rgba(255,255,255,0.07) 1px, transparent 1px); background-size: 28px 28px; }
        .navbar-scrolled { box-shadow: 0 1px 20px rgba(0,0,0,0.08); backdrop-filter: blur(12px); background-color: rgba(255,255,255,0.95) !important; }
        @keyframes marquee { 0% { transform: translate3d(0, 0, 0); } 100% { transform: translate3d(-50%, 0, 0); } }
        .marquee-track { width: max-content; animation: marquee 60s linear infinite; will-change: transform; backface-visibility: hidden; }
        .marquee-track:hover { animation-play-state: running; }
        @media (prefers-reduced-motion: reduce) { .marquee-track { animation: none; } }
        .hero-slide { position: absolute; inset: 0; background-size: cover; background-position: center; opacity: 0; animation: heroFade 20s infinite; }
        .hero-slide:nth-child(1) { animation-delay: 0s; }
        .hero-slide:nth-child(2) { animation-delay: 5s; }
        .hero-slide:nth-child(3) { animation-delay: 10s; }
        .hero-slide:nth-child(4) { animation-delay: 15s; }
        @keyframes heroFade { 0%, 100% { opacity: 0; } 8%, 22% { opacity: 1; } 30% { opacity: 0; } }
        @media (prefers-reduced-motion: reduce) { .hero-slide { animation: none; opacity: 0; } .hero-slide:first-child { opacity: 1; } }
        .dark ::-webkit-scrollbar-track { background: #171717; }
    </style>
    @stack('styles')
</head>
<body class="font-sans antialiased bg-white dark:bg-neutral-950 text-slate-800 dark:text-neutral-200" x-data>

    {{-- NAVBAR --}}
    <nav id="main-navbar"
         x-data="{ open: false, scrolled: false, isDark: document.documentElement.classList.contains('dark'), toggleTheme() { this.isDark = !this.isDark; document.documentElement.classList.toggle('dark', this.isDark); localStorage.setItem('theme', this.isDark ? 'dark' : 'light'); } }"
         x-init="window.addEventListener('scroll', () => { scrolled = window.scrollY > 20 })"
         :class="scrolled ? 'navbar-scrolled' : 'bg-white/90 dark:bg-neutral-950/90 backdrop-blur-sm'"
         class="fixed top-0 left-0 right-0 z-50 border-b border-slate-100 dark:border-neutral-800 transition-all duration-300">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16">
                <a href="{{ route('landing') }}" class="flex items-center gap-3 group">
                    <span class="w-11 h-11 flex items-center justify-center rounded-2xl bg-emerald-50 dark:bg-emerald-900/40 ring-1 ring-emerald-100 dark:ring-emerald-800 group-hover:ring-emerald-300 dark:group-hover:ring-emerald-700 transition-all">
                        <img src="{{ asset('img/garuda.webp') }}" alt="Garuda BAZNAS" class="h-7 w-7 object-contain">
                    </span>
                    <span class="leading-none">
                        <span class="font-display font-extrabold text-lg text-emerald-800 dark:text-emerald-400 tracking-tight block leading-none">BAZNAS</span>
                        <span class="text-[10px] font-bold tracking-widest text-amber-600 dark:text-amber-400 uppercase block mt-1">Kota Kediri</span>
                    </span>
                </a>

                <div class="hidden lg:flex items-center gap-2.5">
                    <a href="{{ route('landing') }}" class="px-4 py-2 rounded-full text-sm font-semibold transition-all {{ request()->routeIs('landing') ? 'bg-emerald-600 text-white shadow-md shadow-emerald-600/25' : 'text-slate-600 dark:text-neutral-300 hover:text-emerald-700 dark:hover:text-emerald-400 hover:bg-emerald-50 dark:hover:bg-emerald-900/30' }}">Beranda</a>
                    <a href="{{ route('landing.muzaki') }}" class="px-4 py-2 rounded-full text-sm font-semibold transition-all {{ request()->routeIs('landing.muzaki') ? 'bg-emerald-600 text-white shadow-md shadow-emerald-600/25' : 'text-slate-600 dark:text-neutral-300 hover:text-emerald-700 dark:hover:text-emerald-400 hover:bg-emerald-50 dark:hover:bg-emerald-900/30' }}">Muzaki</a>
                    <a href="{{ route('landing.mustahik') }}" class="px-4 py-2 rounded-full text-sm font-semibold transition-all {{ request()->routeIs('landing.mustahik') ? 'bg-emerald-600 text-white shadow-md shadow-emerald-600/25' : 'text-slate-600 dark:text-neutral-300 hover:text-emerald-700 dark:hover:text-emerald-400 hover:bg-emerald-50 dark:hover:bg-emerald-900/30' }}">Mustahik</a>
                    <a href="{{ route('public.registrasi.pilih') }}" class="px-4 py-2 rounded-full text-sm font-semibold transition-all {{ request()->routeIs('public.registrasi.*') ? 'bg-emerald-600 text-white shadow-md shadow-emerald-600/25' : 'text-slate-600 dark:text-neutral-300 hover:text-emerald-700 dark:hover:text-emerald-400 hover:bg-emerald-50 dark:hover:bg-emerald-900/30' }}">Daftar</a>
                    <a href="{{ route('public.bayar-zis') }}" class="px-4 py-2 rounded-full text-sm font-bold transition-all {{ request()->routeIs('public.bayar-zis*') ? 'bg-amber-500 text-slate-900 shadow-md' : 'bg-emerald-600 hover:bg-emerald-500 text-white shadow-md shadow-emerald-900/20' }} flex items-center gap-1.5">
                        <i class="ti ti-heart-handshake text-base"></i> Bayar ZIS
                    </a>
                </div>

                <div class="hidden lg:flex items-center gap-3">
                    <button @click="toggleTheme()" aria-label="Ganti tema" class="p-2 rounded-full text-slate-500 dark:text-neutral-400 hover:text-emerald-700 dark:hover:text-emerald-400 hover:bg-emerald-50 dark:hover:bg-emerald-900/30 transition-all">
                        <i x-show="!isDark" class="ti ti-moon text-xl"></i>
                        <i x-show="isDark" x-cloak class="ti ti-sun text-xl"></i>
                    </button>
                    @auth
                        @if (Auth::user()->isMuzakiUpz())
                            <a href="{{ route('muzaki-upz.dashboard') }}" class="px-4 py-2.5 rounded-full bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-300 dark:border-emerald-700 text-emerald-800 dark:text-emerald-300 text-sm font-bold transition-all flex items-center gap-1.5">
                                <i class="ti ti-layout-dashboard text-base"></i> Portal Muzaki
                            </a>
                        @elseif (Auth::user()->isMustahik())
                            <a href="{{ route('portal-mustahik.dashboard') }}" class="px-4 py-2.5 rounded-full bg-amber-50 dark:bg-amber-950/40 border border-amber-300 dark:border-amber-700 text-amber-800 dark:text-amber-300 text-sm font-bold transition-all flex items-center gap-1.5">
                                <i class="ti ti-heart-handshake text-base"></i> Portal Mustahik
                            </a>
                        @else
                            <a href="{{ route('dashboard') }}" class="px-4 py-2.5 rounded-full border border-slate-200 dark:border-neutral-700 hover:border-emerald-300 text-slate-600 dark:text-neutral-300 hover:text-emerald-700 text-sm font-medium transition-all">Dashboard</a>
                        @endif
                    @else
                        <a href="{{ route('muzaki-upz.login') }}" class="px-3.5 py-2 rounded-full border border-emerald-200 dark:border-emerald-800 bg-emerald-50/60 dark:bg-emerald-950/40 hover:bg-emerald-100 text-emerald-800 dark:text-emerald-300 text-xs font-bold transition-all flex items-center gap-1.5 shadow-sm">
                            <i class="ti ti-user-check text-sm"></i>
                            Portal Muzaki
                        </a>
                        <a href="{{ route('portal-mustahik.login') }}" class="px-3.5 py-2 rounded-full border border-amber-200 dark:border-amber-800 bg-amber-50/70 dark:bg-amber-950/40 hover:bg-amber-100 text-amber-800 dark:text-amber-300 text-xs font-bold transition-all flex items-center gap-1.5 shadow-sm">
                            <i class="ti ti-heart-handshake text-sm"></i>
                            Portal Mustahik
                        </a>
                        <a href="{{ route('login') }}" class="px-3.5 py-2 rounded-full border border-slate-200 dark:border-neutral-700 hover:border-emerald-300 text-slate-600 dark:text-neutral-300 hover:text-emerald-700 text-xs font-medium transition-all flex items-center gap-1">
                            <i class="ti ti-lock text-sm"></i>
                            Amil
                        </a>
                    @endauth
                </div>

                <div class="flex items-center gap-1 lg:hidden">
                    <button @click="toggleTheme()" aria-label="Ganti tema" class="p-2 rounded-full text-slate-500 dark:text-neutral-400 hover:text-emerald-700 dark:hover:text-emerald-400 hover:bg-emerald-50 dark:hover:bg-emerald-900/30 transition-all">
                        <i x-show="!isDark" class="ti ti-moon text-xl"></i>
                        <i x-show="isDark" x-cloak class="ti ti-sun text-xl"></i>
                    </button>
                    <button @click="open = !open" class="p-2 rounded-full text-slate-500 dark:text-neutral-400 hover:text-emerald-700 hover:bg-emerald-50 transition-all">
                        <i x-show="!open" class="ti ti-menu-2 text-xl"></i>
                        <i x-show="open" x-cloak class="ti ti-x text-xl"></i>
                    </button>
                </div>
            </div>
        </div>

        {{-- Marquee strip --}}
        @php
            $marqueeItems = array_filter([
                'Zakat, Infaq, Sedekah untuk Kediri yang Sejahtera',
                $layoutSettings['contact_address'] ?? null,
                $layoutSettings['contact_jam_buka'] ?? null,
                $layoutSettings['contact_phone'] ? ('Telepon: ' . $layoutSettings['contact_phone']) : null,
                '"Ambillah zakat dari sebagian harta mereka, dengan zakat itu kamu membersihkan dan mensucikan mereka" — QS. At-Taubah: 103',
            ]);
            $marqueeBlock = array_merge($marqueeItems, $marqueeItems);
        @endphp
        <div class="bg-emerald-950 text-emerald-100 overflow-hidden select-none" aria-hidden="true">
            <div class="marquee-track flex items-center whitespace-nowrap h-8 sm:h-9 lg:h-10 text-[11px] sm:text-xs lg:text-sm">
                @for($r = 0; $r < 2; $r++)
                <div class="flex items-center shrink-0">
                    @foreach($marqueeBlock as $item)
                    <span class="flex items-center gap-2 px-5"><i class="ti ti-point-filled text-[8px] text-amber-400"></i>{{ $item }}</span>
                    @endforeach
                </div>
                @endfor
            </div>
        </div>

        <div x-show="open" x-cloak
             x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 -translate-y-2" x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 translate-y-0" x-transition:leave-end="opacity-0 -translate-y-2"
             class="lg:hidden border-t border-slate-100 dark:border-neutral-800 bg-white dark:bg-neutral-900 px-4 pb-4 pt-2 space-y-1">
            <a href="{{ route('landing') }}" class="flex px-4 py-2.5 rounded-2xl text-sm font-medium {{ request()->routeIs('landing') ? 'text-emerald-700 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-900/40' : 'text-slate-700 dark:text-neutral-300 hover:bg-slate-50 dark:hover:bg-neutral-800' }}">Beranda</a>
            <a href="{{ route('landing.muzaki') }}" class="flex px-4 py-2.5 rounded-2xl text-sm font-medium {{ request()->routeIs('landing.muzaki') ? 'text-emerald-700 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-900/40' : 'text-slate-700 dark:text-neutral-300 hover:bg-slate-50 dark:hover:bg-neutral-800' }}">Muzaki - Bayar Zakat</a>
            <a href="{{ route('landing.mustahik') }}" class="flex px-4 py-2.5 rounded-2xl text-sm font-medium {{ request()->routeIs('landing.mustahik') ? 'text-emerald-700 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-900/40' : 'text-slate-700 dark:text-neutral-300 hover:bg-slate-50 dark:hover:bg-neutral-800' }}">Mustahik - Ajukan Bantuan</a>
            <a href="{{ route('public.registrasi.pilih') }}" class="flex px-4 py-2.5 rounded-2xl text-sm font-medium {{ request()->routeIs('public.registrasi.*') ? 'text-emerald-700 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-900/40' : 'text-slate-700 dark:text-neutral-300 hover:bg-slate-50 dark:hover:bg-neutral-800' }}">Daftar Muzaki / Mustahik</a>
            <a href="{{ route('public.bayar-zis') }}" class="flex items-center gap-2 px-4 py-2.5 rounded-2xl text-sm font-bold text-amber-800 bg-amber-100 dark:bg-amber-950/40 dark:text-amber-300">
                <i class="ti ti-heart-handshake text-base"></i> Bayar ZIS Online
            </a>
            <div class="pt-2 border-t border-slate-100 dark:border-neutral-800 flex flex-col gap-2">
                @auth
                    @if (Auth::user()->isMuzakiUpz())
                        <a href="{{ route('muzaki-upz.dashboard') }}" class="w-full text-center py-2.5 bg-emerald-600 text-white text-sm font-bold rounded-2xl flex items-center justify-center gap-1.5">
                            <i class="ti ti-layout-dashboard text-base"></i> Portal Muzaki UPZ
                        </a>
                    @elseif (Auth::user()->isMustahik())
                        <a href="{{ route('portal-mustahik.dashboard') }}" class="w-full text-center py-2.5 bg-amber-500 text-slate-900 text-sm font-bold rounded-2xl flex items-center justify-center gap-1.5">
                            <i class="ti ti-heart-handshake text-base"></i> Portal Mustahik
                        </a>
                    @else
                        <a href="{{ route('dashboard') }}" class="w-full text-center py-2.5 border border-slate-200 dark:border-neutral-700 text-slate-700 dark:text-neutral-300 text-sm font-medium rounded-2xl">Dashboard Admin</a>
                    @endif
                @else
                    <a href="{{ route('muzaki-upz.login') }}" class="w-full text-center py-2.5 bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-300 text-sm font-bold rounded-2xl flex items-center justify-center gap-1.5">
                        <i class="ti ti-user-check text-base"></i> Portal Muzaki UPZ
                    </a>
                    <a href="{{ route('portal-mustahik.login') }}" class="w-full text-center py-2.5 bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 text-amber-800 dark:text-amber-300 text-sm font-bold rounded-2xl flex items-center justify-center gap-1.5">
                        <i class="ti ti-heart-handshake text-base"></i> Portal Mustahik
                    </a>
                    <a href="{{ route('login') }}" class="w-full text-center py-2.5 border border-slate-200 dark:border-neutral-700 text-slate-700 dark:text-neutral-300 text-sm font-medium rounded-2xl">Login Amil</a>
                @endauth
            </div>
        </div>
    </nav>

    <div class="h-24 sm:h-[6.25rem] lg:h-[6.5rem]"></div>

    {{ $slot }}

    {{-- FOOTER --}}
    <footer class="bg-emerald-950 text-slate-300">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-10">
                <div class="md:col-span-2 space-y-4">
                    <div class="flex items-center gap-3">
                        <img src="{{ asset('img/garuda.webp') }}" alt="Garuda" class="h-9 w-9 object-contain">
                        <div>
                            <h3 class="font-display font-extrabold text-xl text-white tracking-tight leading-none">BAZNAS</h3>
                            <p class="text-xs font-bold tracking-widest text-amber-400 mt-0.5">KOTA KEDIRI</p>
                        </div>
                    </div>
                    <p class="text-sm text-slate-400 leading-relaxed max-w-sm">{{ $layoutSettings['footer_tagline'] ?? "Aman Syar'i, Aman Regulasi, Aman NKRI." }}</p>
                    @if(!empty($layoutSettings['contact_instagram']))
                    <div class="flex items-center gap-3 pt-2">
                        <a href="https://instagram.com/{{ $layoutSettings['contact_instagram'] }}" target="_blank" class="w-9 h-9 flex items-center justify-center rounded-xl bg-white/10 hover:bg-emerald-600 text-slate-300 hover:text-white transition-all">
                            <i class="ti ti-brand-instagram text-base"></i>
                        </a>
                        @if(!empty($layoutSettings['contact_whatsapp']))
                        <a href="https://wa.me/{{ $layoutSettings['contact_whatsapp'] }}" target="_blank" class="w-9 h-9 flex items-center justify-center rounded-xl bg-white/10 hover:bg-emerald-600 text-slate-300 hover:text-white transition-all">
                            <i class="ti ti-brand-whatsapp text-base"></i>
                        </a>
                        @endif
                    </div>
                    @endif
                </div>
                <div>
                    <h4 class="text-white font-semibold text-sm mb-4 uppercase tracking-wider">Navigasi</h4>
                    <ul class="space-y-2.5">
                        <li><a href="{{ route('landing') }}" class="text-sm text-slate-400 hover:text-emerald-400 transition-colors">Beranda</a></li>
                        <li><a href="{{ route('landing.muzaki') }}" class="text-sm text-slate-400 hover:text-emerald-400 transition-colors">Halaman Muzaki</a></li>
                        <li><a href="{{ route('landing.mustahik') }}" class="text-sm text-slate-400 hover:text-emerald-400 transition-colors">Halaman Mustahik</a></li>
                        <li><a href="{{ route('login') }}" class="text-sm text-slate-400 hover:text-emerald-400 transition-colors">Login Admin</a></li>
                    </ul>
                </div>
                <div>
                    <h4 class="text-white font-semibold text-sm mb-4 uppercase tracking-wider">Kontak</h4>
                    <ul class="space-y-3">
                        @if(!empty($layoutSettings['contact_address']))
                        <li class="flex items-start gap-2.5">
                            <i class="ti ti-map-pin text-base text-emerald-500 shrink-0 mt-0.5"></i>
                            <span class="text-sm text-slate-400 leading-relaxed">{{ $layoutSettings['contact_address'] }}</span>
                        </li>
                        @endif
                        @if(!empty($layoutSettings['contact_phone']))
                        <li class="flex items-center gap-2.5">
                            <i class="ti ti-phone text-base text-emerald-500 shrink-0"></i>
                            <a href="tel:{{ $layoutSettings['contact_phone'] }}" class="text-sm text-slate-400 hover:text-emerald-400 transition-colors">{{ $layoutSettings['contact_phone'] }}</a>
                        </li>
                        @endif
                        @if(!empty($layoutSettings['contact_email']))
                        <li class="flex items-center gap-2.5">
                            <i class="ti ti-mail text-base text-emerald-500 shrink-0"></i>
                            <a href="mailto:{{ $layoutSettings['contact_email'] }}" class="text-sm text-slate-400 hover:text-emerald-400 transition-colors">{{ $layoutSettings['contact_email'] }}</a>
                        </li>
                        @endif
                        @if(!empty($layoutSettings['contact_jam_buka']))
                        <li class="flex items-center gap-2.5">
                            <i class="ti ti-clock text-base text-emerald-500 shrink-0"></i>
                            <span class="text-sm text-slate-400">{{ $layoutSettings['contact_jam_buka'] }}</span>
                        </li>
                        @endif
                    </ul>
                </div>
            </div>
            <div class="mt-10 pt-8 border-t border-emerald-900/60 text-center">
                <p class="text-xs italic text-slate-500 leading-relaxed max-w-2xl mx-auto">"Sesungguhnya zakat itu hanyalah untuk orang-orang fakir, orang miskin, amil zakat, orang yang dilunakkan hatinya..."</p>
                <p class="mt-1.5 text-[11px] font-semibold text-amber-500">(QS. At-Taubah: 60)</p>
            </div>
            <div class="mt-8 pt-6 border-t border-emerald-900/60 flex flex-col sm:flex-row items-center justify-between gap-3">
                <p class="text-xs text-slate-500">© {{ date('Y') }} BAZNAS Kota Kediri. Hak Cipta Dilindungi.</p>
                <p class="text-xs text-slate-600">Zakat, Infaq, Sedekah untuk Kediri yang Sejahtera</p>
            </div>
        </div>
    </footer>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(e => { if (e.isIntersecting) { e.target.classList.add('visible'); observer.unobserve(e.target); } });
            }, { threshold: 0.12 });
            document.querySelectorAll('.reveal').forEach(el => observer.observe(el));
        });
        function animateCounter(el, target, duration = 1800) {
            const start = performance.now();
            const step = (now) => {
                const p = Math.min((now - start) / duration, 1);
                const eased = 1 - Math.pow(1 - p, 3);
                el.textContent = Math.floor(eased * target).toLocaleString('id-ID');
                if (p < 1) requestAnimationFrame(step); else el.textContent = target.toLocaleString('id-ID');
            };
            requestAnimationFrame(step);
        }
        document.addEventListener('DOMContentLoaded', () => {
            const counterObserver = new IntersectionObserver((entries) => {
                entries.forEach(e => { if (e.isIntersecting) { const el = e.target; animateCounter(el, parseFloat(el.dataset.target)); counterObserver.unobserve(el); } });
            }, { threshold: 0.5 });
            document.querySelectorAll('[data-target]').forEach(el => counterObserver.observe(el));
        });
    </script>
    @stack('scripts')
</body>
</html>
