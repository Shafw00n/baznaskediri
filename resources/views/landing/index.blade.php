<x-landing-layout
    title="Beranda | BAZNAS Kota Kediri"
    metaDescription="BAZNAS Kota Kediri mengelola zakat, infaq, dan sedekah secara profesional, transparan, dan akuntabel demi mewujudkan kesejahteraan umat."
    :settings="$settings"
>

    {{-- ═══════════════════════════════════════════════════════════════
         SECTION 1 — HERO
    ═══════════════════════════════════════════════════════════════ --}}
    <section class="relative min-h-[100dvh] flex items-center bg-emerald-900 overflow-hidden">

        {{-- Background image collage + overlay --}}
        <div class="absolute inset-0 bg-cover bg-center" style="background-image: url('{{ asset('img/login1.webp') }}')"></div>
        <div class="absolute inset-0 bg-gradient-to-br from-emerald-950/95 via-emerald-900/85 to-emerald-700/60"></div>

        <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-20 lg:py-28">
            <div class="max-w-3xl">

                {{-- Tagline Badge --}}
                <div class="inline-flex items-center px-4 py-1.5 rounded-full bg-amber-500/20 border border-amber-500/30 mb-6 reveal">
                    <span class="text-amber-400 text-xs font-bold uppercase tracking-widest">
                        {{ $settings['hero_tagline'] ?? 'Gerakan Cinta Zakat · BAZNAS Kota Kediri' }}
                    </span>
                </div>

                {{-- Headline --}}
                <h1 class="font-display font-extrabold text-4xl sm:text-5xl lg:text-6xl text-white leading-tight tracking-tight reveal" style="transition-delay:0.1s">
                    {{ $settings['hero_headline'] ?? 'Bersama Wujudkan Kediri Sejahtera' }}
                </h1>

                {{-- Subheadline --}}
                <p class="mt-6 text-emerald-100 text-lg leading-relaxed max-w-2xl reveal" style="transition-delay:0.2s">
                    {{ $settings['hero_subheadline'] ?? '' }}
                </p>

                {{-- CTA Buttons --}}
                <div class="mt-8 flex flex-wrap gap-4 reveal" style="transition-delay:0.3s">
                    <a href="{{ route('landing.muzaki') }}"
                       class="inline-flex items-center gap-2 px-6 py-3.5 bg-emerald-500 hover:bg-emerald-400 text-white font-semibold rounded-2xl shadow-lg shadow-emerald-900/40 transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-300 focus-visible:ring-offset-2 focus-visible:ring-offset-emerald-950">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        {{ $settings['hero_cta_muzaki'] ?? 'Tunaikan Zakat Anda' }}
                    </a>
                    <a href="{{ route('landing.mustahik') }}"
                       class="inline-flex items-center gap-2 px-6 py-3.5 bg-white/10 hover:bg-white/20 backdrop-blur-sm text-white font-semibold rounded-2xl border border-white/20 transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-emerald-950">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12z" />
                        </svg>
                        {{ $settings['hero_cta_mustahik'] ?? 'Ajukan Bantuan' }}
                    </a>
                </div>

                </div>
            </div>
        </div>
    </section>

    {{-- ═══════════════════════════════════════════════════════════════
         SECTION 2 — STATISTIK
    ═══════════════════════════════════════════════════════════════ --}}
    @if(!empty($settings['stats_show']) && $settings['stats_show'])
    <section class="py-16 bg-white border-b border-slate-100">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-6">

                {{-- Total Dana --}}
                <div class="reveal text-center group">
                    <div class="w-14 h-14 mx-auto mb-4 flex items-center justify-center rounded-2xl bg-emerald-50 group-hover:bg-emerald-100 transition-colors">
                        <svg class="w-7 h-7 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <div class="stat-number font-display font-extrabold text-2xl text-slate-900">
                        <span class="text-sm font-bold text-emerald-600">Rp</span>
                        <span data-target="{{ floor($stats['total_dana'] / 1000000) }}">{{ number_format(floor($stats['total_dana'] / 1000000)) }}</span>
                        <span class="text-sm font-bold text-slate-500">Jt</span>
                    </div>
                    <p class="mt-1 text-xs font-semibold text-slate-500 uppercase tracking-wider">{{ $settings['stats_label_dana'] ?? 'Total Dana ZIS' }}</p>
                </div>

                {{-- Muzaki --}}
                <div class="reveal text-center group" style="transition-delay:0.1s">
                    <div class="w-14 h-14 mx-auto mb-4 flex items-center justify-center rounded-2xl bg-blue-50 group-hover:bg-blue-100 transition-colors">
                        <svg class="w-7 h-7 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 003.741-.479 3 3 0 00-4.682-2.72m.94 3.198l.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0112 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 016 18.719m12 0a5.971 5.971 0 00-.941-3.197m0 0A5.995 5.995 0 0012 12.75a5.995 5.995 0 00-5.058 2.772m0 0a3 3 0 00-4.681 2.72 8.986 8.986 0 003.74.477m.94-3.197a5.971 5.971 0 00-.94 3.197M15 6.75a3 3 0 11-6 0 3 3 0 016 0zm6 3a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0zm-13.5 0a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0z" />
                        </svg>
                    </div>
                    <div class="stat-number font-display font-extrabold text-2xl text-slate-900">
                        <span data-target="{{ $stats['total_muzaki'] }}">{{ number_format($stats['total_muzaki']) }}</span>
                    </div>
                    <p class="mt-1 text-xs font-semibold text-slate-500 uppercase tracking-wider">{{ $settings['stats_label_muzaki'] ?? 'Muzaki Aktif' }}</p>
                </div>

                {{-- Mustahik --}}
                <div class="reveal text-center group" style="transition-delay:0.2s">
                    <div class="w-14 h-14 mx-auto mb-4 flex items-center justify-center rounded-2xl bg-amber-50 group-hover:bg-amber-100 transition-colors">
                        <svg class="w-7 h-7 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12z" />
                        </svg>
                    </div>
                    <div class="stat-number font-display font-extrabold text-2xl text-slate-900">
                        <span data-target="{{ $stats['total_mustahik'] }}">{{ number_format($stats['total_mustahik']) }}</span>
                    </div>
                    <p class="mt-1 text-xs font-semibold text-slate-500 uppercase tracking-wider">{{ $settings['stats_label_mustahik'] ?? 'Mustahik Terbantu' }}</p>
                </div>

                {{-- Program --}}
                <div class="reveal text-center group" style="transition-delay:0.3s">
                    <div class="w-14 h-14 mx-auto mb-4 flex items-center justify-center rounded-2xl bg-violet-50 group-hover:bg-violet-100 transition-colors">
                        <svg class="w-7 h-7 text-violet-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                    </div>
                    <div class="stat-number font-display font-extrabold text-2xl text-slate-900">
                        <span data-target="{{ $stats['total_program'] }}">{{ $stats['total_program'] }}</span>
                    </div>
                    <p class="mt-1 text-xs font-semibold text-slate-500 uppercase tracking-wider">{{ $settings['stats_label_program'] ?? 'Program Aktif' }}</p>
                </div>
            </div>
        </div>
    </section>
    @endif

    {{-- ═══════════════════════════════════════════════════════════════
         SECTION 3 — TENTANG
    ═══════════════════════════════════════════════════════════════ --}}
    <section class="py-20 bg-slate-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid lg:grid-cols-2 gap-14 items-center">
                <div class="space-y-6 reveal">
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-100 text-emerald-700 text-xs font-bold uppercase tracking-wider">
                        Tentang Kami
                    </div>
                    <h2 class="font-display font-extrabold text-3xl lg:text-4xl text-slate-900 leading-tight">
                        {{ $settings['about_title'] ?? 'Tentang BAZNAS Kota Kediri' }}
                    </h2>
                    <p class="text-slate-600 leading-relaxed">
                        {{ $settings['about_description'] ?? '' }}
                    </p>

                    {{-- Trust row --}}
                    <div class="flex flex-wrap items-center gap-x-6 gap-y-3 pt-1">
                        <div class="flex items-center gap-2 text-slate-600 text-xs font-semibold">
                            <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" />
                            </svg>
                            Berdasarkan UU No. 23/2011
                        </div>
                        <div class="flex items-center gap-2 text-slate-600 text-xs font-semibold">
                            <svg class="w-4 h-4 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M11.48 3.499a.562.562 0 011.04 0l2.125 5.111a.563.563 0 00.475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 00-.182.557l1.285 5.385a.562.562 0 01-.84.61l-4.725-2.885a.563.563 0 00-.586 0L6.982 20.54a.562.562 0 01-.84-.61l1.285-5.386a.562.562 0 00-.182-.557l-4.204-3.602a.563.563 0 01.321-.988l5.518-.442a.563.563 0 00.475-.345L11.48 3.5z" />
                            </svg>
                            Terintegrasi BAZNAS Nasional
                        </div>
                        <div class="flex items-center gap-2 text-slate-600 text-xs font-semibold">
                            <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" />
                            </svg>
                            Laporan Real-Time
                        </div>
                    </div>

                    {{-- Visi --}}
                    <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-100">
                        <h4 class="font-semibold text-emerald-800 text-sm mb-1.5">Visi</h4>
                        <p class="text-sm text-slate-700 leading-relaxed">{{ $settings['about_visi'] ?? '' }}</p>
                    </div>

                    <div class="flex gap-4 pt-2">
                        <a href="{{ route('landing.muzaki') }}" class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold rounded-xl transition-all shadow-md shadow-emerald-600/20">
                            Saya Muzaki
                        </a>
                        <a href="{{ route('landing.mustahik') }}" class="px-5 py-2.5 border border-slate-300 hover:border-emerald-400 text-slate-700 hover:text-emerald-700 text-sm font-medium rounded-xl transition-all">
                            Saya Mustahik
                        </a>
                    </div>
                </div>

                {{-- Pilar values --}}
                <div class="grid grid-cols-2 gap-4 reveal" style="transition-delay:0.15s">
                    @php
                        $pillars = [
                            ['icon' => 'M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z', 'label' => 'Amanah', 'desc' => 'Mengelola zakat dengan penuh tanggung jawab dan kepercayaan', 'color' => 'emerald'],
                            ['icon' => 'M3.75 3v11.25A2.25 2.25 0 006 16.5h2.25M3.75 3h-1.5m1.5 0h16.5m0 0h1.5m-1.5 0v11.25A2.25 2.25 0 0118 16.5h-2.25m-7.5 0h7.5m-7.5 0l-1 3m8.5-3l1 3m0 0l.5 1.5m-.5-1.5h-9.5m0 0l-.5 1.5m.75-9l3-3 2.148 2.148A12.061 12.061 0 0116.5 7.605', 'label' => 'Transparan', 'desc' => 'Laporan keuangan terbuka dan dapat diakses publik', 'color' => 'blue'],
                            ['icon' => 'M9 7.5l3 4.5m0 0l3-4.5M12 12v5.25M15 12H9m6 3H9m12-3a9 9 0 11-18 0 9 9 0 0118 0z', 'label' => 'Akuntabel', 'desc' => 'Setiap rupiah dicatat dan dipertanggungjawabkan', 'color' => 'amber'],
                            ['icon' => 'M11.48 3.499a.562.562 0 011.04 0l2.125 5.111a.563.563 0 00.475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 00-.182.557l1.285 5.385a.562.562 0 01-.84.61l-4.725-2.885a.563.563 0 00-.586 0L6.982 20.54a.562.562 0 01-.84-.61l1.285-5.386a.562.562 0 00-.182-.557l-4.204-3.602a.563.563 0 01.321-.988l5.518-.442a.563.563 0 00.475-.345L11.48 3.5z', 'label' => 'Profesional', 'desc' => 'Dikelola oleh SDM terlatih dan berpengalaman', 'color' => 'violet'],
                        ];
                        $pillarCls = [
                            'emerald' => 'bg-emerald-50 group-hover:bg-emerald-100 text-emerald-600',
                            'blue'    => 'bg-blue-50 group-hover:bg-blue-100 text-blue-600',
                            'amber'   => 'bg-amber-50 group-hover:bg-amber-100 text-amber-600',
                            'violet'  => 'bg-violet-50 group-hover:bg-violet-100 text-violet-600',
                        ];
                    @endphp
                    @foreach($pillars as $pillar)
                    <div class="p-5 rounded-2xl bg-white border border-slate-200 hover:border-emerald-200 hover:shadow-md transition-all group">
                        <div class="w-10 h-10 mb-3 flex items-center justify-center rounded-xl {{ $pillarCls[$pillar['color']] }} transition-colors">
                            <svg class="w-5 h-5 {{ $pillarCls[$pillar['color']] }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $pillar['icon'] }}" />
                            </svg>
                        </div>
                        <h4 class="font-bold text-slate-800 text-sm mb-1">{{ $pillar['label'] }}</h4>
                        <p class="text-xs text-slate-500 leading-relaxed">{{ $pillar['desc'] }}</p>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- ═══════════════════════════════════════════════════════════════
         SECTION 4 — DUA JALUR (Muzaki / Mustahik)
    ═══════════════════════════════════════════════════════════════ --}}
    <section class="py-20 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-14 reveal">
                <h2 class="font-display font-extrabold text-3xl lg:text-4xl text-slate-900">Anda Termasuk yang Mana?</h2>
                <p class="mt-3 text-slate-500 text-base max-w-xl mx-auto">Pilih layanan yang sesuai dengan kebutuhan Anda</p>
            </div>

            <div class="grid md:grid-cols-2 gap-8">
                {{-- Muzaki Card --}}
                <a href="{{ route('landing.muzaki') }}"
                   class="group relative rounded-[2rem] overflow-hidden bg-emerald-800 p-8 lg:p-10 text-white hover:shadow-lg hover:shadow-emerald-900/30 transition-all reveal block focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-400 focus-visible:ring-offset-2">
                    <div class="absolute inset-0 dot-pattern-dark opacity-50"></div>
                    <div class="relative">
                        <div class="w-14 h-14 mb-6 flex items-center justify-center rounded-2xl bg-white/15 backdrop-blur-sm">
                            <svg class="w-7 h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/15 text-xs font-bold uppercase tracking-wider mb-4 text-emerald-100">
                            Pemberi Zakat
                        </div>
                        <h3 class="font-display font-extrabold text-3xl mb-3">Saya Muzaki</h3>
                        <p class="text-emerald-100 text-sm leading-relaxed mb-6">Tunaikan kewajiban zakat, infaq, dan sedekah Anda. Dana dikelola secara profesional dan disalurkan kepada yang berhak.</p>
                        <div class="flex flex-wrap gap-2 mb-8">
                            @foreach(['Zakat Maal', 'Zakat Fitrah', 'Infaq', 'Sedekah', 'Fidyah'] as $jenis)
                            <span class="px-3 py-1 rounded-full bg-white/10 text-xs font-semibold text-emerald-100">{{ $jenis }}</span>
                            @endforeach
                        </div>
                        <div class="flex items-center gap-2 text-white font-semibold text-sm group-hover:gap-3 transition-all">
                            <span>Selengkapnya</span>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                            </svg>
                        </div>
                    </div>
                </a>

                {{-- Mustahik Card --}}
                <a href="{{ route('landing.mustahik') }}"
                   class="group relative rounded-[2rem] overflow-hidden bg-amber-700 p-8 lg:p-10 text-white hover:shadow-lg hover:shadow-amber-900/30 transition-all reveal block focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-400 focus-visible:ring-offset-2" style="transition-delay:0.1s">
                    <div class="absolute inset-0 dot-pattern-dark opacity-50"></div>
                    <div class="relative">
                        <div class="w-14 h-14 mb-6 flex items-center justify-center rounded-2xl bg-white/15 backdrop-blur-sm">
                            <svg class="w-7 h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12z" />
                            </svg>
                        </div>
                        <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/15 text-xs font-bold uppercase tracking-wider mb-4 text-amber-100">
                            Penerima Bantuan
                        </div>
                        <h3 class="font-display font-extrabold text-3xl mb-3">Saya Mustahik</h3>
                        <p class="text-amber-100 text-sm leading-relaxed mb-6">Ajukan permohonan bantuan kepada BAZNAS Kota Kediri. Kami siap membantu masyarakat yang membutuhkan melalui berbagai program.</p>
                        <div class="flex flex-wrap gap-2 mb-8">
                            @foreach(['Fakir', 'Miskin', 'Muallaf', 'Gharim', 'Ibnu Sabil'] as $asnaf)
                            <span class="px-3 py-1 rounded-full bg-white/10 text-xs font-semibold text-amber-100">{{ $asnaf }}</span>
                            @endforeach
                        </div>
                        <div class="flex items-center gap-2 text-white font-semibold text-sm group-hover:gap-3 transition-all">
                            <span>Selengkapnya</span>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                            </svg>
                        </div>
                    </div>
                </a>
            </div>
        </div>
    </section>

    {{-- ═══════════════════════════════════════════════════════════════
         SECTION 5 — PROGRAM UNGGULAN
    ═══════════════════════════════════════════════════════════════ --}}
    @if($programs->count() > 0)
    <section class="py-20 bg-slate-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-14 reveal">
                <h2 class="font-display font-extrabold text-3xl lg:text-4xl text-slate-900">Program Unggulan Kami</h2>
                <p class="mt-3 text-slate-500 text-base max-w-xl mx-auto">Berbagai program dirancang untuk menjangkau seluruh lapisan masyarakat yang membutuhkan</p>
            </div>
            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($programs as $i => $program)
                <div class="reveal bg-white rounded-2xl border border-slate-200 hover:border-emerald-300 hover:shadow-lg transition-all p-6 group" style="transition-delay:{{ $i * 0.07 }}s">
                    <div class="w-10 h-10 mb-4 flex items-center justify-center rounded-xl bg-emerald-50 group-hover:bg-emerald-100 transition-colors">
                        <svg class="w-5 h-5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                    </div>
                    <h3 class="font-bold text-slate-900 text-base mb-2">{{ $program->nama }}</h3>
                    @if($program->deskripsi)
                    <p class="text-slate-500 text-sm leading-relaxed line-clamp-3">{{ $program->deskripsi }}</p>
                    @endif
                    <div class="mt-4 pt-4 border-t border-slate-100">
                        <a href="{{ route('landing.mustahik') }}" class="text-emerald-600 hover:text-emerald-700 text-xs font-semibold flex items-center gap-1 transition-all group-hover:gap-2">
                            Ajukan Sekarang
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                            </svg>
                        </a>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
    </section>
    @endif

    {{-- ═══════════════════════════════════════════════════════════════
         SECTION 6 — CTA AKHIR + KONTAK
    ═══════════════════════════════════════════════════════════════ --}}
    <section class="py-20 bg-emerald-900 relative overflow-hidden">
        <div class="absolute inset-0 dot-pattern-dark"></div>
        <div class="relative max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <div class="reveal">
                <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 text-emerald-200 text-xs font-bold uppercase tracking-wider mb-6">Kontak</span>
                <h2 class="font-display font-extrabold text-3xl lg:text-4xl text-white leading-tight mb-5">
                    Bersama Membangun Kediri yang Lebih Baik
                </h2>
                <p class="text-emerald-200 text-base mb-10 max-w-xl mx-auto leading-relaxed">
                    Setiap zakat yang Anda tunaikan adalah langkah nyata menuju kesejahteraan bersama. Mari bergabung bersama ribuan muzaki yang telah mempercayakan zakatnya kepada BAZNAS Kota Kediri.
                </p>
                <div class="flex flex-wrap justify-center gap-4">
                    <a href="{{ route('landing.muzaki') }}"
                       class="px-7 py-3.5 bg-white text-emerald-800 font-bold text-sm rounded-2xl hover:bg-emerald-50 transition-all shadow-lg hover:shadow-xl">
                        Tunaikan Zakat
                    </a>
                    <a href="{{ route('landing.mustahik') }}"
                       class="px-7 py-3.5 bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-sm rounded-2xl transition-all shadow-lg hover:shadow-xl border border-emerald-500">
                        Ajukan Bantuan
                    </a>
                    @if(!empty($settings['contact_whatsapp']))
                    <a href="https://wa.me/{{ $settings['contact_whatsapp'] }}" target="_blank"
                       class="px-7 py-3.5 bg-white/10 hover:bg-white/20 backdrop-blur-sm text-white font-semibold text-sm rounded-2xl transition-all border border-white/20 flex items-center gap-2">
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
                        </svg>
                        Hubungi Kami
                    </a>
                    @endif
                </div>
            </div>
        </div>
    </section>

</x-landing-layout>
