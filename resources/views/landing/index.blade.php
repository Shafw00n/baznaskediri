<x-landing-layout
    title="Beranda | BAZNAS Kota Kediri"
    metaDescription="BAZNAS Kota Kediri mengelola zakat, infaq, dan sedekah secara profesional, transparan, dan akuntabel demi mewujudkan kesejahteraan umat."
    :settings="$settings"
>

    {{-- ═══════════════════════════════════════════════════════════════
         SECTION 1 — HERO
    ═══════════════════════════════════════════════════════════════ --}}
    <section class="relative min-h-[100dvh] flex items-center bg-emerald-900 overflow-hidden">

        {{-- Background slideshow + overlay --}}
        @php
            $heroPhotos = [];
            for ($i = 1; $i <= 4; $i++) {
                $src = $settings["hero_photo_{$i}"] ?? '';
                $heroPhotos[] = str_starts_with($src, 'http') ? $src : asset($src !== '' ? $src : "img/login{$i}.webp");
            }
        @endphp
        @foreach ($heroPhotos as $photo)
        <div class="hero-slide" style="background-image: url('{{ $photo }}')"></div>
        @endforeach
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
                        <i class="ti ti-cash text-xl"></i>
                        {{ $settings['hero_cta_muzaki'] ?? 'Tunaikan Zakat Anda' }}
                    </a>
                    <a href="{{ route('landing.mustahik') }}"
                       class="inline-flex items-center gap-2 px-6 py-3.5 bg-white/10 hover:bg-white/20 backdrop-blur-sm text-white font-semibold rounded-2xl border border-white/20 transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-emerald-950">
                        <i class="ti ti-heart-handshake text-xl"></i>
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
    <section class="py-16 bg-white dark:bg-neutral-900 border-b border-slate-100 dark:border-neutral-800">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-6">

                {{-- Total Dana --}}
                <div class="reveal text-center group">
                    <div class="w-14 h-14 mx-auto mb-4 flex items-center justify-center rounded-2xl bg-emerald-50 dark:bg-emerald-900/30 group-hover:bg-emerald-100 transition-colors">
                        <i class="ti ti-cash text-3xl text-emerald-600 dark:text-emerald-400"></i>
                    </div>
                    <div class="stat-number font-display font-extrabold text-2xl text-slate-900 dark:text-neutral-100">
                        <span class="text-sm font-bold text-emerald-600 dark:text-emerald-400">Rp</span>
                        <span data-target="{{ floor($stats['total_dana'] / 1000000) }}">{{ number_format(floor($stats['total_dana'] / 1000000)) }}</span>
                        <span class="text-sm font-bold text-slate-500 dark:text-neutral-400">Jt</span>
                    </div>
                    <p class="mt-1 text-xs font-semibold text-slate-500 dark:text-neutral-400 uppercase tracking-wider">{{ $settings['stats_label_dana'] ?? 'Total Dana ZIS' }}</p>
                </div>

                {{-- Muzaki --}}
                <div class="reveal text-center group" style="transition-delay:0.1s">
                    <div class="w-14 h-14 mx-auto mb-4 flex items-center justify-center rounded-2xl bg-blue-50 dark:bg-blue-900/30 group-hover:bg-blue-100 transition-colors">
                        <i class="ti ti-users text-3xl text-blue-600 dark:text-blue-400"></i>
                    </div>
                    <div class="stat-number font-display font-extrabold text-2xl text-slate-900 dark:text-neutral-100">
                        <span data-target="{{ $stats['total_muzaki'] }}">{{ number_format($stats['total_muzaki']) }}</span>
                    </div>
                    <p class="mt-1 text-xs font-semibold text-slate-500 dark:text-neutral-400 uppercase tracking-wider">{{ $settings['stats_label_muzaki'] ?? 'Muzaki Aktif' }}</p>
                </div>

                {{-- Mustahik --}}
                <div class="reveal text-center group" style="transition-delay:0.2s">
                    <div class="w-14 h-14 mx-auto mb-4 flex items-center justify-center rounded-2xl bg-amber-50 dark:bg-amber-900/30 group-hover:bg-amber-100 transition-colors">
                        <i class="ti ti-heart text-3xl text-amber-600 dark:text-amber-400"></i>
                    </div>
                    <div class="stat-number font-display font-extrabold text-2xl text-slate-900 dark:text-neutral-100">
                        <span data-target="{{ $stats['total_mustahik'] }}">{{ number_format($stats['total_mustahik']) }}</span>
                    </div>
                    <p class="mt-1 text-xs font-semibold text-slate-500 dark:text-neutral-400 uppercase tracking-wider">{{ $settings['stats_label_mustahik'] ?? 'Mustahik Terbantu' }}</p>
                </div>

                {{-- Program --}}
                <div class="reveal text-center group" style="transition-delay:0.3s">
                    <div class="w-14 h-14 mx-auto mb-4 flex items-center justify-center rounded-2xl bg-violet-50 dark:bg-violet-900/30 group-hover:bg-violet-100 transition-colors">
                        <i class="ti ti-file-text text-3xl text-violet-600 dark:text-violet-400"></i>
                    </div>
                    <div class="stat-number font-display font-extrabold text-2xl text-slate-900 dark:text-neutral-100">
                        <span data-target="{{ $stats['total_program'] }}">{{ $stats['total_program'] }}</span>
                    </div>
                    <p class="mt-1 text-xs font-semibold text-slate-500 dark:text-neutral-400 uppercase tracking-wider">{{ $settings['stats_label_program'] ?? 'Program Aktif' }}</p>
                </div>
            </div>
        </div>
    </section>
    @endif

    {{-- ═══════════════════════════════════════════════════════════════
         SECTION 3 — TENTANG
    ═══════════════════════════════════════════════════════════════ --}}
    <section class="py-20 bg-slate-50 dark:bg-neutral-900/60">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid lg:grid-cols-2 gap-14 items-center">
                <div class="space-y-6 reveal">
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-100 dark:bg-emerald-900/50 text-emerald-700 dark:text-emerald-300 text-xs font-bold uppercase tracking-wider">
                        Tentang Kami
                    </div>
                    <h2 class="font-display font-extrabold text-3xl lg:text-4xl text-slate-900 dark:text-neutral-100 leading-tight">
                        {{ $settings['about_title'] ?? 'Tentang BAZNAS Kota Kediri' }}
                    </h2>
                    <p class="text-slate-600 dark:text-neutral-400 leading-relaxed">
                        {{ $settings['about_description'] ?? '' }}
                    </p>

                    {{-- Trust row --}}
                    <div class="flex flex-wrap items-center gap-x-6 gap-y-3 pt-1">
                        <div class="flex items-center gap-2 text-slate-600 dark:text-neutral-400 text-xs font-semibold">
                            <i class="ti ti-shield-check text-base text-emerald-600 dark:text-emerald-400"></i>
                            Berdasarkan UU No. 23/2011
                        </div>
                        <div class="flex items-center gap-2 text-slate-600 dark:text-neutral-400 text-xs font-semibold">
                            <i class="ti ti-star text-base text-amber-500 dark:text-amber-400"></i>
                            Terintegrasi BAZNAS Nasional
                        </div>
                        <div class="flex items-center gap-2 text-slate-600 dark:text-neutral-400 text-xs font-semibold">
                            <i class="ti ti-chart-bar text-base text-emerald-600 dark:text-emerald-400"></i>
                            Laporan Real-Time
                        </div>
                    </div>

                    {{-- Visi --}}
                    <div class="p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-900/30 border border-emerald-100 dark:border-emerald-900/60">
                        <h4 class="font-semibold text-emerald-800 dark:text-emerald-300 text-sm mb-1.5">Visi</h4>
                        <p class="text-sm text-slate-700 dark:text-neutral-300 leading-relaxed">{{ $settings['about_visi'] ?? '' }}</p>
                    </div>

                    <div class="flex gap-4 pt-2">
                        <a href="{{ route('landing.muzaki') }}" class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold rounded-xl transition-all shadow-md shadow-emerald-600/20">
                            Saya Muzaki
                        </a>
                        <a href="{{ route('landing.mustahik') }}" class="px-5 py-2.5 border border-slate-300 dark:border-slate-600 hover:border-emerald-400 text-slate-700 dark:text-neutral-300 hover:text-emerald-700 text-sm font-medium rounded-xl transition-all">
                            Saya Mustahik
                        </a>
                    </div>
                </div>

                {{-- Pilar values --}}
                <div class="grid grid-cols-2 gap-4 reveal" style="transition-delay:0.15s">
                    @php
                        $pillars = [
                            ['icon' => 'shield-check', 'label' => 'Amanah', 'desc' => 'Mengelola zakat dengan penuh tanggung jawab dan kepercayaan', 'color' => 'emerald'],
                            ['icon' => 'scale', 'label' => 'Transparan', 'desc' => 'Laporan keuangan terbuka dan dapat diakses publik', 'color' => 'blue'],
                            ['icon' => 'report-analytics', 'label' => 'Akuntabel', 'desc' => 'Setiap rupiah dicatat dan dipertanggungjawabkan', 'color' => 'amber'],
                            ['icon' => 'certificate', 'label' => 'Profesional', 'desc' => 'Dikelola oleh SDM terlatih dan berpengalaman', 'color' => 'violet'],
                        ];
                        $pillarCls = [
                            'emerald' => 'bg-emerald-50 dark:bg-emerald-900/30 group-hover:bg-emerald-100 text-emerald-600 dark:text-emerald-400',
                            'blue'    => 'bg-blue-50 dark:bg-blue-900/30 group-hover:bg-blue-100 text-blue-600 dark:text-blue-400',
                            'amber'   => 'bg-amber-50 dark:bg-amber-900/30 group-hover:bg-amber-100 text-amber-600 dark:text-amber-400',
                            'violet'  => 'bg-violet-50 dark:bg-violet-900/30 group-hover:bg-violet-100 text-violet-600 dark:text-violet-400',
                        ];
                    @endphp
                    @foreach($pillars as $pillar)
                    <div class="p-5 rounded-2xl bg-white dark:bg-neutral-900 border border-slate-200 dark:border-neutral-700 hover:border-emerald-200 hover:shadow-md transition-all group">
                        <div class="w-10 h-10 mb-3 flex items-center justify-center rounded-xl {{ $pillarCls[$pillar['color']] }} transition-colors">
                            <i class="ti ti-{{ $pillar['icon'] }} text-xl {{ $pillarCls[$pillar['color']] }}"></i>
                        </div>
                        <h4 class="font-bold text-slate-800 dark:text-neutral-200 text-sm mb-1">{{ $pillar['label'] }}</h4>
                        <p class="text-xs text-slate-500 dark:text-neutral-400 leading-relaxed">{{ $pillar['desc'] }}</p>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- ═══════════════════════════════════════════════════════════════
         SECTION 4 — DUA JALUR (Muzaki / Mustahik)
    ═══════════════════════════════════════════════════════════════ --}}
    <section class="py-20 bg-white dark:bg-neutral-900">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-14 reveal">
                <h2 class="font-display font-extrabold text-3xl lg:text-4xl text-slate-900 dark:text-neutral-100">Anda Termasuk yang Mana?</h2>
                <p class="mt-3 text-slate-500 dark:text-neutral-400 text-base max-w-xl mx-auto">Pilih layanan yang sesuai dengan kebutuhan Anda</p>
            </div>

            <div class="grid md:grid-cols-2 gap-8">
                {{-- Muzaki Card --}}
                <a href="{{ route('landing.muzaki') }}"
                   class="group relative rounded-[2rem] overflow-hidden bg-emerald-800 p-8 lg:p-10 text-white hover:shadow-lg hover:shadow-emerald-900/30 transition-all reveal block focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-400 focus-visible:ring-offset-2">
                    <div class="absolute inset-0 dot-pattern-dark opacity-50"></div>
                    <div class="relative">
                        <div class="w-14 h-14 mb-6 flex items-center justify-center rounded-2xl bg-white/15 backdrop-blur-sm">
                            <i class="ti ti-cash text-3xl text-white"></i>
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
                            <i class="ti ti-arrow-right text-base"></i>
                        </div>
                    </div>
                </a>

                {{-- Mustahik Card --}}
                <a href="{{ route('landing.mustahik') }}"
                   class="group relative rounded-[2rem] overflow-hidden bg-amber-700 p-8 lg:p-10 text-white hover:shadow-lg hover:shadow-amber-900/30 transition-all reveal block focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-400 focus-visible:ring-offset-2" style="transition-delay:0.1s">
                    <div class="absolute inset-0 dot-pattern-dark opacity-50"></div>
                    <div class="relative">
                        <div class="w-14 h-14 mb-6 flex items-center justify-center rounded-2xl bg-white/15 backdrop-blur-sm">
                            <i class="ti ti-heart-handshake text-3xl text-white"></i>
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
                            <i class="ti ti-arrow-right text-base"></i>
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
    <section class="py-20 bg-slate-50 dark:bg-neutral-900/60">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-14 reveal">
                <h2 class="font-display font-extrabold text-3xl lg:text-4xl text-slate-900 dark:text-neutral-100">Program Unggulan Kami</h2>
                <p class="mt-3 text-slate-500 dark:text-neutral-400 text-base max-w-xl mx-auto">Berbagai program dirancang untuk menjangkau seluruh lapisan masyarakat yang membutuhkan</p>
            </div>
            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($programs as $i => $program)
                <div class="reveal bg-white dark:bg-neutral-900 rounded-2xl border border-slate-200 dark:border-neutral-700 hover:border-emerald-300 hover:shadow-lg transition-all p-6 group" style="transition-delay:{{ $i * 0.07 }}s">
                    <div class="w-10 h-10 mb-4 flex items-center justify-center rounded-xl bg-emerald-50 dark:bg-emerald-900/30 group-hover:bg-emerald-100 transition-colors">
                        <i class="ti ti-file-text text-xl text-emerald-600 dark:text-emerald-400"></i>
                    </div>
                    <h3 class="font-bold text-slate-900 dark:text-neutral-100 text-base mb-2">{{ $program->nama }}</h3>
                    @if($program->deskripsi)
                    <p class="text-slate-500 dark:text-neutral-400 text-sm leading-relaxed line-clamp-3">{{ $program->deskripsi }}</p>
                    @endif
                    <div class="mt-4 pt-4 border-t border-slate-100 dark:border-neutral-800">
                        <a href="{{ route('landing.mustahik') }}" class="text-emerald-600 dark:text-emerald-400 hover:text-emerald-700 text-xs font-semibold flex items-center gap-1 transition-all group-hover:gap-2">
                            Ajukan Sekarang
                            <i class="ti ti-arrow-right text-sm"></i>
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
                        <i class="ti ti-brand-whatsapp text-base"></i>
                        Hubungi Kami
                    </a>
                    @endif
                </div>
            </div>
        </div>
    </section>

</x-landing-layout>
