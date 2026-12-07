<x-landing-layout
    title="Daftar Muzaki & Mustahik | BAZNAS Kota Kediri"
    metaDescription="Daftarkan diri sebagai muzaki (pembayar zakat) atau mustahik (penerima zakat) BAZNAS Kota Kediri — perorangan atau lembaga."
    :settings="$settings"
>

    <section class="relative bg-gradient-to-br from-emerald-950 via-emerald-900 to-emerald-700 overflow-hidden">
        <div class="absolute inset-0 dot-pattern-dark"></div>
        <div class="relative max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-16 lg:py-20 text-center">
            <div class="inline-flex items-center px-4 py-1.5 rounded-full bg-emerald-600/40 border border-emerald-500/40 text-emerald-200 text-xs font-bold uppercase tracking-widest mb-4">
                <i class="ti ti-user-plus mr-1.5"></i> Pendaftaran Online
            </div>
            <h1 class="font-display font-extrabold text-3xl lg:text-4xl text-white">Daftar Sebagai Muzaki / Mustahik</h1>
            <p class="mt-3 text-emerald-100 text-base max-w-2xl mx-auto">Pilih jenis pendaftaran. Data akan diverifikasi oleh admin BAZNAS Kota Kediri sebelum diaktifkan.</p>
        </div>
    </section>

    <section class="py-16 bg-slate-50 dark:bg-neutral-900/60">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            {{-- Featured Card: Muzaki UPZ --}}
            <div class="mb-8 rounded-3xl bg-gradient-to-r from-emerald-800 via-emerald-700 to-teal-800 p-6 sm:p-8 text-white shadow-xl flex flex-col md:flex-row md:items-center justify-between gap-6">
                <div class="space-y-2">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/20 text-xs font-bold uppercase tracking-wider text-amber-300">
                        <i class="ti ti-shield-check text-sm"></i> Portal Khusus Muzaki UPZ
                    </span>
                    <h3 class="font-display font-black text-xl sm:text-2xl text-white">
                        Daftar Sebagai Muzaki UPZ (Donatur Terdaftar)
                    </h3>
                    <p class="text-xs sm:text-sm text-emerald-100 max-w-xl leading-relaxed">
                        Miliki akun login pribadi untuk memantau riwayat kas masuk ZIS, cetak kuitansi resmi ber-NPWZ, dan terdata di Unit Pengumpul Zakat BAZNAS Kota Kediri.
                    </p>
                </div>
                <div class="flex flex-col sm:flex-row gap-3 shrink-0">
                    <a href="{{ route('muzaki-upz.register') }}"
                       class="px-5 py-3 rounded-2xl bg-amber-400 hover:bg-amber-300 text-slate-900 font-bold text-xs uppercase tracking-wider shadow-md transition-all text-center flex items-center justify-center gap-2">
                        <i class="ti ti-user-plus text-base"></i> Daftar Muzaki UPZ
                    </a>
                    <a href="{{ route('muzaki-upz.login') }}"
                       class="px-5 py-3 rounded-2xl bg-white/15 hover:bg-white/25 border border-white/20 text-white font-bold text-xs uppercase tracking-wider transition-all text-center flex items-center justify-center gap-2">
                        <i class="ti ti-login text-base"></i> Masuk Akun UPZ
                    </a>
                </div>
            </div>

            <div class="grid gap-6 md:grid-cols-2">
                {{-- Muzaki --}}
                <div class="reveal bg-white dark:bg-neutral-900 rounded-3xl border border-slate-200 dark:border-neutral-700 shadow-lg p-6 sm:p-8">
                    <div class="w-12 h-12 rounded-2xl bg-emerald-100 dark:bg-emerald-900/40 text-emerald-700 dark:text-emerald-400 flex items-center justify-center mb-4">
                        <i class="ti ti-wallet text-2xl"></i>
                    </div>
                    <h2 class="font-display font-bold text-xl text-slate-900 dark:text-neutral-100">Muzaki</h2>
                    <p class="mt-2 text-sm text-slate-500 dark:text-neutral-400">Membayar zakat, infaq, dan sedekah melalui BAZNAS. Daftar untuk menjadi donatur tetap.</p>
                    <div class="mt-6 space-y-3">
                        <a href="{{ route('public.registrasi.form', ['tipe' => 'muzaki', 'kategori' => 'perorangan']) }}"
                           class="flex items-center justify-between px-5 py-3.5 rounded-2xl border border-slate-200 dark:border-neutral-700 hover:border-emerald-400 dark:hover:border-emerald-600 hover:bg-emerald-50 dark:hover:bg-emerald-900/30 transition-all group">
                            <span class="flex items-center gap-3 text-sm font-semibold text-slate-700 dark:text-neutral-300">
                                <i class="ti ti-user text-lg text-emerald-600 dark:text-emerald-400"></i> Perorangan
                            </span>
                            <i class="ti ti-arrow-right text-emerald-600 dark:text-emerald-400 group-hover:translate-x-1 transition-transform"></i>
                        </a>
                        <a href="{{ route('public.registrasi.form', ['tipe' => 'muzaki', 'kategori' => 'lembaga']) }}"
                           class="flex items-center justify-between px-5 py-3.5 rounded-2xl border border-slate-200 dark:border-neutral-700 hover:border-emerald-400 dark:hover:border-emerald-600 hover:bg-emerald-50 dark:hover:bg-emerald-900/30 transition-all group">
                            <span class="flex items-center gap-3 text-sm font-semibold text-slate-700 dark:text-neutral-300">
                                <i class="ti ti-building-bank text-lg text-emerald-600 dark:text-emerald-400"></i> Lembaga / Perusahaan
                            </span>
                            <i class="ti ti-arrow-right text-emerald-600 dark:text-emerald-400 group-hover:translate-x-1 transition-transform"></i>
                        </a>
                    </div>
                </div>

                {{-- Mustahik --}}
                <div class="reveal bg-white dark:bg-neutral-900 rounded-3xl border border-slate-200 dark:border-neutral-700 shadow-lg p-6 sm:p-8" style="transition-delay:0.1s">
                    <div class="w-12 h-12 rounded-2xl bg-amber-100 dark:bg-amber-900/40 text-amber-600 dark:text-amber-400 flex items-center justify-center mb-4">
                        <i class="ti ti-heart-handshake text-2xl"></i>
                    </div>
                    <h2 class="font-display font-bold text-xl text-slate-900 dark:text-neutral-100">Mustahik</h2>
                    <p class="mt-2 text-sm text-slate-500 dark:text-neutral-400">Berhak menerima zakat. Daftar agar terdata sebagai penerima bantuan BAZNAS.</p>
                    <div class="mt-6 space-y-3">
                        <a href="{{ route('public.registrasi.form', ['tipe' => 'mustahik', 'kategori' => 'perorangan']) }}"
                           class="flex items-center justify-between px-5 py-3.5 rounded-2xl border border-slate-200 dark:border-neutral-700 hover:border-amber-400 dark:hover:border-amber-600 hover:bg-amber-50 dark:hover:bg-amber-900/30 transition-all group">
                            <span class="flex items-center gap-3 text-sm font-semibold text-slate-700 dark:text-neutral-300">
                                <i class="ti ti-user text-lg text-amber-600 dark:text-amber-400"></i> Perorangan
                            </span>
                            <i class="ti ti-arrow-right text-amber-600 dark:text-amber-400 group-hover:translate-x-1 transition-transform"></i>
                        </a>
                        <a href="{{ route('public.registrasi.form', ['tipe' => 'mustahik', 'kategori' => 'lembaga']) }}"
                           class="flex items-center justify-between px-5 py-3.5 rounded-2xl border border-slate-200 dark:border-neutral-700 hover:border-amber-400 dark:hover:border-amber-600 hover:bg-amber-50 dark:hover:bg-amber-900/30 transition-all group">
                            <span class="flex items-center gap-3 text-sm font-semibold text-slate-700 dark:text-neutral-300">
                                <i class="ti ti-building-bank text-lg text-amber-600 dark:text-amber-400"></i> Lembaga / Yayasan
                            </span>
                            <i class="ti ti-arrow-right text-amber-600 dark:text-amber-400 group-hover:translate-x-1 transition-transform"></i>
                        </a>
                    </div>
                </div>
            </div>

            <div class="mt-8 text-center text-sm text-slate-500 dark:text-neutral-400">
                Sudah mendaftar? Lacak lewat kode pendaftaran yang dikirim saat submit.
                <a href="{{ route('landing') }}" class="font-semibold text-emerald-700 dark:text-emerald-400 hover:underline">Kembali ke Beranda</a>
            </div>
        </div>
    </section>

</x-landing-layout>