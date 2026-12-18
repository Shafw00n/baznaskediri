<x-landing-layout
    :title="$program->nama . ' | Program BAZNAS Kota Kediri'"
    :metaDescription="$program->deskripsi ?: 'Informasi lengkap program unggulan BAZNAS Kota Kediri.'"
    :settings="$settings"
>

    {{-- ═══════════════════════════════════════════════════════════════
         HERO — DETAIL PROGRAM UNGGULAN
    ═══════════════════════════════════════════════════════════════ --}}
    <section class="relative bg-gradient-to-br from-emerald-950 via-emerald-900 to-emerald-700 overflow-hidden py-10 sm:py-12">
        <div class="absolute inset-0 dot-pattern-dark opacity-60"></div>
        <div class="relative max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
            <nav class="flex items-center gap-2 text-xs text-emerald-200 mb-5">
                <a href="{{ route('landing') }}" class="hover:text-white transition">Beranda</a>
                <i class="ti ti-chevron-right text-xs"></i>
                <span>Program Unggulan</span>
                <i class="ti ti-chevron-right text-xs"></i>
                <span class="text-amber-300 font-semibold">{{ $program->nama }}</span>
            </nav>

            <div class="inline-flex items-center gap-1.5 px-3.5 py-1 rounded-full bg-emerald-500/20 border border-emerald-400/30 text-emerald-200 text-xs font-bold uppercase tracking-wider mb-4">
                <i class="ti ti-sparkles text-sm text-amber-300"></i> Program Unggulan BAZNAS Kota Kediri
            </div>

            <h1 class="font-display font-extrabold text-3xl sm:text-4xl lg:text-5xl text-white leading-tight">
                {{ $program->nama }}
            </h1>

            @if($program->deskripsi)
                <p class="mt-4 text-emerald-100 text-base sm:text-lg leading-relaxed max-w-3xl">
                    {{ $program->deskripsi }}
                </p>
            @endif
        </div>
    </section>

    {{-- ═══════════════════════════════════════════════════════════════
         KONTEN DETAIL: FOTO, VIDEO & INFORMASI LEBIH LANJUT
    ═══════════════════════════════════════════════════════════════ --}}
    <section class="py-14 bg-slate-50 dark:bg-neutral-900/60">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-10">

            {{-- Media Sajian (Foto / Video) --}}
            @if($program->hasMedia())
                <div class="grid gap-6 {{ ($program->gambar_url && ($program->video_file_url || $program->video_url)) ? 'lg:grid-cols-2' : 'grid-cols-1' }}">
                    @if($program->gambar_url)
                        <div class="bg-white dark:bg-neutral-900 rounded-3xl border border-slate-200 dark:border-neutral-800 shadow-sm overflow-hidden">
                            <div class="px-5 py-3 border-b border-slate-100 dark:border-neutral-800 flex items-center gap-2 text-xs font-bold text-slate-700 dark:text-neutral-300 uppercase tracking-wider">
                                <i class="ti ti-photo text-base text-emerald-600"></i> Galeri / Poster Program
                            </div>
                            <div class="bg-slate-100 dark:bg-neutral-950">
                                <img src="{{ $program->gambar_url }}" alt="{{ $program->nama }}"
                                     class="w-full max-h-[420px] object-cover">
                            </div>
                        </div>
                    @endif

                    @if($program->video_file_url || $program->video_url)
                        <div class="bg-white dark:bg-neutral-900 rounded-3xl border border-slate-200 dark:border-neutral-800 shadow-sm overflow-hidden flex flex-col">
                            <div class="px-5 py-3 border-b border-slate-100 dark:border-neutral-800 flex items-center gap-2 text-xs font-bold text-slate-700 dark:text-neutral-300 uppercase tracking-wider">
                                <i class="ti ti-video text-base text-blue-600"></i> Video Dokumentasi Program
                            </div>
                            <div class="p-4 flex-1 flex items-center justify-center bg-slate-950">
                                @if($program->video_file_url)
                                    <video controls preload="metadata" class="w-full max-h-[390px] rounded-xl">
                                        <source src="{{ $program->video_file_url }}">
                                        Browser Anda tidak mendukung pemutar video HTML5.
                                    </video>
                                @elseif($program->youtube_embed_url)
                                    <div class="w-full aspect-video rounded-xl overflow-hidden">
                                        <iframe src="{{ $program->youtube_embed_url }}"
                                                title="Video {{ $program->nama }}"
                                                class="w-full h-full"
                                                frameborder="0"
                                                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                                                allowfullscreen></iframe>
                                    </div>
                                @elseif($program->video_url)
                                    <a href="{{ $program->video_url }}" target="_blank" rel="noopener noreferrer"
                                       class="inline-flex items-center gap-2 px-6 py-3 rounded-2xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-sm">
                                        <i class="ti ti-external-link text-lg"></i> Tonton Video Program
                                    </a>
                                @endif
                            </div>
                        </div>
                    @endif
                </div>
            @endif

            {{-- Informasi Lebih Lanjut & Statistik --}}
            <div class="grid lg:grid-cols-3 gap-8 items-start">
                <div class="lg:col-span-2 bg-white dark:bg-neutral-900 rounded-3xl border border-slate-200 dark:border-neutral-800 shadow-sm p-6 sm:p-8 space-y-5">
                    <div class="flex items-center gap-3 pb-4 border-b border-slate-100 dark:border-neutral-800">
                        <div class="w-10 h-10 rounded-xl bg-emerald-100 dark:bg-emerald-900/40 flex items-center justify-center text-emerald-700 dark:text-emerald-400">
                            <i class="ti ti-info-circle text-xl"></i>
                        </div>
                        <div>
                            <h2 class="font-display font-bold text-xl text-slate-900 dark:text-white">Informasi Lengkap Program</h2>
                            <p class="text-xs text-slate-500 dark:text-neutral-400">Detail pelaksanaan &amp; manfaat program {{ $program->nama }}</p>
                        </div>
                    </div>

                    <div class="text-slate-700 dark:text-neutral-300 text-sm sm:text-base leading-relaxed space-y-4">
                        @if($program->ketentuan || $program->persyaratan)
                            <div class="grid sm:grid-cols-2 gap-4">
                                @if($program->ketentuan)
                                    <div class="p-4 rounded-2xl bg-emerald-50/70 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-900/50">
                                        <h3 class="font-display font-bold text-sm text-emerald-900 dark:text-emerald-300 mb-2 flex items-center gap-1.5">
                                            <i class="ti ti-shield-check text-base"></i> Ketentuan Penerima
                                        </h3>
                                        <div class="text-xs sm:text-sm whitespace-pre-line leading-relaxed">{{ $program->ketentuan }}</div>
                                    </div>
                                @endif
                                @if($program->persyaratan)
                                    <div class="p-4 rounded-2xl bg-slate-50 dark:bg-neutral-800/70 border border-slate-200 dark:border-neutral-700">
                                        <h3 class="font-display font-bold text-sm text-slate-900 dark:text-white mb-2 flex items-center gap-1.5">
                                            <i class="ti ti-checklist text-base text-emerald-600"></i> Persyaratan Berkas
                                        </h3>
                                        <div class="text-xs sm:text-sm whitespace-pre-line leading-relaxed">{{ $program->persyaratan }}</div>
                                    </div>
                                @endif
                            </div>
                        @elseif($program->informasi_lengkap)
                            <div class="whitespace-pre-line">{{ $program->informasi_lengkap }}</div>
                        @elseif($program->deskripsi)
                            <p>{{ $program->deskripsi }}</p>
                        @else
                            <p class="text-slate-500 italic">Informasi detail program ini akan segera dilengkapi oleh pengelola BAZNAS Kota Kediri.</p>
                        @endif

                        @if($program->is_recurring && $program->nominal_referensi)
                            <div class="p-4 rounded-2xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800 text-xs sm:text-sm text-amber-900 dark:text-amber-300">
                                <strong>Program Berkelanjutan:</strong> Bantuan disalurkan rutin setiap bulan sebesar
                                <strong>Rp {{ number_format((float) $program->nominal_referensi, 0, ',', '.') }}/bulan</strong> sampai mustahik wafat (dikecualikan dari batasan 1 permohonan per tahun).
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Sidebar Ringkasan & Aksi --}}
                <div class="space-y-5">
                    <div class="bg-white dark:bg-neutral-900 rounded-3xl border border-emerald-200 dark:border-emerald-900/50 shadow-sm p-6 space-y-4">
                        <h3 class="font-display font-bold text-base text-slate-900 dark:text-white">Capaian Program</h3>
                        <div class="grid grid-cols-2 gap-3">
                            <div class="p-3.5 rounded-2xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-100 dark:border-emerald-900/40">
                                <span class="text-[11px] font-semibold text-emerald-700 dark:text-emerald-400 block">Penerima Manfaat</span>
                                <span class="font-display font-extrabold text-xl text-slate-900 dark:text-white mt-1 block">
                                    {{ number_format($jumlahPenerima) }}
                                </span>
                            </div>
                            <div class="p-3.5 rounded-2xl bg-amber-50 dark:bg-amber-950/30 border border-amber-100 dark:border-amber-900/40">
                                <span class="text-[11px] font-semibold text-amber-700 dark:text-amber-400 block">Dana Tersalurkan</span>
                                <span class="font-display font-extrabold text-base text-slate-900 dark:text-white mt-1 block">
                                    Rp {{ number_format($totalPenyaluranProgram, 0, ',', '.') }}
                                </span>
                            </div>
                        </div>

                        <div class="pt-3 border-t border-slate-100 dark:border-neutral-800 space-y-2.5">
                            <a href="{{ route('public.permohonan.create', ['program_id' => $program->id]) }}"
                               class="w-full py-3 px-4 rounded-2xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-sm inline-flex items-center justify-center gap-2 shadow-md transition-all">
                                <i class="ti ti-file-plus text-lg"></i> Ajukan Bantuan Program Ini
                            </a>
                            <a href="{{ route('landing.mustahik') }}"
                               class="w-full py-2.5 px-4 rounded-2xl border border-slate-200 dark:border-neutral-700 hover:border-emerald-400 text-slate-700 dark:text-neutral-300 font-semibold text-xs inline-flex items-center justify-center gap-2 transition-all">
                                <i class="ti ti-list-check text-base"></i> Lihat Syarat &amp; Alur Mustahik
                            </a>
                            <a href="{{ route('landing') }}"
                               class="w-full py-2 text-center text-xs text-slate-500 hover:text-emerald-600 block">
                                &larr; Kembali ke Beranda
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Program Lainnya --}}
            @if($otherPrograms->count() > 0)
                <div class="pt-6 border-t border-slate-200 dark:border-neutral-800">
                    <h3 class="font-display font-bold text-xl text-slate-900 dark:text-white mb-5">Program Unggulan Lainnya</h3>
                    <div class="grid sm:grid-cols-3 gap-5">
                        @foreach($otherPrograms as $other)
                            <a href="{{ route('landing.program.show', $other->slug) }}"
                               class="bg-white dark:bg-neutral-900 rounded-2xl border border-slate-200 dark:border-neutral-800 hover:border-emerald-300 hover:shadow-md transition-all p-5 block group">
                                <h4 class="font-bold text-sm text-slate-900 dark:text-white group-hover:text-emerald-700">{{ $other->nama }}</h4>
                                @if($other->deskripsi)
                                    <p class="text-xs text-slate-500 dark:text-neutral-400 mt-1.5 line-clamp-2">{{ $other->deskripsi }}</p>
                                @endif
                                <span class="mt-3 text-xs font-semibold text-emerald-600 inline-flex items-center gap-1">
                                    Lihat Detail <i class="ti ti-arrow-right text-xs"></i>
                                </span>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </section>

</x-landing-layout>
