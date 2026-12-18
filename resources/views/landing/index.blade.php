<x-landing-layout
    title="Beranda | BAZNAS Kota Kediri"
    metaDescription="BAZNAS Kota Kediri mengelola zakat, infaq, dan sedekah secara profesional, transparan, dan akuntabel demi mewujudkan kesejahteraan umat."
    :settings="$settings"
>

    {{-- ═══════════════════════════════════════════════════════════════
         SECTION 1 — HERO
    ═══════════════════════════════════════════════════════════════ --}}
    <section class="relative min-h-[100dvh] flex items-center pb-40 lg:pb-48 bg-emerald-900 overflow-hidden">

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
    @php
        $months = $grafik['labels'] ?? [];
        $monthsFull = $grafik['labelsFull'] ?? [];
        $penerimaan = $grafik['penerimaan'] ?? [];
        $penyaluran = $grafik['penyaluran'] ?? [];
        $chartMax = $grafik['chartMax'] ?? 1000000;
        $ticks = $grafik['ticks'] ?? [];
        $points = count($months);

        // Geometri SVG
        $xLeft = 70;
        $xRight = 760;
        $xRange = $xRight - $xLeft;
        $xStep = $points > 1 ? $xRange / ($points - 1) : $xRange;

        $yTop = 40;
        $yBottom = 220;
        $yRange = $yBottom - $yTop;

        // Path SVG Penerimaan (Hijau)
        $penPoints = [];
        $penPath = "";
        for ($i = 0; $i < $points; $i++) {
            $x = round($xLeft + $i * $xStep, 1);
            $val = $penerimaan[$i] ?? 0;
            $ratio = $chartMax > 0 ? min(1.0, max(0.0, $val / $chartMax)) : 0;
            $y = round($yBottom - ($ratio * $yRange), 1);
            $penPoints[] = ['x' => $x, 'y' => $y, 'val' => $val];
            $penPath .= ($i === 0 ? "M {$x} {$y}" : " L {$x} {$y}");
        }
        $penArea = $points > 0 ? ($penPath . " L {$penPoints[$points - 1]['x']} {$yBottom} L {$penPoints[0]['x']} {$yBottom} Z") : "";

        // Path SVG Penyaluran (Amber)
        $salPoints = [];
        $salPath = "";
        for ($i = 0; $i < $points; $i++) {
            $x = round($xLeft + $i * $xStep, 1);
            $val = $penyaluran[$i] ?? 0;
            $ratio = $chartMax > 0 ? min(1.0, max(0.0, $val / $chartMax)) : 0;
            $y = round($yBottom - ($ratio * $yRange), 1);
            $salPoints[] = ['x' => $x, 'y' => $y, 'val' => $val];
            $salPath .= ($i === 0 ? "M {$x} {$y}" : " L {$x} {$y}");
        }
        $salArea = $points > 0 ? ($salPath . " L {$salPoints[$points - 1]['x']} {$yBottom} L {$salPoints[0]['x']} {$yBottom} Z") : "";

        // Helper ringkas untuk format angka Rupiah
        $formatRupiahCompact = function($num) {
            if ($num >= 1000000000) {
                return 'Rp ' . number_format($num / 1000000000, 1, ',', '.') . ' M';
            }
            if ($num >= 1000000) {
                return 'Rp ' . (fmod($num / 1000000, 1) === 0.0 ? number_format($num / 1000000, 0) : number_format($num / 1000000, 1, ',', '.')) . ' Jt';
            }
            return 'Rp ' . number_format($num, 0, ',', '.');
        };

        // Data JSON untuk interaktivitas hover Alpine.js
        $chartDataJs = [];
        for ($i = 0; $i < $points; $i++) {
            $chartDataJs[] = [
                'index' => $i,
                'month' => $months[$i] ?? '',
                'monthFull' => $monthsFull[$i] ?? ($months[$i] ?? ''),
                'penerimaan' => $penerimaan[$i] ?? 0,
                'penyaluran' => $penyaluran[$i] ?? 0,
                'penerimaanFormatted' => 'Rp ' . number_format($penerimaan[$i] ?? 0, 0, ',', '.'),
                'penyaluranFormatted' => 'Rp ' . number_format($penyaluran[$i] ?? 0, 0, ',', '.'),
                'x' => $penPoints[$i]['x'] ?? 0,
                'yPen' => $penPoints[$i]['y'] ?? $yBottom,
                'ySal' => $salPoints[$i]['y'] ?? $yBottom,
            ];
        }
    @endphp

    <section class="py-20 bg-white dark:bg-neutral-900 border-b border-slate-100 dark:border-neutral-800">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
            {{-- Heading --}}
            <div class="mb-10 text-center reveal">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-100 dark:bg-emerald-900/40 text-emerald-700 dark:text-emerald-300 text-xs font-bold uppercase tracking-wider mb-3">
                    <i class="ti ti-chart-line text-sm"></i>
                    Transparansi Publik
                </span>
                <h2 class="font-display text-3xl sm:text-4xl font-extrabold text-slate-900 dark:text-neutral-100">Statistik Pengelolaan Dana</h2>
                <p class="mt-2 text-sm sm:text-base text-slate-500 dark:text-neutral-400 max-w-2xl mx-auto">Tren penerimaan dan penyaluran zakat, infaq, sedekah 6 bulan terakhir secara transparan & akuntabel</p>
            </div>

            {{-- Main Chart Card --}}
            <div class="rounded-3xl border border-slate-200 dark:border-neutral-700/80 bg-gradient-to-br from-slate-50/80 to-white dark:from-neutral-800/90 dark:to-neutral-900/90 p-6 sm:p-8 shadow-xl shadow-slate-100/50 dark:shadow-none reveal"
                 x-data="{
                     hoverIndex: null,
                     items: {{ json_encode($chartDataJs) }},
                     activeItem: null
                 }">

                {{-- Header & Legend --}}
                <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 border-b border-slate-100 dark:border-neutral-700/60 pb-5">
                    <div class="flex flex-wrap items-center gap-5 text-sm">
                        <div class="flex items-center gap-2">
                            <span class="inline-block h-3.5 w-3.5 rounded-full bg-emerald-500 shadow-sm shadow-emerald-500/50"></span>
                            <span class="font-semibold text-slate-700 dark:text-neutral-200">Penerimaan ZIS</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="inline-block h-3.5 w-3.5 rounded-full bg-amber-500 shadow-sm shadow-amber-500/50"></span>
                            <span class="font-semibold text-slate-700 dark:text-neutral-200">Penyaluran ZIS</span>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 text-xs text-slate-400 dark:text-neutral-500">
                        <i class="ti ti-hand-finger text-sm text-emerald-600 dark:text-emerald-400"></i>
                        <span>Arahkan kursor ke titik grafik untuk rincian nominal</span>
                    </div>
                </div>

                {{-- Chart SVG Container with Tooltip --}}
                <div class="relative w-full overflow-hidden select-none">
                    {{-- Floating Tooltip --}}
                    <div x-show="activeItem !== null" x-cloak
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0 translate-y-1"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         class="pointer-events-none absolute top-1 right-2 z-20 rounded-xl border border-slate-700/50 bg-slate-900/95 dark:bg-black/95 px-4 py-2.5 text-xs text-white shadow-xl backdrop-blur-md">
                        <div class="mb-2 flex items-center justify-between gap-4 border-b border-white/10 pb-1.5 font-bold text-slate-200">
                            <span x-text="activeItem?.monthFull"></span>
                            <span class="rounded bg-emerald-500/20 px-1.5 py-0.5 text-[10px] font-semibold text-emerald-400">Laporan Resmi</span>
                        </div>
                        <div class="space-y-1.5">
                            <div class="flex items-center justify-between gap-5">
                                <span class="flex items-center gap-1.5 text-slate-300">
                                    <span class="h-2 w-2 rounded-full bg-emerald-400"></span>
                                    Penerimaan:
                                </span>
                                <span class="font-bold text-emerald-400" x-text="activeItem?.penerimaanFormatted"></span>
                            </div>
                            <div class="flex items-center justify-between gap-5">
                                <span class="flex items-center gap-1.5 text-slate-300">
                                    <span class="h-2 w-2 rounded-full bg-amber-400"></span>
                                    Penyaluran:
                                </span>
                                <span class="font-bold text-amber-400" x-text="activeItem?.penyaluranFormatted"></span>
                            </div>
                        </div>
                    </div>

                    {{-- SVG Canvas --}}
                    <svg viewBox="0 0 800 280" class="w-full h-auto overflow-visible" style="max-height: 320px">
                        <defs>
                            {{-- Area Gradients --}}
                            <linearGradient id="chartGradientGreen" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0%" stop-color="#10b981" stop-opacity="0.35"/>
                                <stop offset="85%" stop-color="#10b981" stop-opacity="0.05"/>
                                <stop offset="100%" stop-color="#10b981" stop-opacity="0"/>
                            </linearGradient>
                            <linearGradient id="chartGradientAmber" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0%" stop-color="#f59e0b" stop-opacity="0.3"/>
                                <stop offset="85%" stop-color="#f59e0b" stop-opacity="0.05"/>
                                <stop offset="100%" stop-color="#f59e0b" stop-opacity="0"/>
                            </linearGradient>
                            {{-- Filter for Subtle Line Glow --}}
                            <filter id="glowGreen" x="-20%" y="-20%" width="140%" height="140%">
                                <feDropShadow dx="0" dy="2" stdDeviation="2" flood-color="#10b981" flood-opacity="0.3"/>
                            </filter>
                            <filter id="glowAmber" x="-20%" y="-20%" width="140%" height="140%">
                                <feDropShadow dx="0" dy="2" stdDeviation="2" flood-color="#f59e0b" flood-opacity="0.3"/>
                            </filter>
                        </defs>

                        {{-- Horizontal Grid Lines & Y-Axis Labels --}}
                        <g class="grid-lines">
                            @foreach ($ticks as $tick)
                                @php
                                    $y = round($yBottom - ($tick['ratio'] * $yRange), 1);
                                @endphp
                                <line x1="{{ $xLeft }}" x2="{{ $xRight }}" y1="{{ $y }}" y2="{{ $y }}"
                                      stroke="currentColor" stroke-width="1"
                                      class="text-slate-200 dark:text-neutral-700/60 {{ $tick['ratio'] == 0 ? 'opacity-90' : 'opacity-60' }}"
                                      {!! $tick['ratio'] > 0 ? 'stroke-dasharray="3 3"' : '' !!} />
                                <text x="{{ $xLeft - 12 }}" y="{{ $y + 4 }}" text-anchor="end" font-size="11" font-weight="500"
                                      fill="currentColor" class="text-slate-400 dark:text-neutral-500">
                                    {{ $tick['label'] }}
                                </text>
                            @endforeach
                        </g>

                        {{-- Active Vertical Guide Line (on hover) --}}
                        <template x-if="activeItem !== null">
                            <line :x1="activeItem.x" :x2="activeItem.x"
                                  y1="{{ $yTop }}" y2="{{ $yBottom }}"
                                  stroke="#94a3b8" stroke-width="1.5" stroke-dasharray="4 4" class="dark:stroke-neutral-500" />
                        </template>

                        {{-- Area & Line Penerimaan (Green) --}}
                        <g class="chart-group-green">
                            @if($penArea)
                                <path d="{{ $penArea }}" fill="url(#chartGradientGreen)" class="transition-all duration-300" />
                            @endif
                            @if($penPath)
                                <path d="{{ $penPath }}" fill="none" stroke="#10b981" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" filter="url(#glowGreen)" />
                            @endif

                            {{-- Static Dots --}}
                            @foreach ($penPoints as $idx => $pt)
                                <circle cx="{{ $pt['x'] }}" cy="{{ $pt['y'] }}" r="4.5"
                                        fill="#10b981" stroke="#ffffff" stroke-width="2"
                                        class="transition-transform duration-200 dark:stroke-neutral-900" />
                            @endforeach
                        </g>

                        {{-- Area & Line Penyaluran (Amber) --}}
                        <g class="chart-group-amber">
                            @if($salArea)
                                <path d="{{ $salArea }}" fill="url(#chartGradientAmber)" class="transition-all duration-300" />
                            @endif
                            @if($salPath)
                                <path d="{{ $salPath }}" fill="none" stroke="#f59e0b" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" filter="url(#glowAmber)" />
                            @endif

                            {{-- Static Dots --}}
                            @foreach ($salPoints as $idx => $pt)
                                <circle cx="{{ $pt['x'] }}" cy="{{ $pt['y'] }}" r="4.5"
                                        fill="#f59e0b" stroke="#ffffff" stroke-width="2"
                                        class="transition-transform duration-200 dark:stroke-neutral-900" />
                            @endforeach
                        </g>

                        {{-- Interactive Hover Rings --}}
                        <template x-if="activeItem !== null">
                            <g>
                                {{-- Penerimaan ring --}}
                                <circle :cx="activeItem.x" :cy="activeItem.yPen" r="8"
                                        fill="#10b981" fill-opacity="0.25" stroke="#10b981" stroke-width="2.5" />
                                {{-- Penyaluran ring --}}
                                <circle :cx="activeItem.x" :cy="activeItem.ySal" r="8"
                                        fill="#f59e0b" fill-opacity="0.25" stroke="#f59e0b" stroke-width="2.5" />
                            </g>
                        </template>

                        {{-- X-Axis Month Labels --}}
                        @foreach ($months as $i => $month)
                            @php $x = round($xLeft + $i * $xStep, 1); @endphp
                            <text x="{{ $x }}" y="252" text-anchor="middle" font-size="12" font-weight="600"
                                  fill="currentColor" class="text-slate-600 dark:text-neutral-400">
                                {{ $month }}
                            </text>
                        @endforeach

                        {{-- Interactive Transparent Hover Slices --}}
                        @for ($i = 0; $i < $points; $i++)
                            @php
                                $sliceX = round($xLeft + $i * $xStep - ($xStep / 2), 1);
                            @endphp
                            <rect x="{{ $sliceX }}" y="{{ $yTop - 10 }}" width="{{ $xStep }}" height="{{ $yRange + 40 }}"
                                  fill="transparent" class="cursor-pointer"
                                  @mouseenter="hoverIndex = {{ $i }}; activeItem = items[{{ $i }}]"
                                  @mouseleave="hoverIndex = null; activeItem = null" />
                        @endfor
                    </svg>
                </div>

                {{-- Summary Cards (Real Data) --}}
                <div class="mt-8 grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3.5 sm:gap-4">
                    {{-- 1. Total Penerimaan --}}
                    <div class="rounded-2xl border border-emerald-100 dark:border-emerald-900/40 bg-gradient-to-br from-emerald-50/70 to-white dark:from-emerald-950/20 dark:to-neutral-800 p-4 shadow-sm transition hover:shadow-md">
                        <div class="flex items-center gap-2 text-emerald-600 dark:text-emerald-400">
                            <div class="flex h-7 w-7 items-center justify-center rounded-lg bg-emerald-100 dark:bg-emerald-900/50">
                                <i class="ti ti-arrow-down-left text-base"></i>
                            </div>
                            <span class="text-[11px] font-bold uppercase tracking-wider">Penerimaan</span>
                        </div>
                        <p class="mt-2.5 font-display text-lg sm:text-xl font-extrabold text-slate-900 dark:text-neutral-100"
                           title="Rp {{ number_format($stats['total_penerimaan'] ?? $stats['total_dana'], 0, ',', '.') }}">
                            {{ $formatRupiahCompact($stats['total_penerimaan'] ?? $stats['total_dana']) }}
                        </p>
                        <p class="mt-0.5 text-[11px] text-slate-500 dark:text-neutral-400">Total ZIS Masuk</p>
                    </div>

                    {{-- 2. Total Penyaluran --}}
                    <div class="rounded-2xl border border-amber-100 dark:border-amber-900/40 bg-gradient-to-br from-amber-50/70 to-white dark:from-amber-950/20 dark:to-neutral-800 p-4 shadow-sm transition hover:shadow-md">
                        <div class="flex items-center gap-2 text-amber-600 dark:text-amber-400">
                            <div class="flex h-7 w-7 items-center justify-center rounded-lg bg-amber-100 dark:bg-amber-900/50">
                                <i class="ti ti-arrow-up-right text-base"></i>
                            </div>
                            <span class="text-[11px] font-bold uppercase tracking-wider">Penyaluran</span>
                        </div>
                        <p class="mt-2.5 font-display text-lg sm:text-xl font-extrabold text-slate-900 dark:text-neutral-100"
                           title="Rp {{ number_format($stats['total_penyaluran'] ?? 0, 0, ',', '.') }}">
                            {{ $formatRupiahCompact($stats['total_penyaluran'] ?? 0) }}
                        </p>
                        <p class="mt-0.5 text-[11px] text-slate-500 dark:text-neutral-400">Tersalurkan ke Asnaf</p>
                    </div>

                    {{-- 3. Muzaki Aktif --}}
                    <div class="rounded-2xl border border-blue-100 dark:border-blue-900/40 bg-gradient-to-br from-blue-50/70 to-white dark:from-blue-950/20 dark:to-neutral-800 p-4 shadow-sm transition hover:shadow-md">
                        <div class="flex items-center gap-2 text-blue-600 dark:text-blue-400">
                            <div class="flex h-7 w-7 items-center justify-center rounded-lg bg-blue-100 dark:bg-blue-900/50">
                                <i class="ti ti-users text-base"></i>
                            </div>
                            <span class="text-[11px] font-bold uppercase tracking-wider">Muzaki Aktif</span>
                        </div>
                        <p class="mt-2.5 font-display text-lg sm:text-xl font-extrabold text-slate-900 dark:text-neutral-100">
                            {{ number_format($stats['total_muzaki']) }}
                        </p>
                        <p class="mt-0.5 text-[11px] text-slate-500 dark:text-neutral-400">Donatur Terdaftar</p>
                    </div>

                    {{-- 4. Mustahik Terbantu --}}
                    <div class="rounded-2xl border border-rose-100 dark:border-rose-900/40 bg-gradient-to-br from-rose-50/70 to-white dark:from-rose-950/20 dark:to-neutral-800 p-4 shadow-sm transition hover:shadow-md">
                        <div class="flex items-center gap-2 text-rose-600 dark:text-rose-400">
                            <div class="flex h-7 w-7 items-center justify-center rounded-lg bg-rose-100 dark:bg-rose-900/50">
                                <i class="ti ti-heart-handshake text-base"></i>
                            </div>
                            <span class="text-[11px] font-bold uppercase tracking-wider">Mustahik</span>
                        </div>
                        <p class="mt-2.5 font-display text-lg sm:text-xl font-extrabold text-slate-900 dark:text-neutral-100">
                            {{ number_format($stats['total_mustahik']) }}
                        </p>
                        <p class="mt-0.5 text-[11px] text-slate-500 dark:text-neutral-400">Penerima Manfaat</p>
                    </div>

                    {{-- 5. Program Aktif --}}
                    <div class="col-span-2 sm:col-span-1 rounded-2xl border border-violet-100 dark:border-violet-900/40 bg-gradient-to-br from-violet-50/70 to-white dark:from-violet-950/20 dark:to-neutral-800 p-4 shadow-sm transition hover:shadow-md">
                        <div class="flex items-center gap-2 text-violet-600 dark:text-violet-400">
                            <div class="flex h-7 w-7 items-center justify-center rounded-lg bg-violet-100 dark:bg-violet-900/50">
                                <i class="ti ti-category text-base"></i>
                            </div>
                            <span class="text-[11px] font-bold uppercase tracking-wider">Program</span>
                        </div>
                        <p class="mt-2.5 font-display text-lg sm:text-xl font-extrabold text-slate-900 dark:text-neutral-100">
                            {{ $stats['total_program'] }}
                        </p>
                        <p class="mt-0.5 text-[11px] text-slate-500 dark:text-neutral-400">Program Penyaluran</p>
                    </div>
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
                   class="group relative rounded-[2rem] overflow-hidden bg-teal-800 p-8 lg:p-10 text-white hover:shadow-lg hover:shadow-teal-900/30 transition-all reveal block focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-400 focus-visible:ring-offset-2" style="transition-delay:0.1s">
                    <div class="absolute inset-0 dot-pattern-dark opacity-50"></div>
                    <div class="relative">
                        <div class="w-14 h-14 mb-6 flex items-center justify-center rounded-2xl bg-white/15 backdrop-blur-sm">
                            <i class="ti ti-heart-handshake text-3xl text-white"></i>
                        </div>
                        <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/15 text-xs font-bold uppercase tracking-wider mb-4 text-teal-100">
                            Penerima Bantuan
                        </div>
                        <h3 class="font-display font-extrabold text-3xl mb-3">Saya Mustahik</h3>
                        <p class="text-teal-100 text-sm leading-relaxed mb-5">Ajukan permohonan bantuan khusus warga Kota Kediri melalui Portal Mustahik BAZNAS Kota Kediri. <strong>Khusus Ibnu Sabil (musafir)</strong> yang sedang berada di Kota Kediri dilayani langsung melalui WhatsApp resmi kami.</p>
                        <div class="flex flex-wrap gap-2 mb-8">
                            @foreach(['Fakir', 'Miskin', 'Muallaf', 'Gharim', 'Fi Sabilillah'] as $asnaf)
                            <span class="px-3 py-1 rounded-full bg-white/10 text-xs font-semibold text-teal-100">{{ $asnaf }}</span>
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
            @php
                $progCount = $programs->count();
                $progGridClass = match (true) {
                    $progCount === 1 => 'max-w-md mx-auto',
                    $progCount === 2 => 'sm:grid-cols-2 max-w-4xl mx-auto',
                    $progCount % 4 === 0 || $progCount >= 7 => 'sm:grid-cols-2 lg:grid-cols-4',
                    default => 'sm:grid-cols-2 lg:grid-cols-3',
                };
            @endphp
            <div class="grid {{ $progGridClass }} gap-6">
                @foreach($programs as $i => $program)
                <a href="{{ route('landing.program.show', $program->slug) }}"
                   class="reveal bg-white dark:bg-neutral-900 rounded-2xl border border-slate-200 dark:border-neutral-700 hover:border-emerald-300 hover:shadow-lg transition-all overflow-hidden group flex flex-col"
                   style="transition-delay:{{ $i * 0.07 }}s">
                    @if($program->gambar_url)
                        <div class="relative h-44 w-full overflow-hidden bg-slate-100 dark:bg-neutral-800">
                            <img src="{{ $program->gambar_url }}" alt="{{ $program->nama }}"
                                 class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                            @if($program->video_path || $program->video_url)
                                <span class="absolute top-3 right-3 inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-slate-900/75 text-white text-[11px] font-bold backdrop-blur-sm">
                                    <i class="ti ti-player-play text-xs"></i> Video
                                </span>
                            @endif
                        </div>
                    @endif
                    <div class="p-6 flex-1 flex flex-col">
                        @if(!$program->gambar_url)
                            <div class="flex items-center justify-between mb-4">
                                <div class="w-10 h-10 flex items-center justify-center rounded-xl bg-emerald-50 dark:bg-emerald-900/30 group-hover:bg-emerald-100 transition-colors">
                                    <i class="ti ti-file-text text-xl text-emerald-600 dark:text-emerald-400"></i>
                                </div>
                                @if($program->video_path || $program->video_url)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-blue-50 dark:bg-blue-900/40 text-blue-700 dark:text-blue-300 text-[11px] font-bold">
                                        <i class="ti ti-player-play text-xs"></i> Video
                                    </span>
                                @endif
                            </div>
                        @endif
                        <h3 class="font-bold text-slate-900 dark:text-neutral-100 text-base mb-2 group-hover:text-emerald-700 dark:group-hover:text-emerald-400 transition-colors">{{ $program->nama }}</h3>
                        @if($program->deskripsi)
                        <p class="text-slate-500 dark:text-neutral-400 text-sm leading-relaxed line-clamp-3">{{ $program->deskripsi }}</p>
                        @endif
                        <div class="mt-auto pt-4 border-t border-slate-100 dark:border-neutral-800 mt-4">
                            <span class="text-emerald-600 dark:text-emerald-400 group-hover:text-emerald-700 text-xs font-semibold flex items-center gap-1 transition-all group-hover:gap-2">
                                Lihat Detail &amp; Dokumentasi
                                <i class="ti ti-arrow-right text-sm"></i>
                            </span>
                        </div>
                    </div>
                </a>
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
