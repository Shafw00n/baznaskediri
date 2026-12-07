<x-landing-layout
    title="Muzaki - Tunaikan Zakat | BAZNAS Kota Kediri"
    metaDescription="Tunaikan zakat, infaq, dan sedekah Anda melalui BAZNAS Kota Kediri. Dana dikelola secara profesional dan disalurkan kepada yang berhak menerimanya."
    :settings="$settings"
>

    {{-- ═══════════════════════════════════════════════════════════════
         HERO — MUZAKI
    ═══════════════════════════════════════════════════════════════ --}}
    <section class="relative min-h-[100dvh] flex items-center pb-40 lg:pb-48 bg-gradient-to-br from-emerald-950 via-emerald-900 to-emerald-700 overflow-hidden">
        <div class="absolute inset-0 dot-pattern-dark"></div>

        <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-20 lg:py-28">
            <div class="grid lg:grid-cols-2 gap-12 items-center">
                <div class="text-white space-y-6 reveal">
                    <div class="inline-flex items-center px-4 py-1.5 rounded-full bg-emerald-600/40 border border-emerald-500/40 text-emerald-200 text-xs font-bold uppercase tracking-widest">
                        Halaman Muzaki - Pemberi Zakat
                    </div>
                    <h1 class="font-display font-extrabold text-4xl lg:text-5xl leading-tight">
                        {{ $settings['muzaki_hero_title'] ?? 'Tunaikan Zakat Anda Bersama BAZNAS' }}
                    </h1>
                    <p class="text-emerald-100 text-lg leading-relaxed">
                        {{ $settings['muzaki_hero_sub'] ?? '' }}
                    </p>
                    <div class="flex flex-wrap gap-4 pt-2">
                        <a href="#kalkulator"
                           class="inline-flex items-center gap-2 px-6 py-3.5 bg-white text-emerald-900 hover:bg-emerald-50 font-bold rounded-2xl shadow-lg transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white">
                            <i class="ti ti-calculator text-xl text-emerald-700"></i>
                            Hitung Zakat
                        </a>
                        <a href="{{ route('public.bayar-zis') }}"
                           class="inline-flex items-center gap-2 px-6 py-3.5 bg-amber-500 hover:bg-amber-400 text-slate-900 font-bold rounded-2xl shadow-lg shadow-amber-950/40 transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-300">
                            <i class="ti ti-heart-handshake text-xl"></i>
                            Bayar ZIS Langsung
                        </a>
                        <a href="{{ route('muzaki-upz.login') }}"
                           class="inline-flex items-center gap-2 px-6 py-3.5 bg-white/20 hover:bg-white/30 backdrop-blur-sm text-white font-bold rounded-2xl border border-white/30 transition-all">
                            <i class="ti ti-user-check text-xl"></i>
                            Portal Muzaki UPZ
                        </a>
                        <a href="{{ route('public.registrasi.pilih') }}"
                           class="inline-flex items-center gap-2 px-6 py-3.5 bg-emerald-500 hover:bg-emerald-400 text-white font-semibold rounded-2xl shadow-lg shadow-emerald-900/40 transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-300">
                            <i class="ti ti-plus text-xl"></i>
                            Daftar Muzaki
                        </a>
                        @if(!empty($settings['contact_whatsapp']))
                        <a href="https://wa.me/{{ $settings['contact_whatsapp'] }}" target="_blank"
                           class="inline-flex items-center gap-2 px-6 py-3.5 bg-white/10 hover:bg-white/20 backdrop-blur-sm text-white font-semibold rounded-2xl border border-white/20 transition-all">
                            <i class="ti ti-brand-whatsapp text-xl"></i>
                            Tanya WhatsApp
                        </a>
                        @endif
                    </div>
                </div>

                {{-- Stats mini --}}
                <div class="reveal" style="transition-delay:0.15s">
                    {{-- TODO: ganti dengan foto asli aktivitas zakat BAZNAS Kota Kediri (1600x900) --}}
                    <img src="{{ str_starts_with($settings['muzaki_photo'] ?? '', 'http') ? $settings['muzaki_photo'] : asset($settings['muzaki_photo'] ?? 'https://picsum.photos/seed/baznas-muzaki/800/600') }}" alt="Kegiatan penyaluran zakat BAZNAS Kota Kediri" width="800" height="600" loading="lazy" class="w-full h-44 object-cover rounded-3xl border border-white/20 mb-6 shadow-lg">
                    <div class="bg-white/10 backdrop-blur-md rounded-3xl border border-white/20 p-8 space-y-5">
                        <h3 class="text-white font-bold text-lg">Statistik Terkini</h3>
                        <div class="grid grid-cols-2 gap-4">
                            <div class="text-center p-4 rounded-2xl bg-white/10">
                                <div class="font-display font-extrabold text-2xl text-white">
                                    <span class="text-sm text-emerald-300">Rp</span>
                                    @if($stats['total_dana'] >= 1000000)
                                        <span data-target="{{ round($stats['total_dana'] / 1000000, 1) }}">{{ number_format($stats['total_dana'] / 1000000, 1, ',', '.') }}</span>
                                        <span class="text-sm text-emerald-300">Jt</span>
                                    @else
                                        <span data-target="{{ $stats['total_dana'] }}">{{ number_format($stats['total_dana'], 0, ',', '.') }}</span>
                                    @endif
                                </div>
                                <p class="text-emerald-200 text-xs mt-1 font-medium">Total ZIS Terkumpul</p>
                            </div>
                            <div class="text-center p-4 rounded-2xl bg-white/10">
                                <div class="font-display font-extrabold text-2xl text-white">
                                    <span data-target="{{ $stats['total_muzaki'] }}">{{ number_format($stats['total_muzaki']) }}</span>
                                </div>
                                <p class="text-emerald-200 text-xs mt-1 font-medium">Muzaki Aktif</p>
                            </div>
                        </div>
                        {{-- Ayat --}}
                        <blockquote class="p-4 bg-white/5 rounded-2xl border border-white/10">
                            <p class="text-xs italic text-emerald-100 leading-relaxed">
                                "Ambillah zakat dari harta mereka, dengan zakat itu kamu membersihkan dan mensucikan mereka..."
                            </p>
                            <footer class="mt-1.5 text-[11px] font-bold text-amber-400">(QS. At-Taubah: 103)</footer>
                        </blockquote>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ═══════════════════════════════════════════════════════════════
         JENIS-JENIS ZAKAT
    ═══════════════════════════════════════════════════════════════ --}}
    <section class="py-20 bg-white dark:bg-neutral-900" x-data="{ active: null }">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-14 reveal">
                <h2 class="font-display font-extrabold text-3xl lg:text-4xl text-slate-900 dark:text-neutral-100">Jenis Zakat yang Bisa Anda Tunaikan</h2>
                <p class="mt-3 text-slate-500 dark:text-neutral-400 text-base max-w-xl mx-auto">Klik salah satu kartu untuk melihat penjelasan rinci dan kajian hadistnya</p>
            </div>

            @php
                $jenisZakat = [
                    ['name' => 'Zakat Maal', 'icon' => 'cash', 'desc' => 'Zakat atas harta yang telah mencapai nishab dan haul. Kadar: 2,5% dari total harta.', 'tag' => '2,5% Harta', 'color' => 'emerald',
                     'detail' => 'Zakat Maal adalah zakat atas harta benda yang dimiliki secara penuh dan telah memenuhi syarat nishab serta haul. Harta yang dizakati mencakup uang, emas dan perak, hasil perdagangan, hasil pertanian, peternakan, serta aset produktif lainnya. Zakat ini bertujuan membersihkan harta dan menumbuhkan keberkahan.',
                     'syarat' => ['Nishab: setara 85 gram emas', 'Haul: dimiliki selama 1 tahun', 'Kadar: 2,5% dari total harta', 'Dikeluarkan saat harta mencapai nishab'],
                     'hadits' => 'Rasulullah ﷺ bersabda: "Tidaklah sedekah itu mengurangi harta."',
                     'hadits_sumber' => 'HR. Muslim, dari Abu Hurairah radhiyallahu \'anhu'],
                    ['name' => 'Zakat Fitrah', 'icon' => 'wheat', 'desc' => 'Zakat jiwa yang wajib dikeluarkan setiap muslim di bulan Ramadan. 2,5 kg makanan pokok per jiwa.', 'tag' => 'Per Jiwa', 'color' => 'blue',
                     'detail' => 'Zakat Fitrah adalah zakat jiwa yang wajib ditunaikan setiap muslim menjelang Idul Fitri, baik laki-laki maupun perempuan, dewasa maupun anak-anak. Selain membersihkan diri dari hal yang sia-sia selama Ramadhan, zakat fitrah juga menjadi santunan bagi fakir miskin agar mereka turut bergembira di hari raya.',
                     'syarat' => ['Wajib bagi setiap muslim', 'Kadar: 2,5 kg makanan pokok per jiwa', 'Dibayarkan mulai awal Ramadhan', 'Paling lambat sebelum shalat Idul Fitri'],
                     'hadits' => 'Rasulullah ﷺ mewajibkan zakat fitrah satu sha\' kurma atau satu sha\' gandum atas budak, merdeka, laki-laki, perempuan, kecil, dan dewasa dari kaum muslimin.',
                     'hadits_sumber' => 'HR. Bukhari & Muslim, dari Ibnu Umar radhiyallahu \'anhuma'],
                    ['name' => 'Infaq', 'icon' => 'coins', 'desc' => 'Pemberian sukarela di jalan Allah tanpa batasan jumlah. Tidak ada nishab dan haul.', 'tag' => 'Bebas Jumlah', 'color' => 'amber',
                     'detail' => 'Infaq adalah pengeluaran harta di jalan Allah secara sukarela, tanpa syarat nishab maupun haul. Berbeda dengan zakat yang bersifat wajib dan terikat ketentuan, infaq bisa dilakukan kapan saja dengan jumlah berapa pun, dan menjadi salah satu amalan yang pahalanya dilipatgandakan oleh Allah.',
                     'syarat' => ['Tanpa nishab dan haul', 'Bisa dilakukan kapan saja', 'Jumlah bebas, sesuai kemampuan', 'Sangat dianjurkan saat Ramadhan dan kondisi genting'],
                     'hadits' => 'Allah berfirman: "Perumpamaan orang-orang yang menginfakkan hartanya di jalan Allah adalah seperti sebutir benih yang menumbuhkan tujuh bulir, pada setiap bulir terdapat seratus biji."',
                     'hadits_sumber' => 'QS. Al-Baqarah: 261'],
                    ['name' => 'Sedekah', 'icon' => 'gift', 'desc' => 'Derma kebaikan kepada sesama. Bisa berupa uang, barang, atau jasa yang bermanfaat.', 'tag' => 'Kebaikan Apapun', 'color' => 'rose',
                     'detail' => 'Sedekah adalah pemberian yang lebih luas dari infaq — mencakup harta, barang, tenaga, bahkan senyuman. Sedekah menumbuhkan kepedulian sosial, menghapus kesalahan, dan tidak pernah mengurangi harta pemiliknya. Tidak ada batasan jenis, jumlah, maupun waktu untuk bersedekah.',
                     'syarat' => ['Tidak terbatas jumlah dan waktu', 'Bisa berupa uang, barang, atau jasa', 'Senyuman dan kebaikan kecil pun bernilai sedekah', 'Paling utama diberikan secara sembunyi-sembunyi'],
                     'hadits' => 'Rasulullah ﷺ bersabda: "Sedekah tidaklah mengurangi harta. Dan tidaklah Allah menambah kepada seorang hamba yang pemaaf kecuali kemuliaan."',
                     'hadits_sumber' => 'HR. Muslim, dari Abu Hurairah radhiyallahu \'anhu'],
                    ['name' => 'Fidyah', 'icon' => 'calendar', 'desc' => 'Denda pengganti puasa bagi yang tidak mampu berpuasa karena sakit atau lansia.', 'tag' => 'Per Hari', 'color' => 'violet',
                     'detail' => 'Fidyah adalah tebusan berupa makanan bagi orang yang tidak mampu menjalankan puasa Ramadhan karena uzur yang bersifat permanen — seperti sakit menahun atau lanjut usia. Setiap hari puasa yang ditinggalkan diganti dengan satu porsi makanan pokok yang diberikan kepada fakir miskin.',
                     'syarat' => ['1 mud (± 0,6 kg) makanan pokok per hari puasa', 'Dikenakan bagi yang tidak mampu puasa permanen', 'Bisa dibayarkan sekaligus di awal Ramadhan', 'Tidak berlaku bagi yang hanya sakit sementara (wajib qadha)'],
                     'hadits' => 'Allah berfirman: "Dan wajib bagi orang-orang yang berat menjalankannya (jika mereka tidak berpuasa) membayar fidyah, yaitu memberi makan seorang miskin."',
                     'hadits_sumber' => 'QS. Al-Baqarah: 184'],
                    ['name' => 'ISTT / DSKL', 'icon' => 'building-bank', 'desc' => 'Dana dari instansi, lembaga, perusahaan, atau kontribusi sosial badan hukum.', 'tag' => 'Lembaga', 'color' => 'teal',
                     'detail' => 'ISTT (Infak Sedekah Terikat) dan DSKL (Dana Sosial Keagamaan Lainnya) adalah kontribusi dana dari instansi, lembaga, atau perusahaan — misalnya program CSR dan dana sosial keagamaan. Dana ini dikelola secara profesional dan disalurkan melalui program-program BAZNAS yang tepat sasaran.',
                     'syarat' => ['Berupa kontribusi lembaga/instansi/perusahaan', 'Bisa berasal dari program CSR', 'Sifatnya sosial keagamaan, bukan zakat perorangan', 'Disalurkan sesuai program yang ditetapkan'],
                     'hadits' => 'Allah berfirman: "Ambillah zakat dari sebagian harta mereka, dengan zakat itu kamu membersihkan dan mensucikan mereka."',
                     'hadits_sumber' => 'QS. At-Taubah: 103'],
                ];
                $zCls = [
                    'emerald' => ['box' => 'bg-emerald-50 dark:bg-emerald-900/30 group-hover:bg-emerald-100', 'ic' => 'text-emerald-600 dark:text-emerald-400', 'pill' => 'bg-emerald-50 dark:bg-emerald-900/40 text-emerald-700 dark:text-emerald-300', 'bord' => 'hover:border-emerald-300'],
                    'blue'    => ['box' => 'bg-blue-50 dark:bg-blue-900/30 group-hover:bg-blue-100',    'ic' => 'text-blue-600 dark:text-blue-400',    'pill' => 'bg-blue-50 dark:bg-blue-900/40 text-blue-700 dark:text-blue-300',    'bord' => 'hover:border-blue-300'],
                    'amber'   => ['box' => 'bg-amber-50 dark:bg-amber-900/30 group-hover:bg-amber-100',  'ic' => 'text-amber-600 dark:text-amber-400',   'pill' => 'bg-amber-50 dark:bg-amber-900/40 text-amber-700 dark:text-amber-300',  'bord' => 'hover:border-amber-300'],
                    'rose'    => ['box' => 'bg-rose-50 dark:bg-rose-900/30 group-hover:bg-rose-100',    'ic' => 'text-rose-600 dark:text-rose-400',    'pill' => 'bg-rose-50 dark:bg-rose-900/40 text-rose-700 dark:text-rose-300',    'bord' => 'hover:border-rose-300'],
                    'violet'  => ['box' => 'bg-violet-50 dark:bg-violet-900/30 group-hover:bg-violet-100','ic' => 'text-violet-600 dark:text-violet-400',  'pill' => 'bg-violet-50 dark:bg-violet-900/40 text-violet-700 dark:text-violet-300','bord' => 'hover:border-violet-300'],
                    'teal'    => ['box' => 'bg-teal-50 dark:bg-teal-900/30 group-hover:bg-teal-100',    'ic' => 'text-teal-600 dark:text-teal-400',    'pill' => 'bg-teal-50 dark:bg-teal-900/40 text-teal-700 dark:text-teal-300',    'bord' => 'hover:border-teal-300'],
                ];
            @endphp

            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($jenisZakat as $i => $zakat)
                <button type="button" @click="active = {{ $i }}"
                    class="reveal text-left bg-white dark:bg-neutral-900 rounded-2xl border border-slate-200 dark:border-neutral-700 {{ $zCls[$zakat['color']]['bord'] }} hover:shadow-lg hover:-translate-y-0.5 transition-all p-6 group cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2" style="transition-delay:{{ $i * 0.07 }}s">
                    <div class="flex items-start justify-between mb-4">
                        <div class="w-11 h-11 flex items-center justify-center rounded-xl {{ $zCls[$zakat['color']]['box'] }} transition-colors">
                            <i class="ti ti-{{ $zakat['icon'] }} text-xl {{ $zCls[$zakat['color']]['ic'] }}"></i>
                        </div>
                        <span class="px-2.5 py-1 rounded-full {{ $zCls[$zakat['color']]['pill'] }} text-[10px] font-bold uppercase tracking-wider">{{ $zakat['tag'] }}</span>
                    </div>
                    <h3 class="font-bold text-slate-900 dark:text-neutral-100 text-base mb-2">{{ $zakat['name'] }}</h3>
                    <p class="text-slate-500 dark:text-neutral-400 text-sm leading-relaxed">{{ $zakat['desc'] }}</p>
                    <span class="inline-flex items-center gap-1.5 mt-4 text-xs font-semibold {{ $zCls[$zakat['color']]['ic'] }} group-hover:gap-2.5 transition-all">
                        Lihat Kajian & Detail
                        <i class="ti ti-arrow-right text-sm"></i>
                    </span>
                </button>
                @endforeach
            </div>
        </div>

        {{-- MODAL DETAIL ZAKAT --}}
        <div x-show="active !== null" x-cloak
             x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
             class="fixed inset-0 z-[70] flex items-center justify-center p-4" @keydown.escape.window="active = null">
            <div class="absolute inset-0 bg-black/60 backdrop-blur-sm" @click="active = null"></div>
            @foreach($jenisZakat as $i => $zakat)
            <div x-show="active === {{ $i }}" x-cloak x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-4" x-transition:enter-end="opacity-100 translate-y-0"
                 class="relative bg-white dark:bg-neutral-900 rounded-3xl shadow-2xl w-full max-w-lg max-h-[85vh] overflow-y-auto">
                <div class="p-6 sm:p-8">
                    <button type="button" @click="active = null" aria-label="Tutup" class="absolute top-4 right-4 w-9 h-9 flex items-center justify-center rounded-full bg-slate-100 dark:bg-neutral-800 text-slate-500 dark:text-neutral-400 hover:text-slate-900 dark:hover:text-white transition-all">
                        <i class="ti ti-x text-lg"></i>
                    </button>
                    <div class="w-14 h-14 flex items-center justify-center rounded-2xl {{ $zCls[$zakat['color']]['box'] }} mb-4">
                        <i class="ti ti-{{ $zakat['icon'] }} text-2xl {{ $zCls[$zakat['color']]['ic'] }}"></i>
                    </div>
                    <div class="flex items-center gap-2 mb-2">
                        <h3 class="font-display font-extrabold text-2xl text-slate-900 dark:text-neutral-100">{{ $zakat['name'] }}</h3>
                        <span class="px-2.5 py-1 rounded-full {{ $zCls[$zakat['color']]['pill'] }} text-[10px] font-bold uppercase tracking-wider">{{ $zakat['tag'] }}</span>
                    </div>
                    <p class="text-slate-600 dark:text-neutral-300 text-sm leading-relaxed">{{ $zakat['detail'] }}</p>

                    <div class="mt-5 p-4 rounded-2xl bg-slate-50 dark:bg-neutral-800/60 border border-slate-100 dark:border-neutral-700">
                        <p class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-neutral-400 mb-3 flex items-center gap-1.5">
                            <i class="ti ti-list-check text-sm"></i> Ketentuan
                        </p>
                        <ul class="space-y-2">
                            @foreach($zakat['syarat'] as $syarat)
                            <li class="flex items-start gap-2 text-sm text-slate-700 dark:text-neutral-200">
                                <i class="ti ti-check text-base {{ $zCls[$zakat['color']]['ic'] }} shrink-0 mt-0.5"></i>
                                {{ $syarat }}
                            </li>
                            @endforeach
                        </ul>
                    </div>

                    <div class="mt-4 p-4 rounded-2xl border border-amber-200 dark:border-amber-800 bg-amber-50 dark:bg-amber-900/20">
                        <p class="text-xs font-bold uppercase tracking-wider text-amber-700 dark:text-amber-400 mb-2 flex items-center gap-1.5">
                            <i class="ti ti-book-2 text-sm"></i> Kajian Hadist
                        </p>
                        <p class="text-sm italic leading-relaxed text-slate-700 dark:text-neutral-200">{{ $zakat['hadits'] }}</p>
                        <p class="mt-2 text-xs font-semibold text-amber-700 dark:text-amber-400">{{ $zakat['hadits_sumber'] }}</p>
                    </div>

                    <button type="button" @click="active = null"
                        class="mt-6 w-full py-3 bg-emerald-700 hover:bg-emerald-600 text-white font-semibold text-sm rounded-2xl shadow-lg shadow-emerald-900/20 transition-all inline-flex items-center justify-center gap-2">
                        <i class="ti ti-arrow-left text-base"></i>
                        Kembali
                    </button>
                </div>
            </div>
            @endforeach
        </div>
    </section>

    {{-- ═══════════════════════════════════════════════════════════════
         KALKULATOR ZAKAT INTERAKTIF & INFORMASI NISHAB
    ═══════════════════════════════════════════════════════════════ --}}
    <section id="kalkulator" class="py-16 bg-slate-50 dark:bg-neutral-900/60 scroll-mt-20">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
            @if(!empty($settings['muzaki_nishab_info']))
            <div class="reveal bg-white dark:bg-neutral-900 rounded-3xl border border-emerald-200 dark:border-emerald-800 shadow-sm overflow-hidden">
                <div class="bg-gradient-to-r from-emerald-700 to-emerald-600 px-8 py-5">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 flex items-center justify-center rounded-xl bg-white/20">
                            <i class="ti ti-info-circle text-xl text-white"></i>
                        </div>
                        <h3 class="font-display font-bold text-white text-lg">Informasi Nishab Zakat</h3>
                    </div>
                </div>
                <div class="px-8 py-5">
                    <p class="text-slate-700 dark:text-neutral-300 text-sm leading-relaxed">{{ $settings['muzaki_nishab_info'] }}</p>
                </div>
            </div>
            @endif

            <div x-data="zakatCalculator('{{ route('public.bayar-zis') }}')"
                 class="reveal bg-white dark:bg-neutral-900 rounded-3xl border border-emerald-200 dark:border-emerald-800 shadow-lg overflow-hidden">
                <div class="bg-gradient-to-r from-emerald-800 to-emerald-700 px-6 sm:px-8 py-6 text-white">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <div class="w-11 h-11 flex items-center justify-center rounded-2xl bg-white/15 backdrop-blur-sm">
                                <i class="ti ti-calculator text-2xl text-amber-300"></i>
                            </div>
                            <div>
                                <h2 class="font-display font-extrabold text-xl sm:text-2xl">Kalkulator Hitung Zakat</h2>
                                <p class="text-emerald-100 text-xs mt-0.5">Hitung perkiraan kewajiban zakat Anda secara otomatis sebelum menunaikan</p>
                            </div>
                        </div>
                    </div>

                    {{-- Tab Jenis Zakat --}}
                    <div class="flex flex-wrap gap-2 mt-5">
                        <button type="button" @click="tab = 'penghasilan'"
                            class="px-4 py-2 rounded-xl text-xs font-bold transition-all"
                            :class="tab === 'penghasilan' ? 'bg-amber-400 text-slate-900 shadow' : 'bg-white/10 text-emerald-100 hover:bg-white/20'">
                            Zakat Penghasilan
                        </button>
                        <button type="button" @click="tab = 'maal'"
                            class="px-4 py-2 rounded-xl text-xs font-bold transition-all"
                            :class="tab === 'maal' ? 'bg-amber-400 text-slate-900 shadow' : 'bg-white/10 text-emerald-100 hover:bg-white/20'">
                            Zakat Maal (Harta)
                        </button>
                        <button type="button" @click="tab = 'fitrah'"
                            class="px-4 py-2 rounded-xl text-xs font-bold transition-all"
                            :class="tab === 'fitrah' ? 'bg-amber-400 text-slate-900 shadow' : 'bg-white/10 text-emerald-100 hover:bg-white/20'">
                            Zakat Fitrah
                        </button>
                        <button type="button" @click="tab = 'fidyah'"
                            class="px-4 py-2 rounded-xl text-xs font-bold transition-all"
                            :class="tab === 'fidyah' ? 'bg-amber-400 text-slate-900 shadow' : 'bg-white/10 text-emerald-100 hover:bg-white/20'">
                            Fidyah
                        </button>
                    </div>
                </div>

                <div class="p-6 sm:p-8 space-y-6">
                    {{-- 1. ZAKAT PENGHASILAN --}}
                    <div x-show="tab === 'penghasilan'" class="space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-100 dark:border-neutral-800">
                            <span class="text-xs font-semibold text-slate-500 dark:text-neutral-400">Periode Perhitungan</span>
                            <div class="inline-flex rounded-xl bg-slate-100 dark:bg-neutral-800 p-1">
                                <button type="button" @click="periode = 'bulanan'"
                                    class="px-3 py-1 rounded-lg text-xs font-bold transition-all"
                                    :class="periode === 'bulanan' ? 'bg-white dark:bg-neutral-700 text-emerald-700 dark:text-emerald-300 shadow-sm' : 'text-slate-500'">
                                    Per Bulan
                                </button>
                                <button type="button" @click="periode = 'tahunan'"
                                    class="px-3 py-1 rounded-lg text-xs font-bold transition-all"
                                    :class="periode === 'tahunan' ? 'bg-white dark:bg-neutral-700 text-emerald-700 dark:text-emerald-300 shadow-sm' : 'text-slate-500'">
                                    Per Tahun
                                </button>
                            </div>
                        </div>

                        <div class="grid sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1.5"
                                       x-text="periode === 'bulanan' ? 'Penghasilan / Gaji per Bulan (Rp)' : 'Penghasilan / Gaji per Tahun (Rp)'"></label>
                                <input type="number" min="0" step="50000" x-model.number="gaji" placeholder="Contoh: 10000000"
                                    class="w-full px-4 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-slate-900 dark:text-white text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 outline-none">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1.5"
                                       x-text="periode === 'bulanan' ? 'Penghasilan Tambahan / Bonus (Rp)' : 'Bonus / THR / Pendapatan Lain (Rp)'"></label>
                                <input type="number" min="0" step="50000" x-model.number="bonus" placeholder="0"
                                    class="w-full px-4 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-slate-900 dark:text-white text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 outline-none">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1.5">Pengeluaran Pokok / Cicilan Jatuh Tempo (Rp)</label>
                                <input type="number" min="0" step="50000" x-model.number="pengeluaran" placeholder="0"
                                    class="w-full px-4 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-slate-900 dark:text-white text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 outline-none">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1.5">Harga Emas per Gram Acuan Nishab (Rp)</label>
                                <input type="number" min="100000" step="10000" x-model.number="hargaEmas"
                                    class="w-full px-4 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-slate-900 dark:text-white text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 outline-none">
                                <p class="text-[11px] text-slate-400 mt-1" x-text="'Nishab ' + (periode === 'bulanan' ? 'bulanan' : 'tahunan') + ': ' + formatRp(nishabPenghasilan)"></p>
                            </div>
                        </div>
                    </div>

                    {{-- 2. ZAKAT MAAL --}}
                    <div x-show="tab === 'maal'" x-cloak class="space-y-4">
                        <div class="grid sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1.5">Nilai Emas / Perak / Perhiasan Simpanan (Rp)</label>
                                <input type="number" min="0" step="100000" x-model.number="emas" placeholder="0"
                                    class="w-full px-4 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-slate-900 dark:text-white text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 outline-none">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1.5">Uang Tunai, Tabungan &amp; Deposito (Rp)</label>
                                <input type="number" min="0" step="100000" x-model.number="tabungan" placeholder="0"
                                    class="w-full px-4 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-slate-900 dark:text-white text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 outline-none">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1.5">Aset Usaha / Saham / Piutang Lancar (Rp)</label>
                                <input type="number" min="0" step="100000" x-model.number="asetLain" placeholder="0"
                                    class="w-full px-4 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-slate-900 dark:text-white text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 outline-none">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1.5">Hutang Jatuh Tempo Saat Ini (Rp)</label>
                                <input type="number" min="0" step="100000" x-model.number="hutangMaal" placeholder="0"
                                    class="w-full px-4 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-slate-900 dark:text-white text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 outline-none">
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1.5">Harga Emas per Gram Acuan Nishab 85 Gram (Rp)</label>
                                <input type="number" min="100000" step="10000" x-model.number="hargaEmas"
                                    class="w-full px-4 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-slate-900 dark:text-white text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 outline-none">
                                <p class="text-[11px] text-slate-400 mt-1" x-text="'Nishab 85 gram emas (haul 1 tahun): ' + formatRp(nishabTahunan)"></p>
                            </div>
                        </div>
                    </div>

                    {{-- 3. ZAKAT FITRAH --}}
                    <div x-show="tab === 'fitrah'" x-cloak class="grid sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1.5">Jumlah Jiwa / Anggota Keluarga</label>
                            <input type="number" min="1" step="1" x-model.number="jumlahJiwa"
                                class="w-full px-4 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-slate-900 dark:text-white text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1.5">Besaran Zakat Fitrah per Jiwa (Rp)</label>
                            <input type="number" min="10000" step="1000" x-model.number="tarifFitrah"
                                class="w-full px-4 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-slate-900 dark:text-white text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 outline-none">
                            <p class="text-[11px] text-slate-400 mt-1">Standar BAZNAS: Rp 45.000 / jiwa (setara 2,5 kg beras)</p>
                        </div>
                    </div>

                    {{-- 4. FIDYAH --}}
                    <div x-show="tab === 'fidyah'" x-cloak class="grid sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1.5">Jumlah Hari Tidak Berpuasa</label>
                            <input type="number" min="1" step="1" x-model.number="jumlahHari"
                                class="w-full px-4 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-slate-900 dark:text-white text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1.5">Tarif Fidyah per Hari (Rp)</label>
                            <input type="number" min="10000" step="1000" x-model.number="tarifFidyah"
                                class="w-full px-4 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-slate-900 dark:text-white text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 outline-none">
                            <p class="text-[11px] text-slate-400 mt-1">Standar BAZNAS: Rp 30.000 / hari</p>
                        </div>
                    </div>

                    {{-- HASIL PERHITUNGAN --}}
                    <div class="p-5 rounded-2xl border transition-all"
                         :class="wajibZakat ? 'bg-emerald-50 dark:bg-emerald-950/40 border-emerald-200 dark:border-emerald-800' : 'bg-amber-50 dark:bg-amber-950/30 border-amber-200 dark:border-amber-800'">
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                            <div>
                                <div class="flex items-center gap-2 mb-1">
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase tracking-wider"
                                          :class="wajibZakat ? 'bg-emerald-200 text-emerald-900 dark:bg-emerald-900 dark:text-emerald-200' : 'bg-amber-200 text-amber-900 dark:bg-amber-900 dark:text-amber-200'"
                                          x-text="statusLabel"></span>
                                </div>
                                <p class="text-xs text-slate-600 dark:text-neutral-400" x-text="summaryText"></p>
                                <div class="mt-2 font-display font-black text-3xl text-slate-900 dark:text-white"
                                     x-text="formatRp(hasilNominal)"></div>
                            </div>

                            <div class="flex flex-col sm:items-end gap-2 shrink-0">
                                <a :href="bayarUrl"
                                   class="inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-2xl font-bold text-sm shadow-md transition-all"
                                   :class="hasilNominal >= 5000 ? 'bg-emerald-600 hover:bg-emerald-500 text-white' : 'bg-amber-500 hover:bg-amber-400 text-slate-900'">
                                    <i class="ti ti-heart-handshake text-lg"></i>
                                    <span x-text="wajibZakat ? 'Tunaikan Sekarang' : 'Salurkan sebagai Infaq'"></span>
                                </a>
                                <button type="button" @click="resetForm()" class="text-xs text-slate-500 hover:text-slate-700 dark:text-neutral-400 underline">
                                    Reset Hitungan
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <script>
        function zakatCalculator(basePayUrl) {
            return {
                tab: 'penghasilan',
                periode: 'bulanan',
                gaji: 8000000,
                bonus: 0,
                pengeluaran: 0,
                emas: 0,
                tabungan: 120000000,
                asetLain: 0,
                hutangMaal: 0,
                hargaEmas: 1400000,
                jumlahJiwa: 1,
                tarifFitrah: 45000,
                jumlahHari: 1,
                tarifFidyah: 30000,

                get nishabTahunan() {
                    return Math.max(0, Number(this.hargaEmas) || 0) * 85;
                },
                get nishabPenghasilan() {
                    return this.periode === 'bulanan'
                        ? Math.round(this.nishabTahunan / 12)
                        : this.nishabTahunan;
                },
                get totalBersihPenghasilan() {
                    return Math.max(0, (Number(this.gaji) || 0) + (Number(this.bonus) || 0) - (Number(this.pengeluaran) || 0));
                },
                get totalBersihMaal() {
                    return Math.max(0, (Number(this.emas) || 0) + (Number(this.tabungan) || 0) + (Number(this.asetLain) || 0) - (Number(this.hutangMaal) || 0));
                },
                get wajibZakat() {
                    if (this.tab === 'penghasilan') {
                        return this.totalBersihPenghasilan >= this.nishabPenghasilan && this.totalBersihPenghasilan > 0;
                    }
                    if (this.tab === 'maal') {
                        return this.totalBersihMaal >= this.nishabTahunan && this.totalBersihMaal > 0;
                    }
                    return true;
                },
                get hasilNominal() {
                    if (this.tab === 'penghasilan') {
                        return this.wajibZakat ? Math.round(this.totalBersihPenghasilan * 0.025) : 0;
                    }
                    if (this.tab === 'maal') {
                        return this.wajibZakat ? Math.round(this.totalBersihMaal * 0.025) : 0;
                    }
                    if (this.tab === 'fitrah') {
                        return Math.max(1, Math.round(Number(this.jumlahJiwa) || 0)) * Math.max(0, Number(this.tarifFitrah) || 0);
                    }
                    return Math.max(1, Math.round(Number(this.jumlahHari) || 0)) * Math.max(0, Number(this.tarifFidyah) || 0);
                },
                get statusLabel() {
                    if (this.tab === 'fitrah') return 'Wajib Zakat Fitrah';
                    if (this.tab === 'fidyah') return 'Kewajiban Fidyah';
                    return this.wajibZakat ? 'Mencapai Nishab · Wajib Zakat (2,5%)' : 'Belum Mencapai Nishab';
                },
                get summaryText() {
                    if (this.tab === 'penghasilan') {
                        return 'Penghasilan bersih: ' + this.formatRp(this.totalBersihPenghasilan) + ' (Nishab: ' + this.formatRp(this.nishabPenghasilan) + ')';
                    }
                    if (this.tab === 'maal') {
                        return 'Total harta bersih: ' + this.formatRp(this.totalBersihMaal) + ' (Nishab: ' + this.formatRp(this.nishabTahunan) + ')';
                    }
                    if (this.tab === 'fitrah') {
                        return (Number(this.jumlahJiwa) || 1) + ' jiwa × ' + this.formatRp(this.tarifFitrah);
                    }
                    return (Number(this.jumlahHari) || 1) + ' hari × ' + this.formatRp(this.tarifFidyah);
                },
                get bayarUrl() {
                    let jenis = 'zakat_maal';
                    let nominal = this.hasilNominal;
                    if (this.tab === 'fitrah') {
                        jenis = 'zakat_fitrah';
                    } else if (this.tab === 'fidyah') {
                        jenis = 'fidyah';
                    } else if (!this.wajibZakat) {
                        jenis = 'istt';
                        nominal = '';
                    }
                    const params = new URLSearchParams({ jenis });
                    if (nominal && nominal >= 5000) {
                        params.set('nominal', String(nominal));
                    }
                    return basePayUrl + '?' + params.toString();
                },
                formatRp(val) {
                    return 'Rp ' + Math.round(Number(val) || 0).toLocaleString('id-ID');
                },
                resetForm() {
                    this.gaji = 0;
                    this.bonus = 0;
                    this.pengeluaran = 0;
                    this.emas = 0;
                    this.tabungan = 0;
                    this.asetLain = 0;
                    this.hutangMaal = 0;
                    this.jumlahJiwa = 1;
                    this.jumlahHari = 1;
                }
            };
        }
    </script>

    {{-- ═══════════════════════════════════════════════════════════════
         CARA MEMBAYAR — STEP BY STEP
    ═══════════════════════════════════════════════════════════════ --}}
    <section class="py-20 bg-white dark:bg-neutral-900">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-14 reveal">
                <h2 class="font-display font-extrabold text-3xl lg:text-4xl text-slate-900 dark:text-neutral-100">Cara Membayar Zakat</h2>
                <p class="mt-3 text-slate-500 dark:text-neutral-400 text-base max-w-xl mx-auto">Proses yang mudah dan cepat, hanya dalam beberapa langkah</p>
            </div>

            @php
                $steps = [
                    ['num' => '01', 'title' => 'Hitung Zakat Anda', 'desc' => 'Hitung jumlah zakat berdasarkan jenis dan total harta yang Anda miliki sesuai nishab yang berlaku.', 'icon' => 'calculator'],
                    ['num' => '02', 'title' => 'Pilih Metode Bayar', 'desc' => 'Bayar melalui transfer bank, tunai di kantor BAZNAS, atau via QRIS yang tersedia.', 'icon' => 'credit-card'],
                    ['num' => '03', 'title' => 'Konfirmasi Pembayaran', 'desc' => 'Hubungi BAZNAS via WhatsApp atau datang ke kantor untuk konfirmasi dan mendapatkan bukti bayar.', 'icon' => 'message-circle'],
                    ['num' => '04', 'title' => 'Terima Bukti & Kwitansi', 'desc' => 'Anda akan mendapatkan bukti pembayaran resmi dari BAZNAS Kota Kediri sebagai tanda terima zakat.', 'icon' => 'receipt'],
                ];
            @endphp

            <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-6">
                @foreach($steps as $i => $step)
                <div class="reveal text-center" style="transition-delay:{{ $i * 0.1 }}s">
                    <div class="relative mx-auto w-16 h-16 mb-5 flex items-center justify-center rounded-2xl bg-emerald-700 text-white shadow-lg shadow-emerald-700/30">
                        <i class="ti ti-{{ $step['icon'] }} text-3xl"></i>
                        <span class="absolute -top-2 -right-2 w-6 h-6 rounded-full bg-amber-400 text-emerald-900 text-[10px] font-extrabold flex items-center justify-center">{{ $step['num'] }}</span>
                    </div>
                    <h3 class="font-bold text-slate-900 dark:text-neutral-100 text-base mb-2">{{ $step['title'] }}</h3>
                    <p class="text-slate-500 dark:text-neutral-400 text-sm leading-relaxed">{{ $step['desc'] }}</p>
                </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ═══════════════════════════════════════════════════════════════
         REKENING PEMBAYARAN
    ═══════════════════════════════════════════════════════════════ --}}
    <section class="py-16 bg-emerald-50 dark:bg-emerald-950/60">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-10 reveal">
                <h2 class="font-display font-extrabold text-2xl lg:text-3xl text-slate-900 dark:text-neutral-100">Rekening Pembayaran</h2>
                <p class="mt-2 text-slate-500 dark:text-neutral-400 text-sm">Transfer ke rekening resmi BAZNAS Kota Kediri berikut:</p>
            </div>
            <div class="grid sm:grid-cols-2 gap-5 reveal">
                @if(!empty($settings['muzaki_rekening']))
                <div class="bg-white dark:bg-neutral-900 rounded-2xl border border-emerald-200 dark:border-emerald-800 p-6 shadow-sm hover:shadow-md transition-all">
                    <div class="flex items-center gap-3 mb-3">
                        <div class="w-9 h-9 flex items-center justify-center rounded-xl bg-emerald-100 dark:bg-emerald-900/40">
                            <i class="ti ti-building-bank text-lg text-emerald-600 dark:text-emerald-400"></i>
                        </div>
                        <span class="font-semibold text-slate-700 dark:text-neutral-300 text-sm">Rekening Utama</span>
                    </div>
                    <p class="font-mono font-bold text-slate-900 dark:text-neutral-100 text-base">{{ $settings['muzaki_rekening'] }}</p>
                </div>
                @endif
                @if(!empty($settings['muzaki_rekening2']))
                <div class="bg-white dark:bg-neutral-900 rounded-2xl border border-emerald-200 dark:border-emerald-800 p-6 shadow-sm hover:shadow-md transition-all">
                    <div class="flex items-center gap-3 mb-3">
                        <div class="w-9 h-9 flex items-center justify-center rounded-xl bg-blue-100 dark:bg-blue-900/40">
                            <i class="ti ti-building-bank text-lg text-blue-600 dark:text-blue-400"></i>
                        </div>
                        <span class="font-semibold text-slate-700 dark:text-neutral-300 text-sm">Rekening Alternatif</span>
                    </div>
                    <p class="font-mono font-bold text-slate-900 dark:text-neutral-100 text-base">{{ $settings['muzaki_rekening2'] }}</p>
                </div>
                @endif
            </div>
            @if(!empty($settings['muzaki_qris_info']))
            <div class="mt-5 p-4 bg-white dark:bg-neutral-900 rounded-2xl border border-slate-200 dark:border-neutral-700 text-center reveal">
                <p class="text-sm text-slate-600 dark:text-neutral-400">
                    <i class="ti ti-qrcode text-base inline text-emerald-600 dark:text-emerald-400 mr-1"></i>
                    {{ $settings['muzaki_qris_info'] }}
                </p>
            </div>
            @endif
        </div>
    </section>

    {{-- CTA Akhir --}}
    <section class="py-16 bg-emerald-900 relative overflow-hidden">
        <div class="absolute inset-0 dot-pattern-dark"></div>
        <div class="relative max-w-3xl mx-auto px-4 text-center reveal">
            <h2 class="font-display font-extrabold text-3xl text-white mb-4">Siap Tunaikan Zakat Anda?</h2>
            <p class="text-emerald-200 mb-8">Hubungi kami atau kunjungi kantor BAZNAS Kota Kediri. Tim kami siap membantu Anda.</p>
            <div class="flex flex-wrap justify-center gap-4">
                @if(!empty($settings['contact_whatsapp']))
                <a href="https://wa.me/{{ $settings['contact_whatsapp'] }}" target="_blank"
                   class="px-6 py-3 bg-emerald-500 hover:bg-emerald-400 text-white font-semibold rounded-2xl transition-all shadow-lg">
                    Hubungi via WhatsApp
                </a>
                @endif
                <a href="{{ route('landing') }}"
                   class="px-6 py-3 bg-white/10 hover:bg-white/20 text-white font-semibold rounded-2xl border border-white/20 transition-all">
                    Kembali ke Beranda
                </a>
            </div>
        </div>
    </section>

</x-landing-layout>
