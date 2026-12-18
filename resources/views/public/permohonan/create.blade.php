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
            <div class="mb-6 p-4 rounded-2xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800 text-xs sm:text-sm text-amber-900 dark:text-amber-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-start gap-3">
                    <i class="ti ti-alert-triangle text-xl shrink-0 mt-0.5 text-amber-600 dark:text-amber-400"></i>
                    <div>
                        <p class="font-bold">Khusus Warga Kota Kediri (Bukan Ibnu Sabil / Musafir)</p>
                        <p class="mt-0.5 text-xs leading-relaxed">
                            Pengajuan online tidak berlaku untuk <strong>Ibnu Sabil</strong>. Apabila Anda musafir yang sedang berada di <strong>Kota Kediri</strong> (bukan daerah lain), silakan hubungi WhatsApp resmi kami untuk penanganan khusus petugas.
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

            @if (session('success'))
                <div class="mb-6 p-4 bg-emerald-100 dark:bg-emerald-900/40 border border-emerald-300 dark:border-emerald-800 text-emerald-800 dark:text-emerald-300 rounded-2xl text-sm flex items-start gap-3">
                    <i class="ti ti-circle-check text-xl shrink-0 mt-0.5"></i>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-6 p-4 bg-red-100 dark:bg-red-900/40 border border-red-300 dark:border-red-800 text-red-800 dark:text-red-300 rounded-2xl text-sm">
                    <strong class="block mb-1">Periksa kembali pengajuan Anda:</strong>
                    <ul class="list-disc list-inside space-y-0.5 text-xs">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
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

                    <div class="grid sm:grid-cols-3 gap-5">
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

                        <div>
                            <label class="block text-sm font-semibold text-slate-700 dark:text-neutral-300 mb-1.5 flex items-center gap-1.5">
                                <i class="ti ti-gender-bigender text-base text-emerald-600 dark:text-emerald-400"></i>
                                Jenis Kelamin
                            </label>
                            <select name="jenis_kelamin"
                                class="w-full px-4 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-slate-900 dark:text-neutral-100 text-sm shadow-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 dark:focus:ring-emerald-800 outline-none transition-all">
                                <option value="">-- Pilih --</option>
                                <option value="LAKI-LAKI" @selected(old('jenis_kelamin') === 'LAKI-LAKI' || old('jenis_kelamin') === 'L')>Laki-laki</option>
                                <option value="PEREMPUAN" @selected(old('jenis_kelamin') === 'PEREMPUAN' || old('jenis_kelamin') === 'P')>Perempuan</option>
                            </select>
                            @error('jenis_kelamin')<p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
                        </div>
                    </div>

                    {{-- Wilayah Domisili Kota Kediri (Kelurahan & Kecamatan) --}}
                    <div x-data="{
                        wilayahMap: {{ Js::from($wilayahData ?? []) }},
                        selectedKecamatan: '{{ old('kecamatan', '') }}',
                        selectedKelurahan: '{{ old('kelurahan', '') }}',
                        kodePos: '{{ old('kode_pos', '') }}',
                        get availableKelurahans() {
                            if (this.selectedKecamatan && this.wilayahMap[this.selectedKecamatan]) {
                                return Object.keys(this.wilayahMap[this.selectedKecamatan]);
                            }
                            let all = [];
                            for (let kec in this.wilayahMap) {
                                all = all.concat(Object.keys(this.wilayahMap[kec]));
                            }
                            return all.sort();
                        },
                        onKecChange() {
                            if (this.selectedKecamatan && this.selectedKelurahan) {
                                const validKels = Object.keys(this.wilayahMap[this.selectedKecamatan] || {});
                                if (!validKels.includes(this.selectedKelurahan)) {
                                    this.selectedKelurahan = '';
                                    this.kodePos = '';
                                }
                            }
                        },
                        onKelChange() {
                            if (this.selectedKelurahan) {
                                for (let kec in this.wilayahMap) {
                                    if (this.wilayahMap[kec][this.selectedKelurahan]) {
                                        this.selectedKecamatan = kec;
                                        this.kodePos = this.wilayahMap[kec][this.selectedKelurahan];
                                        break;
                                    }
                                }
                            }
                        }
                    }" class="p-4 rounded-2xl bg-emerald-50/50 dark:bg-emerald-950/20 border border-emerald-100 dark:border-emerald-900/40 space-y-3">
                        <div class="flex items-center gap-2 text-xs font-bold text-emerald-900 dark:text-emerald-300">
                            <i class="ti ti-map-pin-filled text-sm text-emerald-600"></i>
                            Domisili Kelurahan Kota Kediri
                        </div>

                        <div class="grid sm:grid-cols-3 gap-3">
                            <div>
                                <label class="block text-xs font-medium text-slate-600 dark:text-neutral-400 mb-1">Kecamatan</label>
                                <select name="kecamatan" x-model="selectedKecamatan" @change="onKecChange()"
                                    class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-slate-900 dark:text-neutral-100 text-xs shadow-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 outline-none">
                                    <option value="">-- Pilih Kecamatan --</option>
                                    @foreach ($kecamatanList ?? [] as $kec)
                                        <option value="{{ $kec }}">{{ $kec }}</option>
                                    @endforeach
                                </select>
                                @error('kecamatan')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                            </div>

                            <div>
                                <label class="block text-xs font-medium text-slate-600 dark:text-neutral-400 mb-1">Kelurahan</label>
                                <select name="kelurahan" x-model="selectedKelurahan" @change="onKelChange()"
                                    class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-slate-900 dark:text-neutral-100 text-xs shadow-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 outline-none">
                                    <option value="">-- Pilih Kelurahan --</option>
                                    <template x-for="kel in availableKelurahans" :key="kel">
                                        <option :value="kel" x-text="kel"></option>
                                    </template>
                                </select>
                                @error('kelurahan')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                            </div>

                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <label class="block text-xs font-medium text-slate-600 dark:text-neutral-400 mb-1">RT</label>
                                    <input type="text" name="rt" value="{{ old('rt') }}" placeholder="01" maxlength="5"
                                        class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-slate-900 dark:text-neutral-100 text-xs shadow-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 outline-none">
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-slate-600 dark:text-neutral-400 mb-1">RW</label>
                                    <input type="text" name="rw" value="{{ old('rw') }}" placeholder="02" maxlength="5"
                                        class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-slate-900 dark:text-neutral-100 text-xs shadow-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 outline-none">
                                </div>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-slate-600 dark:text-neutral-400 mb-1">
                                Alamat Jalan / Gang / No. Rumah <span class="text-red-500">*</span>
                            </label>
                            <textarea name="alamat" id="alamat" rows="2" placeholder="Contoh: Jl. Dandangan Gang Mandiri No. 12"
                                class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-slate-900 dark:text-neutral-100 text-xs shadow-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 outline-none transition-all" required>{{ old('alamat') }}</textarea>
                            @error('alamat')<p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
                        </div>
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
                        <select name="program_id" id="program_id" required
                            class="w-full px-4 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-slate-900 dark:text-neutral-100 text-sm shadow-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 dark:focus:ring-emerald-800 outline-none transition-all">
                            <option value="">-- Pilih Program --</option>
                            @foreach ($programs as $program)
                                <option value="{{ $program->id }}" {{ old('program_id', request('program_id')) == $program->id ? 'selected' : '' }}>
                                    {{ $program->nama }}{{ $program->is_recurring ? ' (Berkelanjutan Fakir)' : '' }}
                                </option>
                            @endforeach
                        </select>
                        @error('program_id')<p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>@enderror

                        <div id="program-requirements-box" class="hidden mt-3 p-4 rounded-2xl bg-emerald-50/70 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800 grid sm:grid-cols-2 gap-4 text-xs">
                            <div id="program-ketentuan-wrap" class="hidden">
                                <div class="font-bold text-emerald-900 dark:text-emerald-300 mb-1">Ketentuan Program</div>
                                <div id="program-ketentuan-text" class="whitespace-pre-line text-slate-700 dark:text-neutral-300 leading-relaxed"></div>
                            </div>
                            <div id="program-persyaratan-wrap" class="hidden">
                                <div class="font-bold text-emerald-900 dark:text-emerald-300 mb-1">Berkas Persyaratan</div>
                                <div id="program-persyaratan-text" class="whitespace-pre-line text-slate-700 dark:text-neutral-300 leading-relaxed"></div>
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-700 dark:text-neutral-300 mb-1.5 flex items-center gap-1.5">
                            <i class="ti ti-cash text-base text-emerald-600 dark:text-emerald-400"></i>
                            Nominal Bantuan yang Diajukan (Rp) <span class="text-red-500">*</span>
                        </label>
                        <div class="relative">
                            <span class="absolute left-4 top-1/2 -translate-y-1/2 font-bold text-slate-400 text-sm">Rp</span>
                            <input type="number" name="nominal_pengajuan" id="nominal_pengajuan" value="{{ old('nominal_pengajuan') }}" required min="10000" step="5000" placeholder="Contoh: 1000000"
                                class="w-full pl-12 pr-4 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-slate-900 dark:text-neutral-100 text-sm shadow-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 dark:focus:ring-emerald-800 outline-none transition-all">
                        </div>
                        <p id="nominal-hint" class="text-xs text-slate-400 mt-1">Masukkan perkiraan kebutuhan dana yang diajukan</p>
                        @error('nominal_pengajuan')<p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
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
                            <span class="text-xs font-normal text-slate-400">(PDF/JPG/PNG, max 3MB per file)</span>
                        </p>
                        <div class="grid sm:grid-cols-2 gap-4">
                            @foreach (['surat_permohonan' => 'Surat Permohonan', 'sktm' => 'SKTM dari Kantor Kelurahan', 'ktp' => 'Fotokopi / Foto KTP', 'kk' => 'Fotokopi / Foto KK'] as $key => $label)
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 dark:text-neutral-300 mb-1.5">{{ $label }} <span class="text-red-500">*</span></label>
                                    <input type="file" name="{{ $key }}" required accept=".pdf,.jpg,.jpeg,.png"
                                        class="block w-full text-xs text-slate-500 dark:text-neutral-400 file:mr-3 file:py-2 file:px-3 file:rounded-xl file:border-0 file:bg-emerald-50 dark:file:bg-emerald-900/40 file:text-emerald-700 dark:file:text-emerald-300 file:font-semibold file:text-xs hover:file:bg-emerald-100 dark:hover:file:bg-emerald-900/60">
                                    @if ($key === 'surat_permohonan')
                                        <p id="surat-hint" class="hidden mt-1 text-[11px] text-slate-500 dark:text-neutral-400"></p>
                                    @endif
                                    @error($key)<p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
                                </div>
                            @endforeach

                            <div id="desil-upload-wrap">
                                <label id="desil-upload-label" class="block text-xs font-bold text-slate-700 dark:text-neutral-300 mb-1.5">Lampiran Desil Terbaru <span class="text-red-500">*</span></label>
                                <input type="file" id="desil-input" name="bukti_desil" required accept=".pdf,.jpg,.jpeg,.png"
                                    class="block w-full text-xs text-slate-500 dark:text-neutral-400 file:mr-3 file:py-2 file:px-3 file:rounded-xl file:border-0 file:bg-emerald-50 dark:file:bg-emerald-900/40 file:text-emerald-700 dark:file:text-emerald-300 file:font-semibold file:text-xs hover:file:bg-emerald-100 dark:hover:file:bg-emerald-900/60">
                                @error('bukti_desil')<p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
                            </div>

                            <div id="rab-upload-wrap" class="hidden">
                                <label class="block text-xs font-bold text-slate-700 dark:text-neutral-300 mb-1.5">RAB (Rencana Anggaran Biaya) <span class="text-red-500">*</span></label>
                                <input type="file" id="rab-input" name="rab" accept=".pdf,.jpg,.jpeg,.png"
                                    class="block w-full text-xs text-slate-500 dark:text-neutral-400 file:mr-3 file:py-2 file:px-3 file:rounded-xl file:border-0 file:bg-emerald-50 dark:file:bg-emerald-900/40 file:text-emerald-700 dark:file:text-emerald-300 file:font-semibold file:text-xs hover:file:bg-emerald-100 dark:hover:file:bg-emerald-900/60">
                                @error('rab')<p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
                            </div>

                            <div id="foto-upload-wrap" class="sm:col-span-2">
                                <label class="block text-xs font-bold text-slate-700 dark:text-neutral-300 mb-1.5"><span id="foto-upload-label">Foto Bukti Kondisi / Rumah / Usaha (min. 1, maks. 5 foto)</span> <span class="text-red-500">*</span></label>
                                <input type="file" id="foto-input" name="foto_kondisi[]" multiple required accept=".pdf,.jpg,.jpeg,.png"
                                    class="block w-full text-xs text-slate-500 dark:text-neutral-400 file:mr-3 file:py-2 file:px-3 file:rounded-xl file:border-0 file:bg-emerald-50 dark:file:bg-emerald-900/40 file:text-emerald-700 dark:file:text-emerald-300 file:font-semibold file:text-xs hover:file:bg-emerald-100 dark:hover:file:bg-emerald-900/60">
                                <p id="foto-upload-hint" class="mt-1 text-[11px] text-slate-400">Wajib unggah min. 1 foto (maks. 5 file sekaligus @ 3MB).</p>
                                @error('foto_kondisi')<p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
                                @error('foto_kondisi.*')<p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
                            </div>

                            <div class="sm:col-span-2">
                                <label class="block text-xs font-bold text-slate-700 dark:text-neutral-300 mb-1.5">Dokumen Pendukung Lainnya <span class="font-normal text-slate-400">(opsional)</span></label>
                                <input type="file" name="dokumen_lainnya" accept=".pdf,.jpg,.jpeg,.png"
                                    class="block w-full text-xs text-slate-500 dark:text-neutral-400 file:mr-3 file:py-2 file:px-3 file:rounded-xl file:border-0 file:bg-slate-100 dark:file:bg-neutral-800 file:text-slate-700 dark:file:text-neutral-300 file:font-semibold file:text-xs hover:file:bg-slate-200 dark:hover:file:bg-neutral-700">
                                @error('dokumen_lainnya')<p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
                            </div>
                        </div>
                    </div>

                    <x-terms-consent-checkbox id="accept_terms_permohonan" context="pengajuan permohonan bantuan" />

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
        (function () {
            const programMeta = @js($programMeta);
            const progSelect = document.getElementById('program_id');
            const reqBox = document.getElementById('program-requirements-box');
            const ketWrap = document.getElementById('program-ketentuan-wrap');
            const ketText = document.getElementById('program-ketentuan-text');
            const syrWrap = document.getElementById('program-persyaratan-wrap');
            const syrText = document.getElementById('program-persyaratan-text');
            const suratHint = document.getElementById('surat-hint');
            const nominalInput = document.getElementById('nominal_pengajuan');
            const nominalHint = document.getElementById('nominal-hint');
            const desilLabel = document.getElementById('desil-upload-label');
            const desilInput = document.getElementById('desil-input');
            const rabWrap = document.getElementById('rab-upload-wrap');
            const rabInput = document.getElementById('rab-input');
            const fotoLabel = document.getElementById('foto-upload-label');
            const fotoHint = document.getElementById('foto-upload-hint');
            const fotoInput = document.getElementById('foto-input');

            function syncProgramFields() {
                const meta = programMeta[progSelect?.value] || null;
                if (meta && (meta.ketentuan || meta.persyaratan)) {
                    reqBox.classList.remove('hidden');
                    ketWrap.classList.toggle('hidden', !meta.ketentuan);
                    ketText.textContent = meta.ketentuan || '';
                    syrWrap.classList.toggle('hidden', !meta.persyaratan);
                    syrText.textContent = meta.persyaratan || '';
                } else {
                    reqBox.classList.add('hidden');
                }

                if (meta && meta.surat_hint) {
                    suratHint.textContent = meta.surat_hint;
                    suratHint.classList.remove('hidden');
                } else {
                    suratHint.classList.add('hidden');
                }

                if (meta && meta.is_recurring && meta.nominal_referensi) {
                    nominalHint.textContent = 'Referensi bantuan berkelanjutan asnaf fakir: Rp 200.000/bulan sampai wafat.';
                    if (!nominalInput.value) {
                        nominalInput.value = String(Math.round(meta.nominal_referensi));
                    }
                } else {
                    nominalHint.textContent = 'Masukkan perkiraan kebutuhan dana yang diajukan';
                }

                desilInput.required = true;
                desilLabel.innerHTML = 'Lampiran Desil Terbaru <span class="text-red-500">*</span>';

                const reqRab = !!(meta && meta.requires_rab);
                rabWrap.classList.toggle('hidden', !reqRab);
                rabInput.required = reqRab;

                fotoInput.required = true;
                fotoLabel.textContent = meta && meta.foto_label
                    ? meta.foto_label.replace(' *', '')
                    : 'Foto Bukti Kondisi / Rumah / Usaha (min. 1, maks. 5 foto)';
                fotoHint.textContent = meta && meta.foto_hint
                    ? meta.foto_hint
                    : 'Wajib unggah min. 1 foto (maks. 5 file sekaligus @ 3MB).';
            }

            if (progSelect) {
                progSelect.addEventListener('change', syncProgramFields);
                syncProgramFields();
            }
        })();

        const nikInput = document.getElementById('nik');
        const status = document.getElementById('nik-status');
        const daftarUrl = '{{ route('portal-mustahik.register') }}';
        let timer = null;
        const lockFields = (lock) => {
            const nama = document.getElementById('nama');
            nama.readOnly = lock;
            nama.classList.toggle('bg-slate-100', lock);
            nama.classList.toggle('dark:bg-neutral-800', lock);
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
                            if (r.status === 429) {
                                status.textContent = d.message || 'Terlalu banyak percobaan. Coba lagi nanti.';
                            } else {
                                status.innerHTML = 'NIK belum terdaftar sebagai mustahik aktif. <a href="' + daftarUrl + '" class="font-bold underline">Daftar sebagai mustahik</a> dulu.';
                            }
                            status.className = 'text-xs text-amber-600 dark:text-amber-400 mt-1';
                            lockFields(false);
                            return;
                        }
                        document.getElementById('nama').value = d.nama || '';
                        status.textContent = 'NIK terdaftar sebagai mustahik aktif. Nama disamarkan demi privasi dan akan memakai data terdaftar; lengkapi alamat dan no HP.';
                        status.className = 'text-xs text-emerald-600 dark:text-emerald-400 mt-1';
                        lockFields(true);
                    });
            }, 400);
        });
    </script>

</x-landing-layout>