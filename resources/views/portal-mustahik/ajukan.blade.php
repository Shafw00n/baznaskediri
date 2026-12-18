<x-mustahik-portal-layout title="Ajukan Bantuan Baru">

    <div class="mb-6">
        <a href="{{ route('portal-mustahik.dashboard') }}"
           class="inline-flex items-center gap-1.5 text-sm font-semibold text-slate-600 dark:text-neutral-300 hover:text-emerald-700 dark:hover:text-emerald-400 transition-colors">
            <i class="ti ti-arrow-left text-base"></i> Kembali ke Dashboard Mustahik
        </a>
        <h1 class="font-display font-extrabold text-2xl sm:text-3xl text-slate-900 dark:text-white mt-3">
            Ajukan Permohonan Bantuan ZIS
        </h1>
        <p class="text-xs sm:text-sm text-slate-500 dark:text-neutral-400 mt-1">
            Lengkapi rincian bantuan dan unggah berkas persyaratan. Pengajuan Anda akan langsung tampil di Dashboard Mustahik.
        </p>
    </div>

    <div class="mb-6 p-4 rounded-2xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800 text-xs sm:text-sm text-amber-900 dark:text-amber-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex items-start gap-3">
            <i class="ti ti-alert-triangle text-xl shrink-0 mt-0.5 text-amber-600 dark:text-amber-400"></i>
            <div>
                <p class="font-bold">Pengajuan Online Dikhususkan Warga Kota Kediri (Non-Ibnu Sabil)</p>
                <p class="mt-0.5 text-xs leading-relaxed">
                    Formulir ini bukan untuk <strong>Ibnu Sabil</strong>. Khusus musafir yang saat ini berada di <strong>Kota Kediri</strong>, mohon hubungi WhatsApp resmi BAZNAS Kota Kediri agar ditangani langsung oleh petugas.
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
            <strong class="block mb-1">Periksa kembali isian formulir:</strong>
            <ul class="list-disc list-inside space-y-0.5 text-xs">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($activeAnnualConflict)
        <div class="mb-6 p-4 bg-amber-50 dark:bg-amber-950/30 border border-amber-300 dark:border-amber-800 text-amber-900 dark:text-amber-200 rounded-2xl text-xs sm:text-sm flex items-start gap-3">
            <i class="ti ti-info-circle text-xl shrink-0 mt-0.5 text-amber-600 dark:text-amber-400"></i>
            <div>
                <strong class="block font-bold">Informasi Batas Pengajuan Tahunan (1x / Tahun)</strong>
                <p class="mt-0.5 leading-relaxed">
                    Anda sudah memiliki permohonan <strong>{{ $activeAnnualConflict->reference_number }}</strong>
                    ({{ $activeAnnualConflict->program?->nama ?? 'Program Bantuan' }} · {{ $activeAnnualConflict->status->label() }})
                    pada {{ $activeAnnualConflict->created_at?->format('d/m/Y') }}. Sesuai ketentuan BAZNAS Kota Kediri,
                    1 mustahik hanya dapat mengajukan 1 permohonan dalam 1 tahun — kecuali program berkelanjutan
                    <strong>Bantuan Biaya Hidup Bulanan (Fakir)</strong>.
                </p>
            </div>
        </div>
    @endif

    <form method="POST" action="{{ route('portal-mustahik.ajukan.store') }}" enctype="multipart/form-data"
          x-data="{
              wilayah: @js($wilayahData),
              kecamatan: @js(old('kecamatan', $prefill['kecamatan'])),
              kelurahan: @js(old('kelurahan', $prefill['kelurahan'])),
              programMeta: @js($programMeta),
              programId: @js((string) old('program_id', request('program_id', ''))),
              nominal: @js((string) old('nominal_pengajuan', '')),
              get selectedProgram() {
                  return this.programMeta[this.programId] || null;
              },
              onProgramChange() {
                  const meta = this.selectedProgram;
                  if (meta && meta.nominal_referensi && !this.nominal) {
                      this.nominal = String(Math.round(meta.nominal_referensi));
                  }
              },
              get kelurahanOptions() {
                  return Object.keys(this.wilayah[this.kecamatan] || {});
              }
          }"
          class="bg-white dark:bg-neutral-800 rounded-3xl border border-slate-200 dark:border-neutral-700 shadow-sm p-6 sm:p-8 space-y-6">
        @csrf

        {{-- Program & Nominal --}}
        <div>
            <h2 class="font-display font-bold text-base text-slate-900 dark:text-white mb-4 flex items-center gap-2">
                <i class="ti ti-heart-handshake text-lg text-emerald-600"></i>
                1. Program &amp; Nominal Pengajuan
            </h2>
            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-neutral-300 mb-1.5">Program Bantuan *</label>
                    <select name="program_id" x-model="programId" @change="onProgramChange()" required
                            class="w-full px-4 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 outline-none">
                        <option value="">— Pilih Program —</option>
                        @foreach ($programs as $prog)
                            <option value="{{ $prog->id }}" @selected((string) old('program_id') === (string) $prog->id)>
                                {{ $prog->nama }}{{ $prog->is_recurring ? ' (Berkelanjutan Fakir)' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-neutral-300 mb-1.5">Nominal Pengajuan (Rp) *</label>
                    <input type="number" name="nominal_pengajuan" x-model="nominal" required min="10000" step="1000" placeholder="Contoh: 1500000"
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 outline-none">
                    <p x-show="selectedProgram && selectedProgram.is_recurring && selectedProgram.nominal_referensi" x-cloak
                       class="mt-1 text-[11px] font-semibold text-amber-700 dark:text-amber-400">
                        Referensi bantuan berkelanjutan asnaf fakir: Rp 200.000/bulan sampai wafat.
                    </p>
                </div>

                {{-- Panduan Ketentuan & Persyaratan Dinamis sesuai Program --}}
                <template x-if="selectedProgram && (selectedProgram.ketentuan || selectedProgram.persyaratan)">
                    <div class="sm:col-span-2 p-4 rounded-2xl bg-emerald-50/70 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800 grid sm:grid-cols-2 gap-4 text-xs">
                        <div x-show="selectedProgram.ketentuan">
                            <div class="font-bold text-emerald-900 dark:text-emerald-300 mb-1">Ketentuan Program</div>
                            <div class="whitespace-pre-line text-slate-700 dark:text-neutral-300 leading-relaxed" x-text="selectedProgram.ketentuan"></div>
                        </div>
                        <div x-show="selectedProgram.persyaratan">
                            <div class="font-bold text-emerald-900 dark:text-emerald-300 mb-1">Berkas Persyaratan</div>
                            <div class="whitespace-pre-line text-slate-700 dark:text-neutral-300 leading-relaxed" x-text="selectedProgram.persyaratan"></div>
                        </div>
                    </div>
                </template>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 dark:text-neutral-300 mb-1.5">Keterangan / Keperluan Bantuan</label>
                    <textarea name="keterangan" rows="3" maxlength="1000" placeholder="Jelaskan secara singkat kondisi dan kebutuhan bantuan..."
                              class="w-full px-4 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 outline-none">{{ old('keterangan') }}</textarea>
                </div>
            </div>
        </div>

        {{-- Identitas & Alamat --}}
        <div class="pt-5 border-t border-slate-100 dark:border-neutral-700">
            <h2 class="font-display font-bold text-base text-slate-900 dark:text-white mb-4 flex items-center gap-2">
                <i class="ti ti-id-badge-2 text-lg text-emerald-600"></i>
                2. Identitas &amp; Domisili Pemohon
            </h2>
            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-neutral-300 mb-1.5">Nama Lengkap *</label>
                    <input type="text" name="nama" value="{{ old('nama', $prefill['nama']) }}" required maxlength="255"
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-sm outline-none">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-neutral-300 mb-1.5">NIK (16 Digit) *</label>
                    <input type="text" name="nik" value="{{ old('nik', $prefill['nik']) }}" {{ $prefill['nik'] ? 'readonly' : 'required' }} maxlength="16" pattern="\d{16}"
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 {{ $prefill['nik'] ? 'bg-slate-100 dark:bg-neutral-700 cursor-not-allowed' : 'bg-white dark:bg-neutral-900' }} text-sm font-mono outline-none">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-neutral-300 mb-1.5">No. HP / WhatsApp *</label>
                    <input type="text" name="no_hp" value="{{ old('no_hp', $prefill['no_hp']) }}" required maxlength="20" placeholder="08xxxxxxxxxx"
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-sm outline-none">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-neutral-300 mb-1.5">Jenis Kelamin</label>
                    <select name="jenis_kelamin"
                            class="w-full px-4 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-sm outline-none">
                        <option value="">— Pilih —</option>
                        <option value="L" @selected(in_array(old('jenis_kelamin', $prefill['jenis_kelamin']), ['L', 'LAKI-LAKI'], true))>Laki-laki</option>
                        <option value="P" @selected(in_array(old('jenis_kelamin', $prefill['jenis_kelamin']), ['P', 'PEREMPUAN'], true))>Perempuan</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-neutral-300 mb-1.5">Kecamatan</label>
                    <select name="kecamatan" x-model="kecamatan" @change="kelurahan = ''"
                            class="w-full px-4 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-sm outline-none">
                        <option value="">— Pilih Kecamatan —</option>
                        @foreach ($kecamatanList as $kec)
                            <option value="{{ $kec }}">{{ $kec }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-neutral-300 mb-1.5">Kelurahan</label>
                    <select name="kelurahan" x-model="kelurahan"
                            class="w-full px-4 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-sm outline-none">
                        <option value="">— Pilih Kelurahan —</option>
                        <template x-for="kel in kelurahanOptions" :key="kel">
                            <option :value="kel" x-text="kel"></option>
                        </template>
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 dark:text-neutral-300 mb-1.5">Alamat Lengkap *</label>
                    <textarea name="alamat" rows="2" required maxlength="1000"
                              class="w-full px-4 py-2.5 rounded-xl border border-slate-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 text-sm outline-none">{{ old('alamat', $prefill['alamat']) }}</textarea>
                </div>
            </div>
        </div>

        {{-- Berkas Persyaratan --}}
        <div class="pt-5 border-t border-slate-100 dark:border-neutral-700">
            <h2 class="font-display font-bold text-base text-slate-900 dark:text-white mb-1 flex items-center gap-2">
                <i class="ti ti-upload text-lg text-emerald-600"></i>
                3. Berkas Persyaratan (PDF/JPG/PNG, maks. 3MB)
            </h2>
            @if ($hasSavedKtp || $hasSavedKk)
                <p class="text-xs text-emerald-700 dark:text-emerald-400 mb-4 flex items-center gap-1.5">
                    <i class="ti ti-circle-check text-sm"></i>
                    Arsip KTP/KK dari pendaftaran Anda sudah tersimpan aman dan akan dilampirkan otomatis (unggah ulang hanya jika ada pembaruan).
                </p>
            @else
                <div class="mb-4"></div>
            @endif
            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-neutral-300 mb-1.5">
                        Surat Permohonan <span class="text-red-500">*</span>
                    </label>
                    <input type="file" name="surat_permohonan" required accept=".pdf,.jpg,.jpeg,.png"
                           class="block w-full text-xs text-slate-500 dark:text-neutral-400 file:mr-3 file:py-2 file:px-3 file:rounded-xl file:border-0 file:bg-emerald-50 dark:file:bg-emerald-950/60 file:text-emerald-700 dark:file:text-emerald-300 file:font-semibold">
                    <p x-show="selectedProgram && selectedProgram.surat_hint" x-text="selectedProgram.surat_hint" x-cloak
                       class="mt-1 text-[11px] text-slate-500 dark:text-neutral-400"></p>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-neutral-300 mb-1.5">
                        SKTM dari Kantor Kelurahan <span class="text-red-500">*</span>
                    </label>
                    <input type="file" name="sktm" required accept=".pdf,.jpg,.jpeg,.png"
                           class="block w-full text-xs text-slate-500 dark:text-neutral-400 file:mr-3 file:py-2 file:px-3 file:rounded-xl file:border-0 file:bg-emerald-50 dark:file:bg-emerald-950/60 file:text-emerald-700 dark:file:text-emerald-300 file:font-semibold">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-neutral-300 mb-1.5">
                        Fotokopi / Foto KTP
                        @if ($hasSavedKtp)
                            <span class="font-normal text-slate-400">(Tersimpan — opsional ganti)</span>
                        @else
                            <span class="text-red-500">*</span>
                        @endif
                    </label>
                    <input type="file" name="ktp" {{ $hasSavedKtp ? '' : 'required' }} accept=".pdf,.jpg,.jpeg,.png"
                           class="block w-full text-xs text-slate-500 dark:text-neutral-400 file:mr-3 file:py-2 file:px-3 file:rounded-xl file:border-0 file:bg-emerald-50 dark:file:bg-emerald-950/60 file:text-emerald-700 dark:file:text-emerald-300 file:font-semibold">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-neutral-300 mb-1.5">
                        Fotokopi / Foto KK
                        @if ($hasSavedKk)
                            <span class="font-normal text-slate-400">(Tersimpan — opsional ganti)</span>
                        @else
                            <span class="text-red-500">*</span>
                        @endif
                    </label>
                    <input type="file" name="kk" {{ $hasSavedKk ? '' : 'required' }} accept=".pdf,.jpg,.jpeg,.png"
                           class="block w-full text-xs text-slate-500 dark:text-neutral-400 file:mr-3 file:py-2 file:px-3 file:rounded-xl file:border-0 file:bg-emerald-50 dark:file:bg-emerald-950/60 file:text-emerald-700 dark:file:text-emerald-300 file:font-semibold">
                </div>

                {{-- Lampiran Desil Terbaru (Wajib) --}}
                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-neutral-300 mb-1.5">
                        Lampiran Desil Terbaru <span class="text-red-500">*</span>
                    </label>
                    <input type="file" name="bukti_desil" required accept=".pdf,.jpg,.jpeg,.png"
                           class="block w-full text-xs text-slate-500 dark:text-neutral-400 file:mr-3 file:py-2 file:px-3 file:rounded-xl file:border-0 file:bg-emerald-50 dark:file:bg-emerald-950/60 file:text-emerald-700 dark:file:text-emerald-300 file:font-semibold">
                    @error('bukti_desil')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>

                {{-- RAB (Dinamis mis. Rutilahu) --}}
                <div x-show="selectedProgram && selectedProgram.requires_rab" x-cloak>
                    <label class="block text-xs font-bold text-slate-700 dark:text-neutral-300 mb-1.5">
                        RAB (Rencana Anggaran Biaya) <span class="text-red-500">*</span>
                    </label>
                    <input type="file" name="rab" :required="selectedProgram && selectedProgram.requires_rab" accept=".pdf,.jpg,.jpeg,.png"
                           class="block w-full text-xs text-slate-500 dark:text-neutral-400 file:mr-3 file:py-2 file:px-3 file:rounded-xl file:border-0 file:bg-emerald-50 dark:file:bg-emerald-950/60 file:text-emerald-700 dark:file:text-emerald-300 file:font-semibold">
                    @error('rab')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>

                {{-- Multi-Upload Foto Bukti Kondisi / Rumah / Usaha (Wajib) --}}
                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 dark:text-neutral-300 mb-1.5">
                        <span x-text="(selectedProgram && selectedProgram.foto_label ? selectedProgram.foto_label.replace(' *', '') : 'Foto Bukti Kondisi / Rumah / Usaha (min. 1, maks. 5 foto)')"></span>
                        <span class="text-red-500">*</span>
                    </label>
                    <input type="file" name="foto_kondisi[]" multiple required accept=".pdf,.jpg,.jpeg,.png"
                           class="block w-full text-xs text-slate-500 dark:text-neutral-400 file:mr-3 file:py-2 file:px-3 file:rounded-xl file:border-0 file:bg-emerald-50 dark:file:bg-emerald-950/60 file:text-emerald-700 dark:file:text-emerald-300 file:font-semibold">
                    <p class="mt-1 text-[11px] text-slate-500 dark:text-neutral-400"
                       x-text="selectedProgram && selectedProgram.foto_hint ? selectedProgram.foto_hint : 'Wajib unggah min. 1 foto (maks. 5 file @ 3MB).'"></p>
                    @error('foto_kondisi')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    @error('foto_kondisi.*')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 dark:text-neutral-300 mb-1.5">
                        Dokumen Pendukung Lainnya <span class="font-normal text-slate-400">(opsional)</span>
                    </label>
                    <input type="file" name="dokumen_lainnya" accept=".pdf,.jpg,.jpeg,.png"
                           class="block w-full text-xs text-slate-500 dark:text-neutral-400 file:mr-3 file:py-2 file:px-3 file:rounded-xl file:border-0 file:bg-slate-100 dark:file:bg-neutral-700 file:text-slate-700 dark:file:text-neutral-200 file:font-semibold">
                </div>
            </div>
        </div>

        <x-terms-consent-checkbox id="accept_terms_portal_ajukan" context="pengajuan permohonan bantuan" />

        <div class="pt-4 border-t border-slate-100 dark:border-neutral-700 flex justify-end gap-3">
            <a href="{{ route('portal-mustahik.dashboard') }}"
               class="px-5 py-3 rounded-xl border border-slate-300 dark:border-neutral-600 text-xs font-bold text-slate-700 dark:text-neutral-300 hover:bg-slate-50 dark:hover:bg-neutral-700">
                Batal
            </a>
            <button type="submit"
                    class="px-7 py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold shadow-md transition-all inline-flex items-center gap-2">
                <i class="ti ti-send text-base"></i>
                Kirim Pengajuan Bantuan
            </button>
        </div>
    </form>

</x-mustahik-portal-layout>
