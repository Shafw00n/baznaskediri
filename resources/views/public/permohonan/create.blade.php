<x-landing-layout
    title="Ajukan Permohonan Bantuan | BAZNAS Kota Kediri"
    metaDescription="Ajukan permohonan bantuan ZIS secara online melalui BAZNAS Kota Kediri. Cukup isi formulir dan unggah dokumen pendukung."
    :settings="$settings"
>

    {{-- ═══════════════════════════════════════════════════════════════
         HERO — FORM PERMOHONAN
    ═══════════════════════════════════════════════════════════════ --}}
    <section class="relative bg-gradient-to-br from-emerald-950 via-emerald-900 to-emerald-700 overflow-hidden">
        <div class="absolute inset-0 dot-pattern-dark"></div>
        <div class="relative max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-16 lg:py-20 text-center">
            <div class="inline-flex items-center px-4 py-1.5 rounded-full bg-emerald-600/40 border border-emerald-500/40 text-emerald-200 text-xs font-bold uppercase tracking-widest mb-4">
                Portal Permohonan
            </div>
            <h1 class="font-display font-extrabold text-3xl lg:text-4xl text-white">Ajukan Permohonan Bantuan</h1>
            <p class="mt-3 text-emerald-100 text-base max-w-xl mx-auto">Isi formulir di bawah dan unggah dokumen pendukung. Tim BAZNAS Kota Kediri akan memverifikasi permohonan Anda.</p>
        </div>
    </section>

    <section class="py-16 bg-slate-50 dark:bg-neutral-900/60">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
            @if (session('success'))
                <div class="mb-6 p-4 bg-emerald-100 dark:bg-emerald-900/40 border border-emerald-300 dark:border-emerald-800 text-emerald-800 dark:text-emerald-300 rounded-2xl text-sm flex items-start gap-3">
                    <i class="ti ti-circle-check text-xl shrink-0 mt-0.5"></i>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            <div class="reveal bg-white dark:bg-neutral-900 rounded-3xl border border-slate-200 dark:border-neutral-700 shadow-lg p-6 sm:p-8">
                <div class="flex items-center gap-3 mb-6 pb-5 border-b border-slate-100 dark:border-neutral-800">
                    <div class="w-10 h-10 flex items-center justify-center rounded-xl bg-emerald-100 dark:bg-emerald-900/40">
                        <i class="ti ti-file-text text-xl text-emerald-600 dark:text-emerald-400"></i>
                    </div>
                    <div>
                        <h2 class="font-display font-bold text-lg text-slate-900 dark:text-neutral-100">Form Permohonan Bantuan</h2>
                        <p class="text-xs text-slate-500 dark:text-neutral-400">BAZNAS Kota Kediri</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('public.permohonan.store') }}" enctype="multipart/form-data" class="space-y-5">
                    @csrf

                    <div class="grid sm:grid-cols-2 gap-5">
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 dark:text-neutral-300 mb-1.5 flex items-center gap-1.5">
                                <i class="ti ti-id-badge-2 text-base text-emerald-600 dark:text-emerald-400"></i>
                                NIK <span class="text-red-500">*</span>
                            </label>
                            <input type="text" id="nik" name="nik" value="{{ old('nik') }}" maxlength="16" placeholder="16 digit nomor NIK"
                                class="w-full px-4 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-slate-900 dark:text-neutral-100 text-sm shadow-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 dark:focus:ring-emerald-800 outline-none transition-all" required>
                            <p id="nik-status" class="text-xs text-slate-500 dark:text-neutral-400 mt-1"></p>
                            @error('nik')<p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-slate-700 dark:text-neutral-300 mb-1.5 flex items-center gap-1.5">
                                <i class="ti ti-user text-base text-emerald-600 dark:text-emerald-400"></i>
                                Nama Lengkap <span class="text-red-500">*</span>
                            </label>
                            <input type="text" name="nama" id="nama" value="{{ old('nama') }}" placeholder="Sesuai KTP"
                                class="w-full px-4 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-slate-900 dark:text-neutral-100 text-sm shadow-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 dark:focus:ring-emerald-800 outline-none transition-all" required>
                            @error('nama')<p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-700 dark:text-neutral-300 mb-1.5 flex items-center gap-1.5">
                            <i class="ti ti-map-pin text-base text-emerald-600 dark:text-emerald-400"></i>
                            Alamat <span class="text-red-500">*</span>
                        </label>
                        <textarea name="alamat" id="alamat" rows="2" placeholder="Alamat lengkap domisili"
                            class="w-full px-4 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-slate-900 dark:text-neutral-100 text-sm shadow-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 dark:focus:ring-emerald-800 outline-none transition-all" required>{{ old('alamat') }}</textarea>
                        @error('alamat')<p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
                    </div>

                    <div class="grid sm:grid-cols-2 gap-5">
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 dark:text-neutral-300 mb-1.5 flex items-center gap-1.5">
                                <i class="ti ti-phone text-base text-emerald-600 dark:text-emerald-400"></i>
                                No. HP <span class="text-red-500">*</span>
                            </label>
                            <input type="text" name="no_hp" id="no_hp" value="{{ old('no_hp') }}" placeholder="08xxxxxxxxxx"
                                class="w-full px-4 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-slate-900 dark:text-neutral-100 text-sm shadow-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 dark:focus:ring-emerald-800 outline-none transition-all" required>
                            @error('no_hp')<p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 dark:text-neutral-300 mb-1.5 flex items-center gap-1.5">
                                <i class="ti ti-mail text-base text-emerald-600 dark:text-emerald-400"></i>
                                Email (opsional)
                            </label>
                            <input type="email" name="email" value="{{ old('email') }}" placeholder="nama@email.com"
                                class="w-full px-4 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-slate-900 dark:text-neutral-100 text-sm shadow-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 dark:focus:ring-emerald-800 outline-none transition-all">
                            @error('email')<p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-700 dark:text-neutral-300 mb-1.5 flex items-center gap-1.5">
                            <i class="ti ti-heart-handshake text-base text-emerald-600 dark:text-emerald-400"></i>
                            Program Bantuan <span class="text-red-500">*</span>
                        </label>
                        <select name="program_id"
                            class="w-full px-4 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-slate-900 dark:text-neutral-100 text-sm shadow-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 dark:focus:ring-emerald-800 outline-none transition-all">
                            <option value="">-- Pilih Program --</option>
                            @foreach ($programs as $program)
                                <option value="{{ $program->id }}" {{ old('program_id') == $program->id ? 'selected' : '' }}>{{ $program->nama }}</option>
                            @endforeach
                        </select>
                        @error('program_id')<p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-700 dark:text-neutral-300 mb-1.5 flex items-center gap-1.5">
                            <i class="ti ti-message-2 text-base text-emerald-600 dark:text-emerald-400"></i>
                            Keterangan (opsional)
                        </label>
                        <textarea name="keterangan" rows="2" placeholder="Ceritakan kondisi / kebutuhan Anda"
                            class="w-full px-4 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-slate-900 dark:text-neutral-100 text-sm shadow-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 dark:focus:ring-emerald-800 outline-none transition-all">{{ old('keterangan') }}</textarea>
                        @error('keterangan')<p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
                    </div>

                    <div class="pt-2">
                        <p class="text-sm font-semibold text-slate-700 dark:text-neutral-300 mb-3 flex items-center gap-1.5">
                            <i class="ti ti-file-upload text-base text-emerald-600 dark:text-emerald-400"></i>
                            Dokumen Pendukung <span class="text-red-500">*</span>
                            <span class="text-xs font-normal text-slate-400">(PDF/JPG/JPEG, max 2MB per file)</span>
                        </p>
                        <div class="grid sm:grid-cols-2 gap-4">
                            @foreach (['surat_permohonan' => 'Surat Permohonan', 'sktm' => 'SKTM', 'ktp' => 'KTP', 'kk' => 'KK'] as $key => $label)
                                <div>
                                    <label class="block text-xs font-medium text-slate-500 dark:text-neutral-400 mb-1">{{ $label }}</label>
                                    <input type="file" name="{{ $key }}"
                                        class="block w-full text-xs text-slate-500 dark:text-neutral-400 file:mr-3 file:py-2 file:px-3 file:rounded-xl file:border-0 file:bg-emerald-50 dark:file:bg-emerald-900/40 file:text-emerald-700 dark:file:text-emerald-300 file:font-semibold file:text-xs hover:file:bg-emerald-100 dark:hover:file:bg-emerald-900/60">
                                    @error($key)<p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
                                </div>
                            @endforeach
                            <div>
                                <label class="block text-xs font-medium text-slate-500 dark:text-neutral-400 mb-1">Dokumen Lainnya (opsional)</label>
                                <input type="file" name="dokumen_lainnya"
                                    class="block w-full text-xs text-slate-500 dark:text-neutral-400 file:mr-3 file:py-2 file:px-3 file:rounded-xl file:border-0 file:bg-emerald-50 dark:file:bg-emerald-900/40 file:text-emerald-700 dark:file:text-emerald-300 file:font-semibold file:text-xs hover:file:bg-emerald-100 dark:hover:file:bg-emerald-900/60">
                                @error('dokumen_lainnya')<p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
                            </div>
                        </div>
                    </div>

                    <button type="submit"
                        class="w-full py-3.5 bg-emerald-700 hover:bg-emerald-600 text-white font-semibold rounded-2xl shadow-lg shadow-emerald-900/20 transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2 inline-flex items-center justify-center gap-2">
                        <i class="ti ti-send text-xl"></i>
                        Kirim Permohonan
                    </button>
                </form>
            </div>
        </div>
    </section>

    <script>
        const nikInput = document.getElementById('nik');
        const status = document.getElementById('nik-status');
        const daftarUrl = '{{ route('public.registrasi.form', ['tipe' => 'mustahik', 'kategori' => 'perorangan']) }}';
        let timer = null;
        const lockFields = (lock) => {
            ['nama', 'alamat', 'no_hp'].forEach(id => {
                document.getElementById(id).readOnly = lock;
                document.getElementById(id).classList.toggle('bg-slate-100', lock);
                document.getElementById(id).classList.toggle('dark:bg-neutral-800', lock);
            });
        };
        nikInput.addEventListener('input', function () {
            clearTimeout(timer);
            const nik = this.value;
            if (nik.length !== 16) {
                status.textContent = '';
                status.className = 'text-xs text-slate-500 dark:text-neutral-400 mt-1';
                lockFields(false);
                return;
            }
            timer = setTimeout(() => {
                fetch('{{ route('public.permohonan.cek-nik', ['nik' => '__NIK__']) }}'.replace('__NIK__', nik))
                    .then(r => r.json().then(d => ({ ok: r.ok, d })))
                    .then(({ ok, d }) => {
                        if (!ok) {
                            status.innerHTML = 'NIK belum terdaftar sebagai mustahik aktif. <a href="' + daftarUrl + '" class="font-bold underline">Daftar sebagai mustahik</a> dulu.';
                            status.className = 'text-xs text-amber-600 dark:text-amber-400 mt-1';
                            lockFields(false);
                            return;
                        }
                        document.getElementById('nama').value = d.nama || '';
                        document.getElementById('alamat').value = d.alamat || '';
                        document.getElementById('no_hp').value = d.no_hp || '';
                        status.textContent = 'NIK terdaftar sebagai mustahik aktif. Data terisi otomatis.';
                        status.className = 'text-xs text-emerald-600 dark:text-emerald-400 mt-1';
                        lockFields(true);
                    });
            }, 400);
        });
    </script>

</x-landing-layout>