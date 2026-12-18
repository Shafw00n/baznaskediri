<x-mustahik-portal-layout title="Profil Mustahik">

    <div class="mb-6">
        <a href="{{ route('portal-mustahik.dashboard') }}"
           class="inline-flex items-center gap-1.5 text-sm font-semibold text-slate-600 dark:text-neutral-300 hover:text-emerald-700 dark:hover:text-emerald-400">
            <i class="ti ti-arrow-left text-base"></i> Kembali ke Dashboard
        </a>
        <h1 class="font-display font-extrabold text-2xl sm:text-3xl text-slate-900 dark:text-white mt-3">
            Profil &amp; Keamanan Akun
        </h1>
    </div>

    @if ($errors->any())
        <div class="mb-6 p-4 bg-red-100 dark:bg-red-900/40 border border-red-300 dark:border-red-800 text-red-800 dark:text-red-300 rounded-2xl text-xs">
            <ul class="list-disc list-inside space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid lg:grid-cols-3 gap-6">
        {{-- Ringkasan Identitas --}}
        <div class="bg-white dark:bg-neutral-800 rounded-3xl border border-slate-200 dark:border-neutral-700 shadow-sm p-6 space-y-4">
            <div class="flex items-center gap-3">
                <div class="w-12 h-12 rounded-2xl bg-amber-100 dark:bg-amber-900/50 text-amber-800 dark:text-amber-300 font-display font-black text-xl flex items-center justify-center">
                    {{ strtoupper(substr($user->name, 0, 1)) }}
                </div>
                <div class="min-w-0">
                    <h2 class="font-bold text-slate-900 dark:text-white truncate">{{ $user->name }}</h2>
                    <p class="text-xs text-slate-500 dark:text-neutral-400 truncate">{{ $user->email }}</p>
                </div>
            </div>

            <dl class="pt-3 border-t border-slate-100 dark:border-neutral-700 space-y-2.5 text-xs">
                <div class="flex justify-between gap-2">
                    <dt class="text-slate-500">NRM</dt>
                    <dd class="font-mono font-bold text-emerald-700 dark:text-emerald-400">{{ $mustahik?->nrm ?? 'Menunggu Verifikasi' }}</dd>
                </div>
                <div class="flex justify-between gap-2">
                    <dt class="text-slate-500">NIK</dt>
                    <dd class="font-mono font-semibold text-slate-800 dark:text-neutral-200">{{ $mustahik?->nik ?? ($registration?->nik ?? '-') }}</dd>
                </div>
                <div class="flex justify-between gap-2">
                    <dt class="text-slate-500">Status</dt>
                    <dd class="font-bold {{ $mustahik ? 'text-emerald-600' : 'text-amber-600' }}">
                        {{ $mustahik ? 'Terverifikasi (' . ucfirst($mustahik->status->value) . ')' : 'Menunggu Verifikasi Admin' }}
                    </dd>
                </div>
            </dl>

            <div class="p-3.5 rounded-2xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200/70 dark:border-emerald-900/50 text-[11px] text-emerald-900 dark:text-emerald-200">
                <i class="ti ti-shield-lock mr-1"></i>
                NIK, NRM, No. HP, email, dan alamat Anda disimpan terenkripsi (`AES-256`) di sistem BAZNAS Kota Kediri.
            </div>
        </div>

        {{-- Form Edit Profil & Password --}}
        <form method="POST" action="{{ route('portal-mustahik.profil.update') }}"
              class="lg:col-span-2 bg-white dark:bg-neutral-800 rounded-3xl border border-slate-200 dark:border-neutral-700 shadow-sm p-6 sm:p-7 space-y-5">
            @csrf
            @method('PUT')

            <h2 class="font-display font-bold text-base text-slate-900 dark:text-white">Perbarui Data &amp; Kata Sandi</h2>

            <div class="grid sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 dark:text-neutral-300 mb-1.5">Nama Lengkap *</label>
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" required maxlength="255"
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-sm outline-none">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-neutral-300 mb-1.5">No. HP / WhatsApp</label>
                    <input type="text" name="no_hp" value="{{ old('no_hp', $mustahik?->no_hp ?? ($registration?->data['no_hp'] ?? '')) }}" maxlength="20"
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-sm outline-none">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-neutral-300 mb-1.5">Email Akun</label>
                    <input type="email" value="{{ $user->email }}" disabled
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-neutral-700 bg-slate-100 dark:bg-neutral-700 text-sm text-slate-500">
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 dark:text-neutral-300 mb-1.5">Alamat Lengkap</label>
                    <textarea name="alamat" rows="2" maxlength="1000"
                              class="w-full px-4 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-sm outline-none">{{ old('alamat', $mustahik?->alamat ?? ($registration?->data['alamat'] ?? '')) }}</textarea>
                </div>
            </div>

            <div class="pt-4 border-t border-slate-100 dark:border-neutral-700 space-y-3">
                <div class="grid sm:grid-cols-3 gap-4">
                    <div x-data="{ show: false }">
                        <label class="block text-xs font-bold text-slate-700 dark:text-neutral-300 mb-1.5">Kata Sandi Saat Ini</label>
                        <div class="relative">
                            <input :type="show ? 'text' : 'password'" name="current_password" placeholder="Kosongkan jika tidak ganti"
                                   class="w-full pl-4 pr-10 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-sm outline-none">
                            <button type="button" @click="show = !show" tabindex="-1" aria-label="Tampilkan atau sembunyikan kata sandi"
                                    class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 dark:hover:text-neutral-200">
                                <i class="ti text-base" :class="show ? 'ti-eye-off' : 'ti-eye'"></i>
                            </button>
                        </div>
                    </div>
                    <div x-data="{ show: false }">
                        <label class="block text-xs font-bold text-slate-700 dark:text-neutral-300 mb-1.5">Kata Sandi Baru</label>
                        <div class="relative">
                            <input :type="show ? 'text' : 'password'" name="password" minlength="8" placeholder="Min. 8 karakter"
                                   class="w-full pl-4 pr-10 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-sm outline-none">
                            <button type="button" @click="show = !show" tabindex="-1" aria-label="Tampilkan atau sembunyikan kata sandi"
                                    class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 dark:hover:text-neutral-200">
                                <i class="ti text-base" :class="show ? 'ti-eye-off' : 'ti-eye'"></i>
                            </button>
                        </div>
                    </div>
                    <div x-data="{ show: false }">
                        <label class="block text-xs font-bold text-slate-700 dark:text-neutral-300 mb-1.5">Konfirmasi Kata Sandi</label>
                        <div class="relative">
                            <input :type="show ? 'text' : 'password'" name="password_confirmation" minlength="8" placeholder="Ulangi kata sandi baru"
                                   class="w-full pl-4 pr-10 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-sm outline-none">
                            <button type="button" @click="show = !show" tabindex="-1" aria-label="Tampilkan atau sembunyikan kata sandi"
                                    class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 dark:hover:text-neutral-200">
                                <i class="ti text-base" :class="show ? 'ti-eye-off' : 'ti-eye'"></i>
                            </button>
                        </div>
                    </div>
                </div>
                <p class="text-[11px] text-slate-500 dark:text-neutral-400 flex items-center gap-1.5">
                    <i class="ti ti-shield-check text-emerald-600"></i>
                    Minimal 8 karakter. Setelah kata sandi diganti, sesi aktif di perangkat lain otomatis terputus.
                </p>
            </div>

            <div class="flex justify-end">
                <button type="submit"
                        class="px-6 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold shadow-sm transition-all">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>

</x-mustahik-portal-layout>
