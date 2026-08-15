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
    <link rel="preload" as="image" href="{{ asset('img/login1.webp') }}" fetchpriority="high">
    <title>{{ $title }}</title>
    <script type="application/ld+json">@json($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)</script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Figtree:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&family=JetBrains+Mono:wght@500;600&display=swap" rel="stylesheet">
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
    </style>
    @stack('styles')
</head>
<body class="font-sans antialiased bg-white text-slate-800" x-data>

    {{-- NAVBAR --}}
    <nav id="main-navbar"
         x-data="{ open: false, scrolled: false }"
         x-init="window.addEventListener('scroll', () => { scrolled = window.scrollY > 20 })"
         :class="scrolled ? 'navbar-scrolled' : 'bg-white/90 backdrop-blur-sm'"
         class="fixed top-0 left-0 right-0 z-50 border-b border-slate-100 transition-all duration-300">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16">
                <a href="{{ route('landing') }}" class="flex items-center gap-3">
                    <img src="{{ asset('img/garuda.webp') }}" alt="Garuda BAZNAS" class="h-9 w-9 object-contain">
                    <div class="leading-none">
                        <span class="font-display font-extrabold text-lg text-emerald-800 tracking-tight block leading-none">BAZNAS</span>
                        <span class="text-[10px] font-bold tracking-widest text-amber-600 uppercase block mt-0.5">Kota Kediri</span>
                    </div>
                </a>

                <div class="hidden md:flex items-center gap-1">
                    <a href="{{ route('landing') }}" class="px-3 py-2 rounded-lg text-sm font-medium transition-all {{ request()->routeIs('landing') ? 'text-emerald-700 bg-emerald-50' : 'text-slate-600 hover:text-emerald-700 hover:bg-emerald-50/60' }}">Beranda</a>
                    <a href="{{ route('landing.muzaki') }}" class="px-3 py-2 rounded-lg text-sm font-medium transition-all {{ request()->routeIs('landing.muzaki') ? 'text-emerald-700 bg-emerald-50' : 'text-slate-600 hover:text-emerald-700 hover:bg-emerald-50/60' }}">Muzaki</a>
                    <a href="{{ route('landing.mustahik') }}" class="px-3 py-2 rounded-lg text-sm font-medium transition-all {{ request()->routeIs('landing.mustahik') ? 'text-emerald-700 bg-emerald-50' : 'text-slate-600 hover:text-emerald-700 hover:bg-emerald-50/60' }}">Mustahik</a>
                    <a href="{{ route('public.permohonan.create') }}" class="px-3 py-2 rounded-lg text-sm font-medium text-slate-600 hover:text-emerald-700 hover:bg-emerald-50/60 transition-all">Permohonan</a>
                </div>

                <div class="hidden md:flex items-center gap-3">
                    <a href="{{ route('public.permohonan.create') }}" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold rounded-xl shadow-md shadow-emerald-600/20 hover:shadow-lg transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2">
                        Ajukan Bantuan
                    </a>
                    @auth
                    <a href="{{ route('dashboard') }}" class="px-4 py-2 border border-slate-200 hover:border-emerald-300 text-slate-600 hover:text-emerald-700 text-sm font-medium rounded-xl transition-all">Dashboard</a>
                    @else
                    <a href="{{ route('login') }}" class="px-4 py-2 border border-slate-200 hover:border-emerald-300 text-slate-600 hover:text-emerald-700 text-sm font-medium rounded-xl transition-all flex items-center gap-1.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9" /></svg>
                        Login Admin
                    </a>
                    @endauth
                </div>

                <button @click="open = !open" class="md:hidden p-2 rounded-xl text-slate-500 hover:text-emerald-700 hover:bg-emerald-50 transition-all">
                    <svg x-show="!open" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" /></svg>
                    <svg x-show="open" x-cloak class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
            </div>
        </div>

        <div x-show="open" x-cloak
             x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 -translate-y-2" x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 translate-y-0" x-transition:leave-end="opacity-0 -translate-y-2"
             class="md:hidden border-t border-slate-100 bg-white px-4 pb-4 pt-2 space-y-1">
            <a href="{{ route('landing') }}" class="flex px-3 py-2.5 rounded-xl text-sm font-medium {{ request()->routeIs('landing') ? 'text-emerald-700 bg-emerald-50' : 'text-slate-700 hover:bg-slate-50' }}">Beranda</a>
            <a href="{{ route('landing.muzaki') }}" class="flex px-3 py-2.5 rounded-xl text-sm font-medium {{ request()->routeIs('landing.muzaki') ? 'text-emerald-700 bg-emerald-50' : 'text-slate-700 hover:bg-slate-50' }}">Muzaki - Bayar Zakat</a>
            <a href="{{ route('landing.mustahik') }}" class="flex px-3 py-2.5 rounded-xl text-sm font-medium {{ request()->routeIs('landing.mustahik') ? 'text-emerald-700 bg-emerald-50' : 'text-slate-700 hover:bg-slate-50' }}">Mustahik - Ajukan Bantuan</a>
            <a href="{{ route('public.permohonan.create') }}" class="flex px-3 py-2.5 rounded-xl text-sm font-medium text-slate-700 hover:bg-slate-50">Form Permohonan</a>
            <div class="pt-2 border-t border-slate-100 flex flex-col gap-2">
                <a href="{{ route('public.permohonan.create') }}" class="w-full text-center py-2.5 bg-emerald-600 text-white text-sm font-semibold rounded-xl">Ajukan Bantuan</a>
                @auth
                <a href="{{ route('dashboard') }}" class="w-full text-center py-2.5 border border-slate-200 text-slate-700 text-sm font-medium rounded-xl">Dashboard Admin</a>
                @else
                <a href="{{ route('login') }}" class="w-full text-center py-2.5 border border-slate-200 text-slate-700 text-sm font-medium rounded-xl">Login Admin</a>
                @endauth
            </div>
        </div>
    </nav>

    <div class="h-16"></div>

    {{ $slot }}

    {{-- FOOTER --}}
    <footer class="bg-slate-900 text-slate-300">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-10">
                <div class="md:col-span-2 space-y-4">
                    <div class="flex items-center gap-3">
                        <img src="{{ asset('img/garuda.webp') }}" alt="Garuda" class="h-10 w-10 object-contain brightness-200 opacity-90">
                        <div>
                            <h3 class="font-display font-extrabold text-xl text-white tracking-tight leading-none">BAZNAS</h3>
                            <p class="text-xs font-bold tracking-widest text-amber-400 mt-0.5">KOTA KEDIRI</p>
                        </div>
                    </div>
                    <p class="text-sm text-slate-400 leading-relaxed max-w-sm">{{ $layoutSettings['footer_tagline'] ?? "Aman Syar'i, Aman Regulasi, Aman NKRI." }}</p>
                    @if(!empty($layoutSettings['contact_instagram']))
                    <div class="flex items-center gap-3 pt-2">
                        <a href="https://instagram.com/{{ $layoutSettings['contact_instagram'] }}" target="_blank" class="w-9 h-9 flex items-center justify-center rounded-xl bg-white/10 hover:bg-emerald-600 text-slate-300 hover:text-white transition-all">
                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/></svg>
                        </a>
                        @if(!empty($layoutSettings['contact_whatsapp']))
                        <a href="https://wa.me/{{ $layoutSettings['contact_whatsapp'] }}" target="_blank" class="w-9 h-9 flex items-center justify-center rounded-xl bg-white/10 hover:bg-emerald-600 text-slate-300 hover:text-white transition-all">
                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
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
                        <li><a href="{{ route('public.permohonan.create') }}" class="text-sm text-slate-400 hover:text-emerald-400 transition-colors">Form Permohonan</a></li>
                        <li><a href="{{ route('login') }}" class="text-sm text-slate-400 hover:text-emerald-400 transition-colors">Login Admin</a></li>
                    </ul>
                </div>
                <div>
                    <h4 class="text-white font-semibold text-sm mb-4 uppercase tracking-wider">Kontak</h4>
                    <ul class="space-y-3">
                        @if(!empty($layoutSettings['contact_address']))
                        <li class="flex items-start gap-2.5">
                            <svg class="w-4 h-4 text-emerald-500 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z" /></svg>
                            <span class="text-sm text-slate-400 leading-relaxed">{{ $layoutSettings['contact_address'] }}</span>
                        </li>
                        @endif
                        @if(!empty($layoutSettings['contact_phone']))
                        <li class="flex items-center gap-2.5">
                            <svg class="w-4 h-4 text-emerald-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 002.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 01-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 00-1.091-.852H4.5A2.25 2.25 0 002.25 4.5v2.25z" /></svg>
                            <a href="tel:{{ $layoutSettings['contact_phone'] }}" class="text-sm text-slate-400 hover:text-emerald-400 transition-colors">{{ $layoutSettings['contact_phone'] }}</a>
                        </li>
                        @endif
                        @if(!empty($layoutSettings['contact_email']))
                        <li class="flex items-center gap-2.5">
                            <svg class="w-4 h-4 text-emerald-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75" /></svg>
                            <a href="mailto:{{ $layoutSettings['contact_email'] }}" class="text-sm text-slate-400 hover:text-emerald-400 transition-colors">{{ $layoutSettings['contact_email'] }}</a>
                        </li>
                        @endif
                        @if(!empty($layoutSettings['contact_jam_buka']))
                        <li class="flex items-center gap-2.5">
                            <svg class="w-4 h-4 text-emerald-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                            <span class="text-sm text-slate-400">{{ $layoutSettings['contact_jam_buka'] }}</span>
                        </li>
                        @endif
                    </ul>
                </div>
            </div>
            <div class="mt-10 pt-8 border-t border-slate-800 text-center">
                <p class="text-xs italic text-slate-500 leading-relaxed max-w-2xl mx-auto">"Sesungguhnya zakat itu hanyalah untuk orang-orang fakir, orang miskin, amil zakat, orang yang dilunakkan hatinya..."</p>
                <p class="mt-1.5 text-[11px] font-semibold text-amber-500">(QS. At-Taubah: 60)</p>
            </div>
            <div class="mt-8 pt-6 border-t border-slate-800 flex flex-col sm:flex-row items-center justify-between gap-3">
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
