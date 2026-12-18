<x-landing-layout
    title="Pendaftaran Muzaki UPZ | BAZNAS Kota Kediri"
    metaDescription="Formulir pendaftaran akun donatur Muzaki UPZ resmi BAZNAS Kota Kediri."
    :settings="$settings"
>

    {{-- Hero Header --}}
    <section class="relative bg-gradient-to-br from-emerald-950 via-emerald-900 to-teal-800 overflow-hidden text-white">
        <div class="absolute inset-0 bg-[radial-gradient(#10b981_1px,transparent_1px)] [background-size:24px_24px] opacity-20 pointer-events-none"></div>
        <div class="relative max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-14 lg:py-16 text-center">
            <div class="inline-flex items-center px-4 py-1.5 rounded-full bg-emerald-500/20 border border-emerald-400/30 text-emerald-200 text-xs font-bold uppercase tracking-widest mb-4 backdrop-blur-sm">
                <i class="ti ti-user-plus mr-1.5 text-base"></i> Pendaftaran Akun Muzaki
            </div>
            <h1 class="font-display font-extrabold text-3xl sm:text-4xl lg:text-5xl tracking-tight">
                Registrasi Dashboard Muzaki
            </h1>
            <p class="mt-4 text-emerald-100 text-sm sm:text-base max-w-2xl mx-auto leading-relaxed">
                Pilih jenis pendaftaran sebagai Donatur Perorangan (mandiri) atau Lembaga / Instansi / Bendahara UPZ untuk mengelola zakat dan anggota melalui Dashboard Muzaki.
            </p>
        </div>
    </section>

    {{-- Main Form Container --}}
    <section class="py-12 sm:py-16 bg-slate-50 dark:bg-neutral-900/60">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">

            {{-- Error Summary Alert --}}
            @if ($errors->any())
                <div class="mb-8 p-5 bg-red-50 dark:bg-red-950/40 border border-red-200 dark:border-red-800 text-red-800 dark:text-red-300 rounded-2xl text-sm shadow-sm">
                    <div class="flex items-center gap-2 font-bold mb-2">
                        <i class="ti ti-alert-triangle text-lg text-red-600"></i>
                        <span>Mohon periksa kembali isian formulir:</span>
                    </div>
                    <ul class="list-disc list-inside space-y-1 text-xs">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('muzaki-upz.register.store') }}"
                  x-data="{ kategori: @js(old('kategori', $kategori ?? 'perorangan')) }"
                  class="bg-white dark:bg-neutral-900 rounded-3xl border border-slate-200 dark:border-neutral-800 shadow-xl p-6 sm:p-10 space-y-8">
                @csrf

                {{-- Pilihan Jenis Akun Muzaki --}}
                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-neutral-300 uppercase tracking-wider mb-3">
                        Pilih Kategori Pendaftaran Muzaki <span class="text-red-500">*</span>
                    </label>
                    <div class="grid sm:grid-cols-2 gap-3.5">
                        <label class="flex items-start gap-3 p-4 rounded-2xl border cursor-pointer transition-all"
                               :class="kategori === 'perorangan' ? 'border-emerald-600 bg-emerald-50/70 dark:bg-emerald-950/40 ring-2 ring-emerald-500/20' : 'border-slate-200 dark:border-neutral-700'">
                            <input type="radio" name="kategori" value="perorangan" x-model="kategori" class="mt-1 text-emerald-600 focus:ring-emerald-500">
                            <div>
                                <span class="block font-bold text-sm text-slate-900 dark:text-white">Perorangan (Mandiri)</span>
                                <span class="block text-xs text-slate-500 dark:text-neutral-400 mt-0.5">Donatur pribadi tidak terikat lembaga. Punya dashboard pribadi untuk setor &amp; pantau donasi.</span>
                            </div>
                        </label>
                        <label class="flex items-start gap-3 p-4 rounded-2xl border cursor-pointer transition-all"
                               :class="kategori === 'lembaga' ? 'border-emerald-600 bg-emerald-50/70 dark:bg-emerald-950/40 ring-2 ring-emerald-500/20' : 'border-slate-200 dark:border-neutral-700'">
                            <input type="radio" name="kategori" value="lembaga" x-model="kategori" class="mt-1 text-emerald-600 focus:ring-emerald-500">
                            <div>
                                <span class="block font-bold text-sm text-slate-900 dark:text-white">Lembaga / Instansi (Bendahara UPZ)</span>
                                <span class="block text-xs text-slate-500 dark:text-neutral-400 mt-0.5">Perusahaan/Dinas/UPZ — memiliki fitur Input Massal untuk mendaftarkan &amp; menyetor ZIS anggota muslim.</span>
                            </div>
                        </label>
                    </div>
                </div>

                {{-- Bagian 1: Data Akun Login --}}
                <div>
                    <div class="flex items-center gap-2.5 pb-3 border-b border-slate-100 dark:border-neutral-800 mb-5">
                        <div class="w-8 h-8 rounded-lg bg-emerald-100 dark:bg-emerald-900/50 text-emerald-700 dark:text-emerald-300 flex items-center justify-center font-bold">
                            1
                        </div>
                        <div>
                            <h2 class="font-display font-bold text-base sm:text-lg text-slate-900 dark:text-white leading-tight">
                                Akun Login Portal Muzaki
                            </h2>
                            <p class="text-xs text-slate-500 dark:text-neutral-400"
                               x-text="kategori === 'lembaga' ? 'Akun pengelola / bendahara instansi untuk login ke Dashboard Muzaki Lembaga' : 'Digunakan untuk masuk ke Dashboard Muzaki pribadi Anda'"></p>
                        </div>
                    </div>

                    <div class="grid gap-5 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold text-slate-700 dark:text-neutral-300 uppercase tracking-wider mb-1.5">
                                <span x-text="kategori === 'lembaga' ? 'Nama Bendahara / Penanggung Jawab' : 'Nama Lengkap'">Nama Lengkap</span> <span class="text-red-500">*</span>
                            </label>
                            <input type="text" name="nama" value="{{ old('nama') }}" required
                                   placeholder="Contoh: H. Ahmad Fauzi, S.Pd."
                                   class="w-full px-4 py-2.5 bg-slate-50 dark:bg-neutral-800 border border-slate-200 dark:border-neutral-700 focus:bg-white focus:border-emerald-600 focus:ring-2 focus:ring-emerald-500/20 rounded-xl text-sm transition-all outline-none">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-neutral-300 uppercase tracking-wider mb-1.5">
                                Email Aktif <span class="text-red-500">*</span>
                            </label>
                            <input type="email" name="email" value="{{ old('email') }}" required
                                   placeholder="nama@email.com"
                                   class="w-full px-4 py-2.5 bg-slate-50 dark:bg-neutral-800 border border-slate-200 dark:border-neutral-700 focus:bg-white focus:border-emerald-600 focus:ring-2 focus:ring-emerald-500/20 rounded-xl text-sm transition-all outline-none">
                            <span class="text-[11px] text-slate-400 dark:text-neutral-500 mt-1 block">Digunakan sebagai username login & notifikasi</span>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-neutral-300 uppercase tracking-wider mb-1.5">
                                No. WhatsApp / HP <span class="text-red-500">*</span>
                            </label>
                            <input type="text" name="no_hp" value="{{ old('no_hp') }}" required
                                   placeholder="Contoh: 081234567890"
                                   class="w-full px-4 py-2.5 bg-slate-50 dark:bg-neutral-800 border border-slate-200 dark:border-neutral-700 focus:bg-white focus:border-emerald-600 focus:ring-2 focus:ring-emerald-500/20 rounded-xl text-sm transition-all outline-none">
                            <span class="text-[11px] text-slate-400 dark:text-neutral-500 mt-1 block">Bisa digunakan untuk login alternatif</span>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-neutral-300 uppercase tracking-wider mb-1.5">
                                Kata Sandi <span class="text-red-500">*</span>
                            </label>
                            <input type="password" name="password" required minlength="8"
                                   placeholder="Minimal 8 karakter"
                                   class="w-full px-4 py-2.5 bg-slate-50 dark:bg-neutral-800 border border-slate-200 dark:border-neutral-700 focus:bg-white focus:border-emerald-600 focus:ring-2 focus:ring-emerald-500/20 rounded-xl text-sm transition-all outline-none">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-neutral-300 uppercase tracking-wider mb-1.5">
                                Konfirmasi Kata Sandi <span class="text-red-500">*</span>
                            </label>
                            <input type="password" name="password_confirmation" required
                                   placeholder="Ulangi kata sandi"
                                   class="w-full px-4 py-2.5 bg-slate-50 dark:bg-neutral-800 border border-slate-200 dark:border-neutral-700 focus:bg-white focus:border-emerald-600 focus:ring-2 focus:ring-emerald-500/20 rounded-xl text-sm transition-all outline-none">
                        </div>
                    </div>
                </div>

                {{-- Bagian 2: Data Identitas & UPZ --}}
                <div>
                    <div class="flex items-center gap-2.5 pb-3 border-b border-slate-100 dark:border-neutral-800 mb-5">
                        <div class="w-8 h-8 rounded-lg bg-amber-100 dark:bg-amber-900/50 text-amber-700 dark:text-amber-300 flex items-center justify-center font-bold">
                            2
                        </div>
                        <div>
                            <h2 class="font-display font-bold text-base sm:text-lg text-slate-900 dark:text-white leading-tight">
                                Identitas Muzaki & Unit Pengumpul Zakat (UPZ)
                            </h2>
                            <p class="text-xs text-slate-500 dark:text-neutral-400">Data untuk penerbitan NPWZ dan pembukuan resmi</p>
                        </div>
                    </div>

                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-neutral-300 uppercase tracking-wider mb-1.5">
                                NIK (No. KTP) <span class="text-red-500">*</span>
                            </label>
                            <input type="text" name="nik" value="{{ old('nik') }}" maxlength="16" required
                                   placeholder="16 digit angka sesuai KTP"
                                   class="w-full px-4 py-2.5 bg-slate-50 dark:bg-neutral-800 border border-slate-200 dark:border-neutral-700 focus:bg-white focus:border-emerald-600 focus:ring-2 focus:ring-emerald-500/20 rounded-xl text-sm transition-all outline-none font-mono">
                        </div>

                        <div x-show="kategori === 'lembaga'" x-cloak>
                            <label class="block text-xs font-bold text-slate-700 dark:text-neutral-300 uppercase tracking-wider mb-1.5">
                                Nama Lembaga / Instansi / Perusahaan <span class="text-red-500">*</span>
                            </label>
                            <input type="text" name="lembaga_instansi" value="{{ old('lembaga_instansi') }}"
                                   :required="kategori === 'lembaga'"
                                   placeholder="Contoh: Dinas Pendidikan Kota Kediri / PT ..."
                                   class="w-full px-4 py-2.5 bg-slate-50 dark:bg-neutral-800 border border-slate-200 dark:border-neutral-700 focus:bg-white focus:border-emerald-600 focus:ring-2 focus:ring-emerald-500/20 rounded-xl text-sm transition-all outline-none">
                            <span class="text-[11px] text-slate-400 dark:text-neutral-500 mt-1 block">Wajib untuk akun lembaga/UPZ (dapat menginput data &amp; ZIS anggota secara massal)</span>
                        </div>

                        <div x-show="kategori === 'lembaga'" x-cloak>
                            <label class="block text-xs font-bold text-slate-700 dark:text-neutral-300 uppercase tracking-wider mb-1.5">
                                NIP Bendahara / Pegawai
                            </label>
                            <input type="text" name="nip" value="{{ old('nip') }}"
                                   placeholder="Opsional (untuk ASN/PNS/Pegawai)"
                                   class="w-full px-4 py-2.5 bg-slate-50 dark:bg-neutral-800 border border-slate-200 dark:border-neutral-700 focus:bg-white focus:border-emerald-600 focus:ring-2 focus:ring-emerald-500/20 rounded-xl text-sm transition-all outline-none font-mono">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-neutral-300 uppercase tracking-wider mb-1.5">
                                NPWP (Nomor Pokok Wajib Pajak)
                            </label>
                            <input type="text" name="npwp" value="{{ old('npwp') }}"
                                   placeholder="Opsional (untuk pengurang pajak)"
                                   class="w-full px-4 py-2.5 bg-slate-50 dark:bg-neutral-800 border border-slate-200 dark:border-neutral-700 focus:bg-white focus:border-emerald-600 focus:ring-2 focus:ring-emerald-500/20 rounded-xl text-sm transition-all outline-none font-mono">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-neutral-300 uppercase tracking-wider mb-1.5">
                                Jenis Kelamin <span class="text-red-500">*</span>
                            </label>
                            <select name="jenis_kelamin" required
                                    class="w-full px-4 py-2.5 bg-slate-50 dark:bg-neutral-800 border border-slate-200 dark:border-neutral-700 focus:bg-white focus:border-emerald-600 focus:ring-2 focus:ring-emerald-500/20 rounded-xl text-sm transition-all outline-none">
                                <option value="">-- Pilih Jenis Kelamin --</option>
                                <option value="L" {{ old('jenis_kelamin') === 'L' ? 'selected' : '' }}>Laki-laki</option>
                                <option value="P" {{ old('jenis_kelamin') === 'P' ? 'selected' : '' }}>Perempuan</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-neutral-300 uppercase tracking-wider mb-1.5">
                                Tempat Lahir
                            </label>
                            <input type="text" name="tempat_lahir" value="{{ old('tempat_lahir') }}"
                                   placeholder="Contoh: Kediri"
                                   class="w-full px-4 py-2.5 bg-slate-50 dark:bg-neutral-800 border border-slate-200 dark:border-neutral-700 focus:bg-white focus:border-emerald-600 focus:ring-2 focus:ring-emerald-500/20 rounded-xl text-sm transition-all outline-none">
                        </div>

                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold text-slate-700 dark:text-neutral-300 uppercase tracking-wider mb-1.5">
                                Tanggal Lahir
                            </label>
                            <input type="date" name="tanggal_lahir" value="{{ old('tanggal_lahir') }}"
                                   class="w-full px-4 py-2.5 bg-slate-50 dark:bg-neutral-800 border border-slate-200 dark:border-neutral-700 focus:bg-white focus:border-emerald-600 focus:ring-2 focus:ring-emerald-500/20 rounded-xl text-sm transition-all outline-none">
                        </div>

                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold text-slate-700 dark:text-neutral-300 uppercase tracking-wider mb-1.5">
                                Alamat Rumah Lengkap <span class="text-red-500">*</span>
                            </label>
                            <textarea name="alamat_rumah" rows="3" required
                                      placeholder="Nama jalan, RT/RW, Kelurahan, Kecamatan, Kota..."
                                      class="w-full px-4 py-2.5 bg-slate-50 dark:bg-neutral-800 border border-slate-200 dark:border-neutral-700 focus:bg-white focus:border-emerald-600 focus:ring-2 focus:ring-emerald-500/20 rounded-xl text-sm transition-all outline-none">{{ old('alamat_rumah') }}</textarea>
                        </div>
                    </div>
                </div>

                {{-- Ketentuan / Notice --}}
                <div class="p-4 rounded-2xl bg-slate-50 dark:bg-neutral-800/60 border border-slate-200 dark:border-neutral-700 text-xs text-slate-600 dark:text-neutral-300 space-y-1.5">
                    <div class="flex items-center gap-1.5 font-bold text-emerald-700 dark:text-emerald-400">
                        <i class="ti ti-info-circle text-base"></i> Informasi Proses Verifikasi:
                    </div>
                    <p>Setelah formulir ini dikirimkan, petugas admin BAZNAS Kota Kediri akan memvalidasi data Anda. Setelah disetujui, akun akan aktif dan Nomor Pokok Wajib Zakat (NPWZ) resmi akan diterbitkan otomatis.</p>
                </div>

                <x-terms-consent-checkbox id="accept_terms_upz_reg" context="pendaftaran akun Muzaki UPZ" />

                {{-- Action Buttons --}}
                <div class="pt-4 flex flex-col sm:flex-row items-center justify-between gap-4 border-t border-slate-100 dark:border-neutral-800">
                    <a href="{{ route('muzaki-upz.login') }}"
                       class="text-xs font-semibold text-slate-500 dark:text-neutral-400 hover:text-emerald-600 transition-colors inline-flex items-center gap-1">
                        <i class="ti ti-arrow-left"></i> Sudah punya akun? Masuk di sini
                    </a>

                    <button type="submit"
                            class="w-full sm:w-auto px-8 py-3.5 bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white font-bold text-sm rounded-xl shadow-lg shadow-emerald-700/20 transition-all inline-flex items-center justify-center gap-2">
                        <i class="ti ti-send text-base"></i>
                        <span>Kirim Pendaftaran Akun Muzaki</span>
                    </button>
                </div>

            </form>

        </div>
    </section>

</x-landing-layout>
