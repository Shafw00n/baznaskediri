<x-muzaki-upz-layout title="Pengaturan Profil Muzaki UPZ">

    <div class="max-w-3xl mx-auto py-2">

        {{-- Page Header --}}
        <div class="mb-6">
            <h1 class="font-display font-black text-2xl sm:text-3xl text-slate-900 dark:text-white">
                Profil & Pengaturan Akun
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 dark:text-neutral-400 mt-1">
                Kelola data profil Muzaki UPZ dan keamanan akun login Anda.
            </p>
        </div>

        @if ($errors->any())
            <div class="mb-6 p-4 bg-red-50 dark:bg-red-950/40 border border-red-200 dark:border-red-800 text-red-800 dark:text-red-300 rounded-2xl text-xs space-y-1">
                <span class="font-bold">Terjadi kesalahan pada isian form:</span>
                <ul class="list-disc list-inside">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('muzaki-upz.profil.update') }}"
              class="bg-white dark:bg-neutral-800 rounded-3xl border border-slate-200 dark:border-neutral-700 shadow-sm p-6 sm:p-8 space-y-8">
            @csrf
            @method('PUT')

            {{-- 1. Identitas Pokok (Sebagian Readonly) --}}
            <div>
                <h3 class="font-display font-bold text-sm text-slate-900 dark:text-white pb-3 border-b border-slate-100 dark:border-neutral-700 mb-4 flex items-center gap-2">
                    <i class="ti ti-id-badge text-emerald-600"></i>
                    Identitas Resmi Muzaki
                </h3>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                    <div>
                        <label class="block font-bold text-slate-500 dark:text-neutral-400 uppercase tracking-wider text-[11px] mb-1">
                            NPWZ (Nomor Pokok Wajib Zakat)
                        </label>
                        <input type="text" value="{{ $muzaki?->npwz ?? 'Belum terbit' }}" readonly
                               class="w-full px-3.5 py-2.5 bg-slate-100 dark:bg-neutral-900 border border-slate-200 dark:border-neutral-700 rounded-xl text-xs font-mono font-bold text-emerald-700 dark:text-emerald-400 cursor-not-allowed">
                    </div>

                    <div>
                        <label class="block font-bold text-slate-500 dark:text-neutral-400 uppercase tracking-wider text-[11px] mb-1">
                            NIK (No. KTP)
                        </label>
                        <input type="text" value="{{ $muzaki?->nik ?? '-' }}" readonly
                               class="w-full px-3.5 py-2.5 bg-slate-100 dark:bg-neutral-900 border border-slate-200 dark:border-neutral-700 rounded-xl text-xs font-mono text-slate-600 dark:text-neutral-400 cursor-not-allowed">
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block font-bold text-slate-700 dark:text-neutral-300 uppercase tracking-wider text-[11px] mb-1">
                            Nama Lengkap <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="nama" value="{{ old('nama', $muzaki?->nama ?? $user->name) }}" required
                               class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-neutral-900 border border-slate-200 dark:border-neutral-700 focus:bg-white focus:border-emerald-600 rounded-xl text-xs outline-none">
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 dark:text-neutral-300 uppercase tracking-wider text-[11px] mb-1">
                            Email Akun (untuk login) <span class="text-red-500">*</span>
                        </label>
                        <input type="email" name="email" value="{{ old('email', $user->email) }}" required
                               class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-neutral-900 border border-slate-200 dark:border-neutral-700 focus:bg-white focus:border-emerald-600 rounded-xl text-xs outline-none">
                        <span class="block text-[10px] text-slate-400 dark:text-neutral-500 mt-1">Mengubah email login membutuhkan verifikasi Kata Sandi Saat Ini di bawah.</span>
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 dark:text-neutral-300 uppercase tracking-wider text-[11px] mb-1">
                            No. WhatsApp / HP <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="no_hp" value="{{ old('no_hp', $muzaki?->no_hp ?? '') }}" required
                               class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-neutral-900 border border-slate-200 dark:border-neutral-700 focus:bg-white focus:border-emerald-600 rounded-xl text-xs outline-none">
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 dark:text-neutral-300 uppercase tracking-wider text-[11px] mb-1">
                            Lembaga / Instansi UPZ
                        </label>
                        <input type="text" name="lembaga_instansi" value="{{ old('lembaga_instansi', $muzaki?->lembaga_instansi ?? '') }}"
                               placeholder="Contoh: Dinas Pendidikan Kota Kediri"
                               class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-neutral-900 border border-slate-200 dark:border-neutral-700 focus:bg-white focus:border-emerald-600 rounded-xl text-xs outline-none">
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 dark:text-neutral-300 uppercase tracking-wider text-[11px] mb-1">
                            NIP (Nomor Induk Pegawai)
                        </label>
                        <input type="text" name="nip" value="{{ old('nip', $muzaki?->nip ?? '') }}"
                               placeholder="Opsional (untuk ASN/PNS)"
                               class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-neutral-900 border border-slate-200 dark:border-neutral-700 focus:bg-white focus:border-emerald-600 rounded-xl text-xs outline-none font-mono">
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 dark:text-neutral-300 uppercase tracking-wider text-[11px] mb-1">
                            NPWP
                        </label>
                        <input type="text" name="npwp" value="{{ old('npwp', $muzaki?->npwp ?? '') }}"
                               placeholder="Opsional"
                               class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-neutral-900 border border-slate-200 dark:border-neutral-700 focus:bg-white focus:border-emerald-600 rounded-xl text-xs outline-none font-mono">
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block font-bold text-slate-700 dark:text-neutral-300 uppercase tracking-wider text-[11px] mb-1">
                            Alamat Rumah <span class="text-red-500">*</span>
                        </label>
                        <textarea name="alamat_rumah" rows="2.5" required
                                  class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-neutral-900 border border-slate-200 dark:border-neutral-700 focus:bg-white focus:border-emerald-600 rounded-xl text-xs outline-none">{{ old('alamat_rumah', $muzaki?->alamat_rumah ?? ($muzaki?->alamat ?? '')) }}</textarea>
                    </div>
                </div>
            </div>

            {{-- 2. Ganti Kata Sandi & Verifikasi Keamanan --}}
            <div>
                <h3 class="font-display font-bold text-sm text-slate-900 dark:text-white pb-3 border-b border-slate-100 dark:border-neutral-700 mb-4 flex items-center gap-2">
                    <i class="ti ti-lock text-emerald-600"></i>
                    Ganti Kata Sandi / Verifikasi Ubah Email
                </h3>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs">
                    <div x-data="{ show: false }">
                        <label class="block font-bold text-slate-700 dark:text-neutral-300 uppercase tracking-wider text-[11px] mb-1">
                            Kata Sandi Saat Ini
                        </label>
                        <div class="relative">
                            <input :type="show ? 'text' : 'password'" name="current_password" placeholder="Wajib bila ubah sandi / email"
                                   class="w-full pl-3.5 pr-9 py-2.5 bg-slate-50 dark:bg-neutral-900 border border-slate-200 dark:border-neutral-700 focus:bg-white focus:border-emerald-600 rounded-xl text-xs outline-none">
                            <button type="button" @click="show = !show" tabindex="-1" aria-label="Tampilkan atau sembunyikan kata sandi"
                                    class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 dark:hover:text-neutral-200">
                                <i class="ti text-sm" :class="show ? 'ti-eye-off' : 'ti-eye'"></i>
                            </button>
                        </div>
                    </div>

                    <div x-data="{ show: false }">
                        <label class="block font-bold text-slate-700 dark:text-neutral-300 uppercase tracking-wider text-[11px] mb-1">
                            Kata Sandi Baru
                        </label>
                        <div class="relative">
                            <input :type="show ? 'text' : 'password'" name="password" minlength="8" placeholder="Min. 8 karakter"
                                   class="w-full pl-3.5 pr-9 py-2.5 bg-slate-50 dark:bg-neutral-900 border border-slate-200 dark:border-neutral-700 focus:bg-white focus:border-emerald-600 rounded-xl text-xs outline-none">
                            <button type="button" @click="show = !show" tabindex="-1" aria-label="Tampilkan atau sembunyikan kata sandi"
                                    class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 dark:hover:text-neutral-200">
                                <i class="ti text-sm" :class="show ? 'ti-eye-off' : 'ti-eye'"></i>
                            </button>
                        </div>
                    </div>

                    <div x-data="{ show: false }">
                        <label class="block font-bold text-slate-700 dark:text-neutral-300 uppercase tracking-wider text-[11px] mb-1">
                            Konfirmasi Sandi Baru
                        </label>
                        <div class="relative">
                            <input :type="show ? 'text' : 'password'" name="password_confirmation" minlength="8" placeholder="Ulangi sandi baru"
                                   class="w-full pl-3.5 pr-9 py-2.5 bg-slate-50 dark:bg-neutral-900 border border-slate-200 dark:border-neutral-700 focus:bg-white focus:border-emerald-600 rounded-xl text-xs outline-none">
                            <button type="button" @click="show = !show" tabindex="-1" aria-label="Tampilkan atau sembunyikan kata sandi"
                                    class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 dark:hover:text-neutral-200">
                                <i class="ti text-sm" :class="show ? 'ti-eye-off' : 'ti-eye'"></i>
                            </button>
                        </div>
                    </div>
                </div>
                <p class="mt-2.5 text-[11px] text-slate-500 dark:text-neutral-400 flex items-center gap-1.5">
                    <i class="ti ti-shield-check text-emerald-600"></i>
                    Kosongkan sandi baru jika tidak ingin mengubah kata sandi. Perubahan sandi/email otomatis memutus sesi di perangkat lain.
                </p>
            </div>

            {{-- Submit --}}
            <div class="pt-4 border-t border-slate-100 dark:border-neutral-700 flex items-center justify-between">
                <a href="{{ route('muzaki-upz.dashboard') }}" class="text-xs font-semibold text-slate-500 hover:underline">
                    &larr; Kembali ke Dashboard
                </a>
                <button type="submit"
                        class="px-6 py-2.5 rounded-xl font-bold text-xs text-white bg-emerald-600 hover:bg-emerald-700 shadow-md transition-all flex items-center gap-1.5">
                    <i class="ti ti-check text-base"></i>
                    <span>Simpan Perubahan Profil</span>
                </button>
            </div>

        </form>

    </div>

</x-muzaki-upz-layout>
