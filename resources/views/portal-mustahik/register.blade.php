<x-landing-layout
    title="Daftar Portal Mustahik | BAZNAS Kota Kediri"
    metaDescription="Daftar akun Portal Mustahik BAZNAS Kota Kediri untuk mengajukan dan memantau status permohonan bantuan ZIS."
    :settings="$settings"
>

    <section class="relative bg-gradient-to-br from-emerald-950 via-emerald-900 to-teal-800 overflow-hidden">
        <div class="absolute inset-0 dot-pattern-dark"></div>
        <div class="relative max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-14 lg:py-16 text-center">
            <div class="inline-flex items-center px-4 py-1.5 rounded-full bg-amber-400/20 border border-amber-300/30 text-amber-200 text-xs font-bold uppercase tracking-widest mb-4">
                <i class="ti ti-heart-handshake mr-1.5"></i> Portal Mustahik BAZNAS Kota Kediri
            </div>
            <h1 class="font-display font-extrabold text-3xl lg:text-4xl text-white">Daftar Akun Mustahik</h1>
            <p class="mt-3 text-emerald-100 text-sm max-w-2xl mx-auto">
                Setelah mendaftar, Anda langsung masuk ke <strong>Dashboard Mustahik</strong> untuk mengajukan bantuan serta memantau status verifikasi dan penyaluran secara transparan.
            </p>
        </div>
    </section>

    <section class="py-14 bg-slate-50 dark:bg-neutral-900/60"
             x-data="{
                 wilayah: @js($wilayahData),
                 kecamatan: @js(old('kecamatan', '')),
                 kelurahan: @js(old('kelurahan', '')),
                 get kelurahanOptions() {
                     return Object.keys(this.wilayah[this.kecamatan] || {});
                 }
             }">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">

            <div class="mb-6 p-4 rounded-2xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800 text-xs sm:text-sm text-amber-900 dark:text-amber-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-start gap-3">
                    <i class="ti ti-alert-triangle text-xl shrink-0 mt-0.5 text-amber-600 dark:text-amber-400"></i>
                    <div>
                        <p class="font-bold">Khusus Warga Kota Kediri (Bukan Ibnu Sabil / Musafir)</p>
                        <p class="mt-0.5 text-xs leading-relaxed">
                            Pendaftaran Portal Mustahik tidak melayani pengajuan <strong>Ibnu Sabil</strong>. Jika Anda musafir yang saat ini berada di <strong>Kota Kediri</strong> (bukan daerah lain), silakan hubungi petugas langsung via WhatsApp resmi untuk penanganan khusus.
                        </p>
                    </div>
                </div>
                @if(!empty($settings['contact_whatsapp']))
                    <a href="https://wa.me/{{ $settings['contact_whatsapp'] }}?text={{ urlencode('Assalamualaikum, saya musafir (Ibnu Sabil) yang saat ini sedang berada di Kota Kediri dan membutuhkan penanganan bantuan BAZNAS Kota Kediri.') }}"
                       target="_blank"
                       class="shrink-0 inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition-all">
                        <i class="ti ti-brand-whatsapp text-base"></i>
                        <span>WA Ibnu Sabil</span>
                    </a>
                @endif
            </div>

            @if ($errors->any())
                <div class="mb-6 p-4 bg-red-100 dark:bg-red-900/40 border border-red-300 dark:border-red-800 text-red-800 dark:text-red-300 rounded-2xl text-sm">
                    <strong class="block mb-1">Periksa kembali isian Anda:</strong>
                    <ul class="list-disc list-inside space-y-0.5 text-xs">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('portal-mustahik.register.store') }}" enctype="multipart/form-data"
                  class="bg-white dark:bg-neutral-900 rounded-3xl border border-slate-200 dark:border-neutral-700 shadow-lg p-6 sm:p-8 space-y-6">
                @csrf

                <div>
                    <h2 class="font-display font-bold text-lg text-slate-900 dark:text-white flex items-center gap-2 mb-4">
                        <i class="ti ti-id-badge-2 text-xl text-emerald-600 dark:text-emerald-400"></i>
                        Identitas &amp; Akun Login
                    </h2>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold text-slate-700 dark:text-neutral-300 mb-1.5">Nama Lengkap (sesuai KTP) *</label>
                            <input type="text" name="nama" value="{{ old('nama') }}" required maxlength="255"
                                   class="w-full px-4 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 outline-none">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-neutral-300 mb-1.5">NIK (16 Digit) *</label>
                            <input type="text" name="nik" value="{{ old('nik') }}" required maxlength="16" pattern="\d{16}" inputmode="numeric" placeholder="3571xxxxxxxxxxxx"
                                   class="w-full px-4 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm font-mono focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 outline-none">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-neutral-300 mb-1.5">No. HP / WhatsApp *</label>
                            <input type="text" name="no_hp" value="{{ old('no_hp') }}" required maxlength="20" placeholder="08xxxxxxxxxx"
                                   class="w-full px-4 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 outline-none">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-neutral-300 mb-1.5">Email (untuk Login) *</label>
                            <input type="email" name="email" value="{{ old('email') }}" required maxlength="255" placeholder="nama@email.com"
                                   class="w-full px-4 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 outline-none">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-neutral-300 mb-1.5">Jenis Kelamin *</label>
                            <select name="jenis_kelamin" required
                                    class="w-full px-4 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 outline-none">
                                <option value="">— Pilih —</option>
                                <option value="L" @selected(old('jenis_kelamin') === 'L')>Laki-laki</option>
                                <option value="P" @selected(old('jenis_kelamin') === 'P')>Perempuan</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-neutral-300 mb-1.5">Kata Sandi (min. 8 karakter) *</label>
                            <input type="password" name="password" required minlength="8" placeholder="••••••••"
                                   class="w-full px-4 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 outline-none">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-neutral-300 mb-1.5">Konfirmasi Kata Sandi *</label>
                            <input type="password" name="password_confirmation" required minlength="8" placeholder="••••••••"
                                   class="w-full px-4 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 outline-none">
                        </div>
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-100 dark:border-neutral-800">
                    <h2 class="font-display font-bold text-lg text-slate-900 dark:text-white flex items-center gap-2 mb-4">
                        <i class="ti ti-map-pin text-xl text-emerald-600 dark:text-emerald-400"></i>
                        Domisili &amp; Pekerjaan
                    </h2>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-neutral-300 mb-1.5">Kecamatan (Kota Kediri)</label>
                            <select name="kecamatan" x-model="kecamatan" @change="kelurahan = ''"
                                    class="w-full px-4 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 outline-none">
                                <option value="">— Pilih Kecamatan —</option>
                                @foreach ($kecamatanList as $kec)
                                    <option value="{{ $kec }}">{{ $kec }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-neutral-300 mb-1.5">Kelurahan</label>
                            <select name="kelurahan" x-model="kelurahan"
                                    class="w-full px-4 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 outline-none">
                                <option value="">— Pilih Kelurahan —</option>
                                <template x-for="kel in kelurahanOptions" :key="kel">
                                    <option :value="kel" x-text="kel"></option>
                                </template>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-neutral-300 mb-1.5">RT / RW</label>
                            <div class="grid grid-cols-2 gap-2">
                                <input type="text" name="rt" value="{{ old('rt') }}" maxlength="10" placeholder="RT"
                                       class="w-full px-3 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm outline-none">
                                <input type="text" name="rw" value="{{ old('rw') }}" maxlength="10" placeholder="RW"
                                       class="w-full px-3 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm outline-none">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-neutral-300 mb-1.5">Pekerjaan</label>
                            <input type="text" name="pekerjaan" value="{{ old('pekerjaan') }}" maxlength="100" placeholder="Contoh: Buruh / Pedagang / Ibu Rumah Tangga"
                                   class="w-full px-4 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm outline-none">
                        </div>

                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold text-slate-700 dark:text-neutral-300 mb-1.5">Alamat Lengkap *</label>
                            <textarea name="alamat" rows="2" required maxlength="1000" placeholder="Nama jalan, nomor rumah, gang..."
                                      class="w-full px-4 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 outline-none">{{ old('alamat') }}</textarea>
                        </div>
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-100 dark:border-neutral-800">
                    <h2 class="font-display font-bold text-lg text-slate-900 dark:text-white flex items-center gap-2 mb-1">
                        <i class="ti ti-file-certificate text-xl text-emerald-600 dark:text-emerald-400"></i>
                        Dokumen Pembuktian (Wajib)
                    </h2>
                    <p class="text-xs text-slate-500 dark:text-neutral-400 mb-4">
                        Unggah foto/hasil scan KTP, Kartu Keluarga (KK), dan Surat Keterangan Tidak Mampu (SKTM) untuk verifikasi faktual oleh petugas BAZNAS (PDF/JPG/PNG, maks. 3 MB).
                    </p>

                    <div class="grid gap-4 sm:grid-cols-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-neutral-300 mb-1.5">Foto / Scan KTP *</label>
                            <input type="file" name="ktp" required accept=".pdf,.jpg,.jpeg,.png"
                                   class="block w-full text-xs text-slate-500 file:mr-2.5 file:py-2 file:px-3 file:rounded-xl file:border-0 file:bg-emerald-50 dark:file:bg-emerald-950/60 file:text-emerald-700 dark:file:text-emerald-300 file:font-semibold">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-neutral-300 mb-1.5">Foto / Scan KK *</label>
                            <input type="file" name="kk" required accept=".pdf,.jpg,.jpeg,.png"
                                   class="block w-full text-xs text-slate-500 file:mr-2.5 file:py-2 file:px-3 file:rounded-xl file:border-0 file:bg-emerald-50 dark:file:bg-emerald-950/60 file:text-emerald-700 dark:file:text-emerald-300 file:font-semibold">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-neutral-300 mb-1.5">Scan SKTM (Kelurahan) *</label>
                            <input type="file" name="sktm" required accept=".pdf,.jpg,.jpeg,.png"
                                   class="block w-full text-xs text-slate-500 file:mr-2.5 file:py-2 file:px-3 file:rounded-xl file:border-0 file:bg-emerald-50 dark:file:bg-emerald-950/60 file:text-emerald-700 dark:file:text-emerald-300 file:font-semibold">
                        </div>
                    </div>
                </div>

                <x-terms-consent-checkbox id="accept_terms_portal_mustahik" context="pendaftaran akun Portal Mustahik" />

                <div class="pt-4 flex flex-col sm:flex-row items-center justify-between gap-4 border-t border-slate-100 dark:border-neutral-800">
                    <a href="{{ route('portal-mustahik.login') }}"
                       class="text-xs font-semibold text-slate-500 dark:text-neutral-400 hover:text-emerald-600 transition-colors inline-flex items-center gap-1">
                        <i class="ti ti-arrow-left"></i> Sudah punya akun? Masuk di sini
                    </a>

                    <button type="submit"
                            class="w-full sm:w-auto px-8 py-3.5 bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white font-bold text-sm rounded-xl shadow-lg shadow-emerald-700/20 transition-all inline-flex items-center justify-center gap-2">
                        <i class="ti ti-user-plus text-base"></i>
                        <span>Daftar &amp; Masuk ke Dashboard</span>
                    </button>
                </div>
            </form>
        </div>
    </section>

</x-landing-layout>
