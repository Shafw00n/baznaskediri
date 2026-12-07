<x-landing-layout
    title="Mustahik - Ajukan Bantuan | BAZNAS Kota Kediri"
    metaDescription="Ajukan permohonan bantuan ZIS kepada BAZNAS Kota Kediri. Kami siap membantu masyarakat yang membutuhkan melalui berbagai program bantuan."
    :settings="$settings"
>

    {{-- ═══════════════════════════════════════════════════════════════
         HERO — MUSTAHIK
    ═══════════════════════════════════════════════════════════════ --}}
    <section class="relative min-h-[100dvh] flex items-center pb-40 lg:pb-48 bg-gradient-to-br from-emerald-950 via-emerald-900 to-emerald-700 overflow-hidden">
        <div class="absolute inset-0 dot-pattern-dark opacity-60"></div>

        <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-20 lg:py-28">
            <div class="grid lg:grid-cols-2 gap-12 items-center">
                <div class="text-white space-y-6 reveal">
                    <div class="inline-flex items-center px-4 py-1.5 rounded-full bg-emerald-600/40 border border-emerald-500/40 text-emerald-200 text-xs font-bold uppercase tracking-widest">
                        Halaman Mustahik - Penerima Bantuan
                    </div>
                    <h1 class="font-display font-extrabold text-4xl lg:text-5xl leading-tight">
                        {{ $settings['mustahik_hero_title'] ?? 'Ajukan Permohonan Bantuan ZIS' }}
                    </h1>
                    <p class="text-emerald-100 text-lg leading-relaxed">
                        {{ $settings['mustahik_hero_sub'] ?? '' }}
                    </p>
                    <div class="flex flex-wrap gap-4 pt-2">
                        <a href="{{ route('public.registrasi.pilih') }}"
                           class="inline-flex items-center gap-2 px-6 py-3.5 bg-white text-emerald-800 font-bold rounded-2xl shadow-lg transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-300 focus-visible:ring-offset-2 focus-visible:ring-offset-emerald-950">
                            <i class="ti ti-file-text text-xl"></i>
                            Daftar Mustahik
                        </a>
                        @if(!empty($settings['contact_whatsapp']))
                        <a href="https://wa.me/{{ $settings['contact_whatsapp'] }}" target="_blank"
                           class="inline-flex items-center gap-2 px-6 py-3.5 bg-white/10 hover:bg-white/20 backdrop-blur-sm text-white font-semibold rounded-2xl border border-white/20 transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-emerald-950">
                            <i class="ti ti-brand-whatsapp text-xl"></i>
                            Tanya via WhatsApp
                        </a>
                        @endif
                    </div>
                </div>

                {{-- Cek status pendaftaran widget --}}
                <div class="reveal" style="transition-delay:0.15s">
                    {{-- TODO: ganti dengan foto asli penyaluran bantuan BAZNAS Kota Kediri (1600x900) --}}
                    <img src="{{ str_starts_with($settings['mustahik_photo'] ?? '', 'http') ? $settings['mustahik_photo'] : asset($settings['mustahik_photo'] ?? 'https://picsum.photos/seed/baznas-mustahik/800/600') }}" alt="Penyaluran bantuan BAZNAS Kota Kediri kepada mustahik" width="800" height="600" loading="lazy" class="w-full h-44 object-cover rounded-3xl border border-white/20 mb-6 shadow-lg">
                    <div class="bg-white/10 backdrop-blur-md rounded-3xl border border-white/20 p-8">
                        <h3 class="text-white font-bold text-lg mb-5 flex items-center gap-2">
                            <i class="ti ti-search text-xl text-emerald-300"></i>
                            Cek Status Pendaftaran
                        </h3>
                        <form action="{{ route('public.registrasi.track', ['kode' => '__REF__']) }}" method="GET"
                              onsubmit="this.action = this.action.replace('__REF__', document.getElementById('refnum').value); return true;"
                              class="space-y-4">
                            <div>
                                <label class="block text-emerald-100 text-xs font-semibold uppercase tracking-wider mb-2">Kode Pendaftaran</label>
                                <input id="refnum" type="text" placeholder="Contoh: REG-20260815-XXXXXXXX"
                                       class="w-full px-4 py-3 bg-white/15 backdrop-blur-sm border border-white/30 focus:border-white/60 rounded-xl text-white placeholder-emerald-200/60 text-sm font-mono outline-none transition-all focus:ring-2 focus:ring-white/20">
                            </div>
                            <button type="submit"
                                    class="w-full py-3 bg-white text-emerald-800 font-bold text-sm rounded-xl hover:bg-emerald-50 transition-all">
                                Cek Status
                            </button>
                        </form>
                        <div class="mt-4 pt-4 border-t border-white/15">
                            <p class="text-emerald-200 text-xs">Kode pendaftaran dikirimkan ke email/WhatsApp Anda saat mendaftar.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ═══════════════════════════════════════════════════════════════
         8 ASNAF
    ═══════════════════════════════════════════════════════════════ --}}
    <section class="py-20 bg-white dark:bg-neutral-900">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-14 reveal">
                <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-100 dark:bg-emerald-900/40 text-emerald-700 dark:text-emerald-300 text-xs font-bold uppercase tracking-wider mb-4">8 Asnaf</span>
                <h2 class="font-display font-extrabold text-3xl lg:text-4xl text-slate-900 dark:text-neutral-100">Siapa yang Berhak Menerima?</h2>
                <p class="mt-3 text-slate-500 dark:text-neutral-400 text-base max-w-2xl mx-auto">Berdasarkan QS. At-Taubah: 60, ada 8 golongan yang berhak menerima zakat (asnaf)</p>
            </div>

            @php
                $asnaf = [
                    ['name' => 'Fakir', 'arabic' => 'الفقراء', 'desc' => 'Orang yang hampir tidak memiliki harta dan tidak mampu memenuhi kebutuhan pokoknya.', 'color' => 'rose'],
                    ['name' => 'Miskin', 'arabic' => 'المساكين', 'desc' => 'Orang yang memiliki harta namun tidak mencukupi separuh kebutuhan pokoknya.', 'color' => 'orange'],
                    ['name' => 'Amil', 'arabic' => 'العاملين', 'desc' => 'Orang yang bertugas mengumpulkan dan mendistribusikan zakat.', 'color' => 'amber'],
                    ['name' => 'Muallaf', 'arabic' => 'المؤلفة', 'desc' => 'Orang yang baru masuk Islam dan membutuhkan dukungan untuk memperkuat keimanannya.', 'color' => 'lime'],
                    ['name' => 'Riqab', 'arabic' => 'الرقاب', 'desc' => 'Memerdekakan budak atau korban perbudakan modern (trafficking, eksploitasi).', 'color' => 'emerald'],
                    ['name' => 'Gharim', 'arabic' => 'الغارمين', 'desc' => 'Orang yang berhutang untuk keperluan yang dibolehkan syariat dan tidak mampu membayarnya.', 'color' => 'cyan'],
                    ['name' => 'Fi Sabilillah', 'arabic' => 'في سبيل الله', 'desc' => 'Orang yang berjuang di jalan Allah. Termasuk pendidikan, dakwah, dan kegiatan sosial.', 'color' => 'blue'],
                    ['name' => 'Ibnu Sabil', 'arabic' => 'ابن السبيل', 'desc' => 'Musafir atau orang yang sedang dalam perjalanan yang kehabisan bekal dan membutuhkan pertolongan.', 'color' => 'violet'],
                ];
                $aCls = [
                    'rose'     => 'bg-slate-50 dark:bg-neutral-900 hover:bg-rose-50 dark:hover:bg-rose-900/40 hover:border-rose-200 dark:hover:border-rose-800 text-rose-600 dark:text-rose-400',
                    'orange'   => 'bg-slate-50 dark:bg-neutral-900 hover:bg-orange-50 dark:hover:bg-orange-900/40 hover:border-orange-200 dark:hover:border-orange-800 text-orange-600 dark:text-orange-400',
                    'amber'    => 'bg-slate-50 dark:bg-neutral-900 hover:bg-amber-50 dark:hover:bg-amber-900/40 hover:border-amber-200 dark:hover:border-amber-800 text-amber-600 dark:text-amber-400',
                    'lime'     => 'bg-slate-50 dark:bg-neutral-900 hover:bg-lime-50 dark:hover:bg-lime-900/40 hover:border-lime-200 dark:hover:border-lime-800 text-lime-600 dark:text-lime-400',
                    'emerald'  => 'bg-slate-50 dark:bg-neutral-900 hover:bg-emerald-50 dark:hover:bg-emerald-900/40 hover:border-emerald-200 dark:hover:border-emerald-800 text-emerald-600 dark:text-emerald-400',
                    'cyan'     => 'bg-slate-50 dark:bg-neutral-900 hover:bg-cyan-50 dark:hover:bg-cyan-900/40 hover:border-cyan-200 dark:hover:border-cyan-800 text-cyan-600 dark:text-cyan-400',
                    'blue'     => 'bg-slate-50 dark:bg-neutral-900 hover:bg-blue-50 dark:hover:bg-blue-900/40 hover:border-blue-200 dark:hover:border-blue-800 text-blue-600 dark:text-blue-400',
                    'violet'   => 'bg-slate-50 dark:bg-neutral-900 hover:bg-violet-50 dark:hover:bg-violet-900/40 hover:border-violet-200 dark:hover:border-violet-800 text-violet-600 dark:text-violet-400',
                ];
            @endphp

            <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-5">
                @foreach($asnaf as $i => $item)
                <div class="reveal {{ $aCls[$item['color']] }} rounded-2xl border border-slate-200 dark:border-neutral-700 p-5 transition-all group" style="transition-delay:{{ $i * 0.06 }}s">
                    <div class="flex items-center justify-between mb-3">
                        <span class="{{ $aCls[$item['color']] }} font-display font-bold text-lg">{{ $item['name'] }}</span>
                        <span class="text-slate-400 dark:text-neutral-500 text-xs font-medium arabic-text">{{ $item['arabic'] }}</span>
                    </div>
                    <p class="text-slate-500 dark:text-neutral-400 text-xs leading-relaxed">{{ $item['desc'] }}</p>
                </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ═══════════════════════════════════════════════════════════════
         SYARAT PENGAJUAN
    ═══════════════════════════════════════════════════════════════ --}}
    <section class="py-20 bg-slate-50 dark:bg-neutral-900/60">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid lg:grid-cols-2 gap-12">
                {{-- Syarat --}}
                <div class="reveal">
                    <h2 class="font-display font-extrabold text-2xl lg:text-3xl text-slate-900 dark:text-neutral-100 mb-6">Syarat Pengajuan Bantuan</h2>
                    @if(!empty($settings['mustahik_syarat']))
                    <ul class="space-y-3">
                        @foreach(array_filter(explode("\n", $settings['mustahik_syarat'])) as $syarat)
                        <li class="flex items-start gap-3">
                            <span class="w-5 h-5 flex items-center justify-center rounded-full bg-emerald-100 dark:bg-emerald-900/40 shrink-0 mt-0.5">
                                <i class="ti ti-check text-sm text-emerald-600 dark:text-emerald-400"></i>
                            </span>
                            <span class="text-slate-700 dark:text-neutral-300 text-sm leading-relaxed">{{ trim($syarat) }}</span>
                        </li>
                        @endforeach
                    </ul>
                    @endif
                </div>

                {{-- Dokumen --}}
                <div class="reveal" style="transition-delay:0.1s">
                    <h2 class="font-display font-extrabold text-2xl lg:text-3xl text-slate-900 dark:text-neutral-100 mb-6">Dokumen yang Diperlukan</h2>
                    @if(!empty($settings['mustahik_dokumen']))
                    <ul class="space-y-3">
                        @foreach(array_filter(explode("\n", $settings['mustahik_dokumen'])) as $dok)
                        <li class="flex items-start gap-3">
                            <span class="w-5 h-5 flex items-center justify-center rounded-full bg-blue-100 dark:bg-blue-900/40 shrink-0 mt-0.5">
                                <i class="ti ti-file-text text-sm text-blue-600 dark:text-blue-400"></i>
                            </span>
                            <span class="text-slate-700 dark:text-neutral-300 text-sm leading-relaxed">{{ trim($dok) }}</span>
                        </li>
                        @endforeach
                    </ul>
                    @endif
                </div>
            </div>
        </div>
    </section>

    {{-- ═══════════════════════════════════════════════════════════════
         LANGKAH PENGAJUAN — STEP BY STEP
    ═══════════════════════════════════════════════════════════════ --}}
    <section class="py-20 bg-white dark:bg-neutral-900">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-14 reveal">
                <h2 class="font-display font-extrabold text-3xl lg:text-4xl text-slate-900 dark:text-neutral-100">Cara Mengajukan Bantuan</h2>
                <p class="mt-3 text-slate-500 dark:text-neutral-400 text-base max-w-xl mx-auto">Ikuti langkah berikut untuk mengajukan permohonan bantuan</p>
            </div>

            @php
                $steps = [
                    ['num' => '01', 'title' => 'Siapkan Dokumen', 'desc' => 'Siapkan semua dokumen yang diperlukan: KTP, KK, SKTM dari Kelurahan, dan surat permohonan.', 'icon' => 'file-text', 'color' => 'teal'],
                    ['num' => '02', 'title' => 'Isi Form Online', 'desc' => 'Isi formulir permohonan secara online atau datang langsung ke kantor BAZNAS Kota Kediri.', 'icon' => 'clipboard-text', 'color' => 'blue'],
                    ['num' => '03', 'title' => 'Upload Dokumen', 'desc' => 'Upload scan atau foto dokumen pendukung yang jelas dan terbaca melalui form online.', 'icon' => 'upload', 'color' => 'violet'],
                    ['num' => '04', 'title' => 'Verifikasi Tim', 'desc' => 'Tim BAZNAS akan melakukan verifikasi dan mungkin kunjungan lapangan untuk validasi data.', 'icon' => 'shield-check', 'color' => 'emerald'],
                ];
                $sCls = [
                    'teal'    => 'bg-teal-600 shadow-teal-600/25',
                    'blue'    => 'bg-blue-600 shadow-blue-600/25',
                    'violet'  => 'bg-violet-600 shadow-violet-600/25',
                    'emerald' => 'bg-emerald-600 shadow-emerald-600/25',
                ];
            @endphp

            <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-6">
                @foreach($steps as $i => $step)
                <div class="reveal text-center" style="transition-delay:{{ $i * 0.1 }}s">
                    <div class="relative mx-auto w-16 h-16 mb-5 flex items-center justify-center rounded-2xl {{ $sCls[$step['color']] }} text-white shadow-lg">
                        <i class="ti ti-{{ $step['icon'] }} text-3xl"></i>
                        <span class="absolute -top-2 -right-2 w-6 h-6 rounded-full bg-slate-800 text-white text-[10px] font-extrabold flex items-center justify-center">{{ $step['num'] }}</span>
                    </div>
                    <h3 class="font-bold text-slate-900 dark:text-neutral-100 text-base mb-2">{{ $step['title'] }}</h3>
                    <p class="text-slate-500 dark:text-neutral-400 text-sm leading-relaxed">{{ $step['desc'] }}</p>
                </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ═══════════════════════════════════════════════════════════════
         PROGRAM TERSEDIA
    ═══════════════════════════════════════════════════════════════ --}}
    @if($programs->count() > 0)
    <section class="py-20 bg-emerald-50 dark:bg-emerald-950/60">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-14 reveal">
                <h2 class="font-display font-extrabold text-3xl lg:text-4xl text-slate-900 dark:text-neutral-100">Program Bantuan Tersedia</h2>
                <p class="mt-3 text-slate-600 dark:text-neutral-400 text-base max-w-xl mx-auto">Pilih program bantuan yang sesuai dengan kebutuhan Anda</p>
            </div>
            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($programs as $i => $program)
                <div class="reveal bg-white dark:bg-neutral-900 rounded-2xl border border-emerald-200 dark:border-emerald-800 hover:border-emerald-400 hover:shadow-lg transition-all p-6 group" style="transition-delay:{{ $i * 0.07 }}s">
                    <div class="w-10 h-10 mb-4 flex items-center justify-center rounded-xl bg-emerald-100 dark:bg-emerald-900/40 group-hover:bg-emerald-200 transition-colors">
                        <i class="ti ti-heart-handshake text-xl text-emerald-700 dark:text-emerald-400"></i>
                    </div>
                    <h3 class="font-bold text-slate-900 dark:text-neutral-100 text-base mb-2">{{ $program->nama }}</h3>
                    @if($program->deskripsi)
                    <p class="text-slate-500 dark:text-neutral-400 text-sm leading-relaxed line-clamp-3 mb-4">{{ $program->deskripsi }}</p>
                    @endif
                    <a href="{{ route('public.registrasi.pilih') }}"
                       class="inline-flex items-center gap-1.5 text-emerald-700 dark:text-emerald-400 hover:text-emerald-800 text-xs font-semibold transition-all group-hover:gap-2">
                        Daftar untuk Program Ini
                        <i class="ti ti-arrow-right text-sm"></i>
                    </a>
                </div>
                @endforeach
            </div>
        </div>
    </section>
    @endif

    {{-- CTA Akhir --}}
    <section class="py-16 bg-emerald-900 relative overflow-hidden">
        <div class="absolute inset-0 dot-pattern-dark opacity-50"></div>
        <div class="relative max-w-3xl mx-auto px-4 text-center reveal">
            <h2 class="font-display font-extrabold text-3xl text-white mb-4">Siap Mendaftar Mustahik?</h2>
            <p class="text-emerald-200 mb-8 leading-relaxed">Jangan ragu untuk menghubungi kami. Tim BAZNAS Kota Kediri siap membantu Anda melalui proses pendaftaran.</p>
            <div class="flex flex-wrap justify-center gap-4">
                <a href="{{ route('public.registrasi.pilih') }}"
                   class="px-7 py-3.5 bg-white text-emerald-800 font-bold text-sm rounded-2xl hover:bg-emerald-50 transition-all shadow-lg hover:shadow-xl">
                    Daftar Sekarang
                </a>
                @if(!empty($settings['contact_whatsapp']))
                <a href="https://wa.me/{{ $settings['contact_whatsapp'] }}" target="_blank"
                   class="px-7 py-3.5 bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-sm rounded-2xl transition-all shadow-lg hover:shadow-xl border border-emerald-500 flex items-center gap-2">
                    <i class="ti ti-brand-whatsapp text-base"></i>
                    Hubungi WhatsApp
                </a>
                @endif
                <a href="{{ route('landing') }}"
                   class="px-7 py-3.5 bg-white/10 hover:bg-white/20 text-white font-semibold text-sm rounded-2xl transition-all border border-white/20">
                    Kembali ke Beranda
                </a>
            </div>
        </div>
    </section>

</x-landing-layout>
