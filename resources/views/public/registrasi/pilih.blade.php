<x-landing-layout
    title="Daftar Muzaki & Mustahik | BAZNAS Kota Kediri"
    metaDescription="Daftarkan akun dan dashboard pribadi Anda sebagai Muzaki (Perorangan / Lembaga UPZ) atau Mustahik BAZNAS Kota Kediri."
    :settings="$settings"
>

    <section class="relative bg-gradient-to-br from-emerald-950 via-emerald-900 to-emerald-700 overflow-hidden">
        <div class="absolute inset-0 dot-pattern-dark"></div>
        <div class="relative max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-16 lg:py-20 text-center">
            <div class="inline-flex items-center px-4 py-1.5 rounded-full bg-emerald-600/40 border border-emerald-500/40 text-emerald-200 text-xs font-bold uppercase tracking-widest mb-4">
                <i class="ti ti-user-plus mr-1.5"></i> Pendaftaran Akun Portal
            </div>
            <h1 class="font-display font-extrabold text-3xl lg:text-4xl text-white">Daftar Sebagai Muzaki / Mustahik</h1>
            <p class="mt-3 text-emerald-100 text-base max-w-2xl mx-auto">
                Seluruh pendaftar Muzaki (Perorangan maupun Lembaga/UPZ) dan Mustahik kini memiliki akun dan dashboard masing-masing setelah diverifikasi admin BAZNAS Kota Kediri.
            </p>
        </div>
    </section>

    <section class="py-16 bg-slate-50 dark:bg-neutral-900/60">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            <div class="grid gap-6 md:grid-cols-2">
                {{-- Muzaki --}}
                <div class="reveal bg-white dark:bg-neutral-900 rounded-3xl border border-slate-200 dark:border-neutral-700 shadow-lg p-6 sm:p-8 flex flex-col">
                    <div class="w-12 h-12 rounded-2xl bg-emerald-100 dark:bg-emerald-900/40 text-emerald-700 dark:text-emerald-400 flex items-center justify-center mb-4">
                        <i class="ti ti-wallet text-2xl"></i>
                    </div>
                    <h2 class="font-display font-bold text-xl text-slate-900 dark:text-neutral-100">Muzaki (Pemberi Zakat)</h2>
                    <p class="mt-2 text-sm text-slate-500 dark:text-neutral-400">
                        Miliki akun &amp; dashboard pribadi untuk menunaikan zakat, infaq, dan sedekah serta memantau seluruh riwayat kas masuk secara transparan.
                    </p>
                    <div class="mt-6 space-y-3">
                        <a href="{{ route('muzaki-upz.register', ['kategori' => 'perorangan']) }}"
                           class="flex items-center justify-between px-5 py-4 rounded-2xl border border-slate-200 dark:border-neutral-700 hover:border-emerald-400 dark:hover:border-emerald-600 hover:bg-emerald-50 dark:hover:bg-emerald-900/30 transition-all group">
                            <span class="flex items-start gap-3">
                                <i class="ti ti-user text-xl text-emerald-600 dark:text-emerald-400 mt-0.5 shrink-0"></i>
                                <span>
                                    <span class="block text-sm font-bold text-slate-800 dark:text-neutral-100">Muzaki Perorangan (Mandiri)</span>
                                    <span class="block text-xs text-slate-500 dark:text-neutral-400 mt-0.5">Untuk donatur pribadi yang tidak terikat instansi / lembaga.</span>
                                </span>
                            </span>
                            <i class="ti ti-arrow-right text-emerald-600 dark:text-emerald-400 group-hover:translate-x-1 transition-transform shrink-0"></i>
                        </a>
                        <a href="{{ route('muzaki-upz.register', ['kategori' => 'lembaga']) }}"
                           class="flex items-center justify-between px-5 py-4 rounded-2xl bg-emerald-50/70 dark:bg-emerald-950/30 border border-emerald-300 dark:border-emerald-700 hover:bg-emerald-100/80 dark:hover:bg-emerald-900/40 transition-all group">
                            <span class="flex items-start gap-3">
                                <i class="ti ti-building-bank text-xl text-emerald-700 dark:text-emerald-400 mt-0.5 shrink-0"></i>
                                <span>
                                    <span class="block text-sm font-bold text-emerald-900 dark:text-emerald-200">Muzaki Lembaga / Instansi (Bendahara UPZ)</span>
                                    <span class="block text-xs text-emerald-700/80 dark:text-emerald-300/80 mt-0.5">Daftarkan perusahaan/instansi &amp; kelola setoran serta anggota muslim via Input Massal.</span>
                                </span>
                            </span>
                            <i class="ti ti-arrow-right text-emerald-700 dark:text-emerald-400 group-hover:translate-x-1 transition-transform shrink-0"></i>
                        </a>
                    </div>
                    <div class="mt-auto pt-5 text-right">
                        <a href="{{ route('muzaki-upz.login') }}" class="text-xs font-bold text-emerald-700 dark:text-emerald-400 hover:underline">
                            Sudah punya akun Muzaki? Masuk ke Dashboard &rarr;
                        </a>
                    </div>
                </div>

                {{-- Mustahik --}}
                <div class="reveal bg-white dark:bg-neutral-900 rounded-3xl border border-slate-200 dark:border-neutral-700 shadow-lg p-6 sm:p-8 flex flex-col" style="transition-delay:0.1s">
                    <div class="w-12 h-12 rounded-2xl bg-amber-100 dark:bg-amber-900/40 text-amber-600 dark:text-amber-400 flex items-center justify-center mb-4">
                        <i class="ti ti-heart-handshake text-2xl"></i>
                    </div>
                    <h2 class="font-display font-bold text-xl text-slate-900 dark:text-neutral-100">Mustahik (Penerima Manfaat)</h2>
                    <p class="mt-2 text-sm text-slate-500 dark:text-neutral-400">
                        Khusus warga Kota Kediri (bukan Ibnu Sabil). Ajukan bantuan ZIS dan pantau perkembangan verifikasi hingga penyaluran melalui Portal Mustahik.
                    </p>
                    <div class="mt-3 p-3 rounded-xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800 text-xs text-amber-900 dark:text-amber-200 leading-relaxed">
                        <strong>Catatan Ibnu Sabil (Musafir):</strong> Tidak mengajukan via form online. Jika saat ini sedang berada di Kota Kediri, hubungi langsung
                        @if(!empty($settings['contact_whatsapp']))
                            <a href="https://wa.me/{{ $settings['contact_whatsapp'] }}?text={{ urlencode('Assalamualaikum, saya musafir (Ibnu Sabil) yang saat ini sedang berada di Kota Kediri dan membutuhkan penanganan bantuan BAZNAS Kota Kediri.') }}" target="_blank" class="font-bold underline text-emerald-700 dark:text-emerald-400">WhatsApp BAZNAS Kota Kediri</a>.
                        @else
                            WhatsApp resmi BAZNAS Kota Kediri.
                        @endif
                    </div>
                    <div class="mt-6 space-y-3">
                        <a href="{{ route('portal-mustahik.register') }}"
                           class="flex items-center justify-between px-5 py-4 rounded-2xl bg-amber-50 dark:bg-amber-950/30 border border-amber-300 dark:border-amber-700 hover:bg-amber-100 dark:hover:bg-amber-900/40 transition-all group">
                            <span class="flex items-start gap-3">
                                <i class="ti ti-layout-dashboard text-xl text-amber-600 dark:text-amber-400 mt-0.5 shrink-0"></i>
                                <span>
                                    <span class="block text-sm font-bold text-amber-900 dark:text-amber-300">Perorangan (Akun Portal Mustahik)</span>
                                    <span class="block text-xs text-amber-800/80 dark:text-amber-300/80 mt-0.5">Buat akun &amp; dashboard pribadi (unggah KTP, KK, dan SKTM Kelurahan).</span>
                                </span>
                            </span>
                            <i class="ti ti-arrow-right text-amber-600 dark:text-amber-400 group-hover:translate-x-1 transition-transform shrink-0"></i>
                        </a>
                        <a href="{{ route('public.registrasi.form', ['tipe' => 'mustahik', 'kategori' => 'lembaga']) }}"
                           class="flex items-center justify-between px-5 py-4 rounded-2xl border border-slate-200 dark:border-neutral-700 hover:border-amber-400 dark:hover:border-amber-600 hover:bg-amber-50 dark:hover:bg-amber-900/30 transition-all group">
                            <span class="flex items-start gap-3">
                                <i class="ti ti-building-bank text-xl text-amber-600 dark:text-amber-400 mt-0.5 shrink-0"></i>
                                <span>
                                    <span class="block text-sm font-bold text-slate-800 dark:text-neutral-100">Lembaga / Yayasan Sosial</span>
                                    <span class="block text-xs text-slate-500 dark:text-neutral-400 mt-0.5">Pendaftaran panti asuhan, yayasan, atau lembaga penerima manfaat.</span>
                                </span>
                            </span>
                            <i class="ti ti-arrow-right text-amber-600 dark:text-amber-400 group-hover:translate-x-1 transition-transform shrink-0"></i>
                        </a>
                    </div>
                    <div class="mt-auto pt-5 text-right">
                        <a href="{{ route('portal-mustahik.login') }}" class="text-xs font-bold text-amber-700 dark:text-amber-400 hover:underline">
                            Sudah punya akun Mustahik? Masuk ke Portal &rarr;
                        </a>
                    </div>
                </div>
            </div>

            <div class="mt-8 text-center text-sm text-slate-500 dark:text-neutral-400">
                Sudah mendaftar? Lacak status pendaftaran dengan kode registrasi atau masuk lewat portal akun Anda.
                <a href="{{ route('landing') }}" class="font-semibold text-emerald-700 dark:text-emerald-400 hover:underline">Kembali ke Beranda</a>
            </div>
        </div>
    </section>

</x-landing-layout>
