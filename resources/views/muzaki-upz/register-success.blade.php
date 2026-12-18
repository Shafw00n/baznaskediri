<x-landing-layout
    title="Pendaftaran Berhasil Dikirim | BAZNAS Kota Kediri"
    metaDescription="Konfirmasi pendaftaran Muzaki UPZ BAZNAS Kota Kediri."
    :settings="$settings"
>

    <section class="py-16 sm:py-20 bg-slate-50 dark:bg-neutral-900/60 min-h-[80vh] flex items-center justify-center">
        <div class="max-w-lg w-full mx-auto px-4 sm:px-6">

            <div class="bg-white dark:bg-neutral-900 rounded-3xl border border-slate-200 dark:border-neutral-800 shadow-xl overflow-hidden text-center p-8 sm:p-10">

                <div class="w-20 h-20 rounded-full bg-emerald-100 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 mx-auto flex items-center justify-center text-4xl text-emerald-600 dark:text-emerald-400 mb-6 animate-bounce">
                    <i class="ti ti-check"></i>
                </div>

                <span class="inline-block px-3.5 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-amber-100 text-amber-800 dark:bg-amber-900/50 dark:text-amber-300 mb-3">
                    Menunggu Verifikasi Admin
                </span>

                <h1 class="font-display font-extrabold text-2xl sm:text-3xl text-slate-900 dark:text-white mb-2">
                    Alhamdulillah, Formulir Terkirim!
                </h1>

                <p class="text-xs sm:text-sm text-slate-600 dark:text-neutral-400 mb-6 leading-relaxed">
                    Terima kasih atas kesediaan Anda mendaftar sebagai <strong>Muzaki UPZ</strong> di BAZNAS Kota Kediri. Data Anda sedang dalam proses verifikasi oleh tim kami.
                </p>

                @if ($kode)
                    <div class="p-4 rounded-2xl bg-slate-50 dark:bg-neutral-800 border border-slate-200 dark:border-neutral-700 mb-6 text-left">
                        <span class="block text-[11px] font-bold text-slate-500 dark:text-neutral-400 uppercase tracking-wider mb-1">
                            Kode Registrasi Anda:
                        </span>
                        <div class="font-mono font-bold text-lg text-emerald-700 dark:text-emerald-400 flex items-center justify-between">
                            <span>{{ $kode }}</span>
                            <span class="text-xs font-sans text-slate-400">(Simpan kode ini)</span>
                        </div>
                    </div>
                @endif

                <div class="space-y-3 text-xs text-slate-500 dark:text-neutral-400 text-left bg-emerald-50/50 dark:bg-emerald-950/20 p-4 rounded-2xl border border-emerald-100 dark:border-emerald-900/40 mb-6">
                    <div class="flex items-start gap-2">
                        <i class="ti ti-check text-emerald-600 shrink-0 mt-0.5 text-sm"></i>
                        <span>Admin akan memverifikasi NIK dan kelengkapan profil Anda.</span>
                    </div>
                    <div class="flex items-start gap-2">
                        <i class="ti ti-check text-emerald-600 shrink-0 mt-0.5 text-sm"></i>
                        <span>Setelah disetujui, Nomor Pokok Wajib Zakat (NPWZ) akan otomatis diterbitkan.</span>
                    </div>
                    <div class="flex items-start gap-2">
                        <i class="ti ti-check text-emerald-600 shrink-0 mt-0.5 text-sm"></i>
                        <span>Anda dapat login menggunakan email/no HP dan kata sandi yang telah Anda daftarkan.</span>
                    </div>
                    <div class="flex items-start gap-2 pt-1 border-t border-emerald-200/60 dark:border-emerald-900/50">
                        <i class="ti ti-shield-lock text-emerald-600 shrink-0 mt-0.5 text-sm"></i>
                        <span>Data pribadi sensitif Anda disimpan secara <strong>terenkripsi</strong> sesuai Syarat &amp; Ketentuan yang telah disetujui.</span>
                    </div>
                </div>

                <div class="flex flex-col sm:flex-row gap-3">
                    <a href="{{ route('muzaki-upz.login') }}"
                       class="flex-1 py-3 px-4 rounded-xl font-bold text-sm text-white bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 shadow-md transition-all inline-flex items-center justify-center gap-1.5">
                        <i class="ti ti-login text-base"></i> Masuk ke Portal
                    </a>
                    <a href="{{ route('landing') }}"
                       class="flex-1 py-3 px-4 rounded-xl font-bold text-sm text-slate-700 dark:text-neutral-200 bg-slate-100 dark:bg-neutral-800 hover:bg-slate-200 dark:hover:bg-neutral-700 transition-all inline-flex items-center justify-center gap-1.5">
                        <i class="ti ti-home text-base"></i> Beranda
                    </a>
                </div>

            </div>

        </div>
    </section>

</x-landing-layout>
