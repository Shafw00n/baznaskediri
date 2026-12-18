@props([
    'id' => 'accept_terms',
    'context' => 'pendaftaran',
])

<div x-data="{ openTerms: false }" class="mt-6">
    <div class="rounded-2xl border @error('accept_terms') border-red-300 dark:border-red-800 bg-red-50/60 dark:bg-red-950/20 @else border-emerald-200/80 dark:border-emerald-900/60 bg-emerald-50/50 dark:bg-emerald-950/20 @enderror p-4 transition-colors">
        <label for="{{ $id }}" class="flex items-start gap-3 cursor-pointer select-none">
            <input
                id="{{ $id }}"
                type="checkbox"
                name="accept_terms"
                value="1"
                required
                @checked(old('accept_terms'))
                class="mt-0.5 h-4 w-4 shrink-0 rounded border-slate-300 dark:border-neutral-600 text-emerald-600 focus:ring-emerald-500 dark:bg-neutral-800"
            >
            <span class="text-xs leading-relaxed text-slate-700 dark:text-neutral-300">
                Saya menyatakan data yang diisikan benar serta menyetujui
                <button
                    type="button"
                    @click="openTerms = true"
                    class="font-bold text-emerald-700 dark:text-emerald-400 underline decoration-emerald-500/60 underline-offset-2 hover:text-emerald-800 dark:hover:text-emerald-300"
                >
                    Syarat &amp; Ketentuan dan Kebijakan Privasi Data
                </button>
                BAZNAS Kota Kediri. Saya memahami data pribadi saya dilindungi dengan <strong>enkripsi</strong> dan menyetujui penggunaannya untuk keperluan verifikasi serta layanan resmi BAZNAS Kota Kediri.
            </span>
        </label>

        @error('accept_terms')
            <p class="mt-2 ml-7 text-xs font-medium text-red-600 dark:text-red-400 flex items-center gap-1">
                <i class="ti ti-alert-circle text-sm"></i>
                <span>{{ $message }}</span>
            </p>
        @enderror
    </div>

    {{-- Modal Syarat & Ketentuan + Kebijakan Perlindungan Data --}}
    <div
        x-show="openTerms"
        x-cloak
        x-transition.opacity
        @keydown.escape.window="openTerms = false"
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm"
        role="dialog"
        aria-modal="true"
        aria-labelledby="{{ $id }}-modal-title"
    >
        <div
            @click.outside="openTerms = false"
            class="w-full max-w-xl max-h-[85vh] flex flex-col overflow-hidden rounded-3xl bg-white dark:bg-neutral-900 border border-slate-200 dark:border-neutral-700 shadow-2xl text-left"
        >
            <div class="shrink-0 flex items-start justify-between gap-3 px-6 pt-6 pb-4 border-b border-slate-100 dark:border-neutral-800">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-400 flex items-center justify-center shrink-0">
                        <i class="ti ti-shield-lock text-xl"></i>
                    </div>
                    <div>
                        <h3 id="{{ $id }}-modal-title" class="font-display font-bold text-base sm:text-lg text-slate-900 dark:text-white">
                            Syarat &amp; Ketentuan serta Perlindungan Data
                        </h3>
                        <p class="text-[11px] text-slate-500 dark:text-neutral-400">
                            BAZNAS Kota Kediri &middot; Versi {{ \App\Support\PiiCrypto::TERMS_VERSION }}
                        </p>
                    </div>
                </div>
                <button
                    type="button"
                    @click="openTerms = false"
                    class="p-1.5 rounded-lg text-slate-400 hover:text-slate-600 dark:hover:text-neutral-200 hover:bg-slate-100 dark:hover:bg-neutral-800 transition-colors"
                    aria-label="Tutup"
                >
                    <i class="ti ti-x text-lg"></i>
                </button>
            </div>

            <div class="flex-1 min-h-0 overflow-y-auto px-6 py-4 space-y-4 text-xs sm:text-sm leading-relaxed text-slate-600 dark:text-neutral-300">
                <div class="p-3.5 rounded-2xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200/70 dark:border-emerald-900/50 text-emerald-900 dark:text-emerald-200 text-xs">
                    <div class="font-bold flex items-center gap-1.5 mb-1">
                        <i class="ti ti-lock text-sm"></i>
                        Komitmen Keamanan &amp; Enkripsi Data
                    </div>
                    Data identitas sensitif seperti NIK, Nomor HP/WhatsApp, NPWZ, NPWP, NIP, email, dan alamat disimpan menggunakan enkripsi <strong>AES-256</strong> pada sistem BAZNAS Kota Kediri dengan pembatasan hak akses petugas.
                </div>

                <div>
                    <h4 class="font-bold text-slate-900 dark:text-white mb-1">1. Tujuan Pengumpulan &amp; Penggunaan Data</h4>
                    <p>
                        Data yang Anda berikan pada formulir {{ $context }} digunakan secara khusus oleh BAZNAS Kota Kediri untuk proses verifikasi identitas, pengelolaan penghimpunan dan penyaluran Zakat, Infaq, dan Sedekah (ZIS), penerbitan nomor identitas (NPWZ/NRM) dan bukti setor, pengiriman notifikasi layanan resmi, serta pelaporan lembaga sesuai ketentuan perundang-undangan.
                    </p>
                </div>

                <div>
                    <h4 class="font-bold text-slate-900 dark:text-white mb-1">2. Kerahasiaan &amp; Perlindungan Data Pribadi</h4>
                    <p>
                        BAZNAS Kota Kediri menjaga kerahasiaan data pribadi Anda sesuai prinsip pelindungan data pribadi (UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi) dan tidak akan memperjualbelikan atau menyerahkan data Anda kepada pihak ketiga yang tidak berwenang.
                    </p>
                </div>

                <div>
                    <h4 class="font-bold text-slate-900 dark:text-white mb-1">3. Keakuratan Informasi &amp; Persetujuan</h4>
                    <p>
                        Dengan mencentang persetujuan ini, Anda menyatakan bahwa seluruh informasi dan dokumen yang disampaikan adalah benar, sah, dan dapat dipertanggungjawabkan, serta memberikan izin kepada BAZNAS Kota Kediri untuk memproses data tersebut untuk keperluan layanan ZIS.
                    </p>
                </div>
            </div>

            <div class="shrink-0 px-6 pb-6 pt-4 border-t border-slate-100 dark:border-neutral-800 flex flex-col-reverse sm:flex-row justify-end gap-2.5 bg-white dark:bg-neutral-900">
                <button
                    type="button"
                    @click="openTerms = false"
                    class="px-4 py-2 rounded-xl border border-slate-300 dark:border-neutral-700 text-xs font-semibold text-slate-700 dark:text-neutral-300 hover:bg-slate-50 dark:hover:bg-neutral-800 transition-colors"
                >
                    Tutup
                </button>
                <button
                    type="button"
                    @click="document.getElementById('{{ $id }}').checked = true; openTerms = false;"
                    class="px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm transition-colors inline-flex items-center justify-center gap-1.5"
                >
                    <i class="ti ti-check text-sm"></i>
                    Saya Mengerti &amp; Setuju
                </button>
            </div>
        </div>
    </div>
</div>
