<x-landing-layout
    title="Mustahik - Ajukan Bantuan | BAZNAS Kota Kediri"
    metaDescription="Ajukan permohonan bantuan ZIS kepada BAZNAS Kota Kediri. Kami siap membantu masyarakat yang membutuhkan melalui berbagai program bantuan."
    :settings="$settings"
>

    {{-- ═══════════════════════════════════════════════════════════════
         HERO — MUSTAHIK
    ═══════════════════════════════════════════════════════════════ --}}
    <section class="relative bg-gradient-to-br from-amber-900 via-amber-800 to-amber-600 overflow-hidden">
        <div class="absolute inset-0 dot-pattern-dark opacity-60"></div>

        <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-20 lg:py-28">
            <div class="grid lg:grid-cols-2 gap-12 items-center">
                <div class="text-white space-y-6 reveal">
                    <div class="inline-flex items-center px-4 py-1.5 rounded-full bg-amber-600/40 border border-amber-500/40 text-amber-200 text-xs font-bold uppercase tracking-widest">
                        Halaman Mustahik - Penerima Bantuan
                    </div>
                    <h1 class="font-display font-extrabold text-4xl lg:text-5xl leading-tight">
                        {{ $settings['mustahik_hero_title'] ?? 'Ajukan Permohonan Bantuan ZIS' }}
                    </h1>
                    <p class="text-amber-100 text-lg leading-relaxed">
                        {{ $settings['mustahik_hero_sub'] ?? '' }}
                    </p>
                    <div class="flex flex-wrap gap-4 pt-2">
                        <a href="{{ route('public.permohonan.create') }}"
                           class="inline-flex items-center gap-2 px-6 py-3.5 bg-white text-amber-800 font-bold rounded-2xl shadow-lg transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-300 focus-visible:ring-offset-2 focus-visible:ring-offset-amber-950">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                            </svg>
                            Ajukan Permohonan
                        </a>
                        @if(!empty($settings['contact_whatsapp']))
                        <a href="https://wa.me/{{ $settings['contact_whatsapp'] }}" target="_blank"
                           class="inline-flex items-center gap-2 px-6 py-3.5 bg-white/10 hover:bg-white/20 backdrop-blur-sm text-white font-semibold rounded-2xl border border-white/20 transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-amber-950">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
                            </svg>
                            Tanya via WhatsApp
                        </a>
                        @endif
                    </div>
                </div>

                {{-- Cek status permohonan widget --}}
                <div class="reveal" style="transition-delay:0.15s">
                    <div class="bg-white/10 backdrop-blur-md rounded-3xl border border-white/20 p-8">
                        <h3 class="text-white font-bold text-lg mb-5 flex items-center gap-2">
                            <svg class="w-5 h-5 text-amber-300" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                            </svg>
                            Cek Status Permohonan
                        </h3>
                        <form action="{{ route('public.permohonan.track', ['reference_number' => '__REF__']) }}" method="GET"
                              onsubmit="this.action = this.action.replace('__REF__', document.getElementById('refnum').value); return true;"
                              class="space-y-4">
                            <div>
                                <label class="block text-amber-100 text-xs font-semibold uppercase tracking-wider mb-2">Nomor Referensi</label>
                                <input id="refnum" type="text" placeholder="Contoh: PRQ-20260815-001"
                                       class="w-full px-4 py-3 bg-white/15 backdrop-blur-sm border border-white/30 focus:border-white/60 rounded-xl text-white placeholder-amber-200/60 text-sm font-mono outline-none transition-all focus:ring-2 focus:ring-white/20">
                            </div>
                            <button type="submit"
                                    class="w-full py-3 bg-white text-amber-800 font-bold text-sm rounded-xl hover:bg-amber-50 transition-all">
                                Cek Status
                            </button>
                        </form>
                        <div class="mt-4 pt-4 border-t border-white/15">
                            <p class="text-amber-200 text-xs">Nomor referensi dikirimkan ke email/WhatsApp Anda saat mengajukan permohonan.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ═══════════════════════════════════════════════════════════════
         8 ASNAF
    ═══════════════════════════════════════════════════════════════ --}}
    <section class="py-20 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-14 reveal">
                <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-amber-100 text-amber-700 text-xs font-bold uppercase tracking-wider mb-4">8 Asnaf</span>
                <h2 class="font-display font-extrabold text-3xl lg:text-4xl text-slate-900">Siapa yang Berhak Menerima?</h2>
                <p class="mt-3 text-slate-500 text-base max-w-2xl mx-auto">Berdasarkan QS. At-Taubah: 60, ada 8 golongan yang berhak menerima zakat (asnaf)</p>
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
                    'rose'     => 'bg-slate-50 hover:bg-rose-50 hover:border-rose-200 text-rose-600',
                    'orange'   => 'bg-slate-50 hover:bg-orange-50 hover:border-orange-200 text-orange-600',
                    'amber'    => 'bg-slate-50 hover:bg-amber-50 hover:border-amber-200 text-amber-600',
                    'lime'     => 'bg-slate-50 hover:bg-lime-50 hover:border-lime-200 text-lime-600',
                    'emerald'  => 'bg-slate-50 hover:bg-emerald-50 hover:border-emerald-200 text-emerald-600',
                    'cyan'     => 'bg-slate-50 hover:bg-cyan-50 hover:border-cyan-200 text-cyan-600',
                    'blue'     => 'bg-slate-50 hover:bg-blue-50 hover:border-blue-200 text-blue-600',
                    'violet'   => 'bg-slate-50 hover:bg-violet-50 hover:border-violet-200 text-violet-600',
                ];
            @endphp

            <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-5">
                @foreach($asnaf as $i => $item)
                <div class="reveal {{ $aCls[$item['color']] }} rounded-2xl border border-slate-200 p-5 transition-all group" style="transition-delay:{{ $i * 0.06 }}s">
                    <div class="flex items-center justify-between mb-3">
                        <span class="{{ $aCls[$item['color']] }} font-display font-bold text-lg">{{ $item['name'] }}</span>
                        <span class="text-slate-400 text-xs font-medium arabic-text">{{ $item['arabic'] }}</span>
                    </div>
                    <p class="text-slate-500 text-xs leading-relaxed">{{ $item['desc'] }}</p>
                </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ═══════════════════════════════════════════════════════════════
         SYARAT PENGAJUAN
    ═══════════════════════════════════════════════════════════════ --}}
    <section class="py-20 bg-slate-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid lg:grid-cols-2 gap-12">
                {{-- Syarat --}}
                <div class="reveal">
                    <h2 class="font-display font-extrabold text-2xl lg:text-3xl text-slate-900 mb-6">Syarat Pengajuan Bantuan</h2>
                    @if(!empty($settings['mustahik_syarat']))
                    <ul class="space-y-3">
                        @foreach(array_filter(explode("\n", $settings['mustahik_syarat'])) as $syarat)
                        <li class="flex items-start gap-3">
                            <span class="w-5 h-5 flex items-center justify-center rounded-full bg-emerald-100 shrink-0 mt-0.5">
                                <svg class="w-3 h-3 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="3">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                </svg>
                            </span>
                            <span class="text-slate-700 text-sm leading-relaxed">{{ trim($syarat) }}</span>
                        </li>
                        @endforeach
                    </ul>
                    @endif
                </div>

                {{-- Dokumen --}}
                <div class="reveal" style="transition-delay:0.1s">
                    <h2 class="font-display font-extrabold text-2xl lg:text-3xl text-slate-900 mb-6">Dokumen yang Diperlukan</h2>
                    @if(!empty($settings['mustahik_dokumen']))
                    <ul class="space-y-3">
                        @foreach(array_filter(explode("\n", $settings['mustahik_dokumen'])) as $dok)
                        <li class="flex items-start gap-3">
                            <span class="w-5 h-5 flex items-center justify-center rounded-full bg-blue-100 shrink-0 mt-0.5">
                                <svg class="w-3 h-3 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                                </svg>
                            </span>
                            <span class="text-slate-700 text-sm leading-relaxed">{{ trim($dok) }}</span>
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
    <section class="py-20 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-14 reveal">
                <h2 class="font-display font-extrabold text-3xl lg:text-4xl text-slate-900">Cara Mengajukan Bantuan</h2>
                <p class="mt-3 text-slate-500 text-base max-w-xl mx-auto">Ikuti langkah berikut untuk mengajukan permohonan bantuan</p>
            </div>

            @php
                $steps = [
                    ['num' => '01', 'title' => 'Siapkan Dokumen', 'desc' => 'Siapkan semua dokumen yang diperlukan: KTP, KK, SKTM dari Kelurahan, dan surat permohonan.', 'icon' => 'M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z', 'color' => 'amber'],
                    ['num' => '02', 'title' => 'Isi Form Online', 'desc' => 'Isi formulir permohonan secara online atau datang langsung ke kantor BAZNAS Kota Kediri.', 'icon' => 'M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L6.832 19.82a4.5 4.5 0 01-1.897 1.13l-2.685.8.8-2.685a4.5 4.5 0 011.13-1.897L16.863 4.487zm0 0L19.5 7.125', 'color' => 'blue'],
                    ['num' => '03', 'title' => 'Upload Dokumen', 'desc' => 'Upload scan atau foto dokumen pendukung yang jelas dan terbaca melalui form online.', 'icon' => 'M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5', 'color' => 'violet'],
                    ['num' => '04', 'title' => 'Verifikasi Tim', 'desc' => 'Tim BAZNAS akan melakukan verifikasi dan mungkin kunjungan lapangan untuk validasi data.', 'icon' => 'M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z', 'color' => 'emerald'],
                ];
                $sCls = [
                    'amber'   => 'bg-amber-600 shadow-amber-600/25',
                    'blue'    => 'bg-blue-600 shadow-blue-600/25',
                    'violet'  => 'bg-violet-600 shadow-violet-600/25',
                    'emerald' => 'bg-emerald-600 shadow-emerald-600/25',
                ];
            @endphp

            <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-6">
                @foreach($steps as $i => $step)
                <div class="reveal text-center" style="transition-delay:{{ $i * 0.1 }}s">
                    <div class="relative mx-auto w-16 h-16 mb-5 flex items-center justify-center rounded-2xl {{ $sCls[$step['color']] }} text-white shadow-lg">
                        <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $step['icon'] }}" />
                        </svg>
                        <span class="absolute -top-2 -right-2 w-6 h-6 rounded-full bg-slate-800 text-white text-[10px] font-extrabold flex items-center justify-center">{{ $step['num'] }}</span>
                    </div>
                    <h3 class="font-bold text-slate-900 text-base mb-2">{{ $step['title'] }}</h3>
                    <p class="text-slate-500 text-sm leading-relaxed">{{ $step['desc'] }}</p>
                </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ═══════════════════════════════════════════════════════════════
         PROGRAM TERSEDIA
    ═══════════════════════════════════════════════════════════════ --}}
    @if($programs->count() > 0)
    <section class="py-20 bg-amber-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-14 reveal">
                <h2 class="font-display font-extrabold text-3xl lg:text-4xl text-slate-900">Program Bantuan Tersedia</h2>
                <p class="mt-3 text-slate-600 text-base max-w-xl mx-auto">Pilih program bantuan yang sesuai dengan kebutuhan Anda</p>
            </div>
            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($programs as $i => $program)
                <div class="reveal bg-white rounded-2xl border border-amber-200 hover:border-amber-400 hover:shadow-lg transition-all p-6 group" style="transition-delay:{{ $i * 0.07 }}s">
                    <div class="w-10 h-10 mb-4 flex items-center justify-center rounded-xl bg-amber-100 group-hover:bg-amber-200 transition-colors">
                        <svg class="w-5 h-5 text-amber-700" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12z" />
                        </svg>
                    </div>
                    <h3 class="font-bold text-slate-900 text-base mb-2">{{ $program->nama }}</h3>
                    @if($program->deskripsi)
                    <p class="text-slate-500 text-sm leading-relaxed line-clamp-3 mb-4">{{ $program->deskripsi }}</p>
                    @endif
                    <a href="{{ route('public.permohonan.create') }}"
                       class="inline-flex items-center gap-1.5 text-amber-700 hover:text-amber-800 text-xs font-semibold transition-all group-hover:gap-2">
                        Ajukan untuk Program Ini
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                        </svg>
                    </a>
                </div>
                @endforeach
            </div>
        </div>
    </section>
    @endif

    {{-- CTA Akhir --}}
    <section class="py-16 bg-amber-800 relative overflow-hidden">
        <div class="absolute inset-0 dot-pattern-dark opacity-50"></div>
        <div class="relative max-w-3xl mx-auto px-4 text-center reveal">
            <h2 class="font-display font-extrabold text-3xl text-white mb-4">Siap Mengajukan Permohonan?</h2>
            <p class="text-amber-200 mb-8 leading-relaxed">Jangan ragu untuk menghubungi kami. Tim BAZNAS Kota Kediri siap membantu Anda melalui proses pengajuan.</p>
            <div class="flex flex-wrap justify-center gap-4">
                <a href="{{ route('public.permohonan.create') }}"
                   class="px-7 py-3.5 bg-white text-amber-800 font-bold text-sm rounded-2xl hover:bg-amber-50 transition-all shadow-lg hover:shadow-xl">
                    Ajukan Sekarang
                </a>
                @if(!empty($settings['contact_whatsapp']))
                <a href="https://wa.me/{{ $settings['contact_whatsapp'] }}" target="_blank"
                   class="px-7 py-3.5 bg-amber-600 hover:bg-amber-500 text-white font-bold text-sm rounded-2xl transition-all shadow-lg hover:shadow-xl border border-amber-500 flex items-center gap-2">
                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
                    </svg>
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
