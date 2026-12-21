@php
    $isEdit = isset($item);
    $mustahikPayload = $mustahiks->map(fn ($m) => [
        'id' => $m->id,
        'nama' => $m->nama,
        'nik' => $m->nik ?? '',
        'alamat' => $m->alamat ?? '',
        'rt' => $m->rt ?? '',
        'rw' => $m->rw ?? '',
        'kelurahan' => $m->kelurahan ?? '',
        'kecamatan' => $m->kecamatan ?? '',
        'pekerjaan' => $m->pekerjaan ?? '',
        'no_hp' => $m->no_hp ?? '',
    ])->values();
@endphp

<x-app-layout>
    <x-slot name="title">
        {{ $isEdit ? __('Edit Surat Permohonan') : __('Input Surat Permohonan') }}
    </x-slot>

    <div class="max-w-4xl mx-auto space-y-5"
         x-data="permohonanArsipForm(@js($mustahikPayload))">

        {{-- Opsi Tarik Cepat dari Permohonan Online (saat Tambah) --}}
        @if (! $isEdit && $onlinePermohonans->isNotEmpty())
            <div class="rounded-2xl border border-sky-200 bg-sky-50/70 p-4">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h3 class="text-sm font-bold text-sky-900">Tarik Langsung dari Pengajuan Online Website</h3>
                        <p class="text-xs text-sky-700">Jika mustahik sudah mengajukan bantuan lewat portal online, pilih di bawah untuk menyalin seluruh datanya ke arsip.</p>
                    </div>
                    <form method="POST" action="{{ route('admin.administrasi.arsip-surat.permohonan.pull-online') }}" class="flex items-center gap-2">
                        @csrf
                        <select name="permohonan_id" required class="rounded-xl border-sky-300 bg-white text-xs font-medium">
                            <option value="">-- Pilih Pengajuan Online --</option>
                            @foreach ($onlinePermohonans as $onl)
                                <option value="{{ $onl->id }}">{{ $onl->reference_number }} · {{ $onl->nama }} ({{ $onl->program?->nama ?? '-' }})</option>
                            @endforeach
                        </select>
                        <button type="submit" class="shrink-0 rounded-xl bg-sky-700 px-3.5 py-2 text-xs font-semibold text-white hover:bg-sky-800">Tarik Data</button>
                    </form>
                </div>
            </div>
        @endif

        <div class="rounded-2xl border border-slate-200 dark:border-neutral-800 bg-white dark:bg-neutral-900 p-6 shadow-sm">
            <div class="mb-5 flex flex-col gap-3 pb-4 border-b border-slate-100 dark:border-neutral-800 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-base font-bold text-slate-800 dark:text-neutral-100">{{ $isEdit ? 'Edit Arsip Surat Permohonan' : 'Input Manual Surat Permohonan (Datang Langsung ke Kantor)' }}</h2>
                    <p class="text-xs text-slate-500">Isi manual usulan perorangan / lembaga yang masuk ke kantor, atau ambil biodata dari Master Mustahik.</p>
                </div>

                <div class="flex items-center gap-2">
                    <select x-model="selectedMustahikId" @change="fillFromMustahik()"
                        class="rounded-xl border-slate-300 dark:border-neutral-700 dark:bg-neutral-800 text-xs max-w-xs">
                        <option value="">Isi cepat dari Master Mustahik...</option>
                        @foreach ($mustahiks as $m)
                            <option value="{{ $m->id }}" @selected((int) old('mustahik_id', $item->mustahik_id ?? 0) === $m->id)>
                                {{ $m->nama }} {{ $m->kelurahan ? '('.$m->kelurahan.')' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <form method="POST"
                action="{{ $isEdit ? route('admin.administrasi.arsip-surat.permohonan.update', $item) : route('admin.administrasi.arsip-surat.permohonan.store') }}"
                enctype="multipart/form-data"
                class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                @csrf
                @if ($isEdit)
                    @method('PUT')
                @endif

                <input type="hidden" name="mustahik_id" x-model="mustahikId">

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="no_proposal" class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1">No. Proposal</label>
                        <input type="text" id="no_proposal" name="no_proposal" maxlength="50"
                            value="{{ old('no_proposal', $isEdit ? $item->no_proposal : ($nextNoProposal ?? '')) }}"
                            class="w-full rounded-xl border-slate-300 dark:border-neutral-700 dark:bg-neutral-800 text-sm font-mono">
                    </div>
                    <div>
                        <label for="kategori_proposal" class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1">Kategori <span class="text-red-500">*</span></label>
                        <select id="kategori_proposal" name="kategori_proposal" required class="w-full rounded-xl border-slate-300 dark:border-neutral-700 dark:bg-neutral-800 text-sm">
                            <option value="PERORANGAN" @selected(old('kategori_proposal', $item->kategori_proposal ?? 'PERORANGAN') === 'PERORANGAN')>PERORANGAN</option>
                            <option value="LEMBAGA" @selected(old('kategori_proposal', $item->kategori_proposal ?? '') === 'LEMBAGA')>LEMBAGA</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="tanggal_masuk" class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1">Tgl Proposal Masuk</label>
                        <input type="date" id="tanggal_masuk" name="tanggal_masuk"
                            value="{{ old('tanggal_masuk', $isEdit ? $item->tanggal_masuk?->format('Y-m-d') : now()->format('Y-m-d')) }}"
                            class="w-full rounded-xl border-slate-300 dark:border-neutral-700 dark:bg-neutral-800 text-sm">
                    </div>
                    <div>
                        <label for="jam_pengajuan" class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1">Jam Pengajuan</label>
                        <input type="text" id="jam_pengajuan" name="jam_pengajuan" maxlength="20"
                            value="{{ old('jam_pengajuan', $isEdit ? $item->jam_pengajuan : now()->format('H:i')) }}"
                            class="w-full rounded-xl border-slate-300 dark:border-neutral-700 dark:bg-neutral-800 text-sm">
                    </div>
                </div>

                <div>
                    <label for="program_nama" class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1">Program</label>
                    <select id="program_nama" name="program_nama" class="w-full rounded-xl border-slate-300 dark:border-neutral-700 dark:bg-neutral-800 text-sm">
                        <option value="">-- Pilih Program --</option>
                        @foreach ($programOptions as $prog)
                            <option value="{{ $prog }}" @selected(old('program_nama', $item->program_nama ?? '') === $prog)>{{ $prog }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="jenis_proposal" class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1">Jenis Bantuan / Proposal</label>
                    <input list="jenis-proposal-list" id="jenis_proposal" name="jenis_proposal" maxlength="255"
                        value="{{ old('jenis_proposal', $item->jenis_proposal ?? '') }}"
                        placeholder="Pilih atau ketik jenis bantuan..."
                        class="w-full rounded-xl border-slate-300 dark:border-neutral-700 dark:bg-neutral-800 text-sm">
                    <datalist id="jenis-proposal-list">
                        @foreach ($jenisOptions as $opt)
                            <option value="{{ $opt }}">
                        @endforeach
                    </datalist>
                </div>

                <div>
                    <label for="nama_diusulkan" class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1">Nama yang Diusulkan (Mustahik) <span class="text-red-500">*</span></label>
                    <input type="text" id="nama_diusulkan" name="nama_diusulkan" required maxlength="255"
                        x-ref="namaDiusulkan"
                        value="{{ old('nama_diusulkan', $item->nama_diusulkan ?? '') }}"
                        class="w-full rounded-xl border-slate-300 dark:border-neutral-700 dark:bg-neutral-800 text-sm">
                    @error('nama_diusulkan') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="nama_pemohon" class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1">Nama Pemohon / Pengusul</label>
                    <input type="text" id="nama_pemohon" name="nama_pemohon" maxlength="255"
                        value="{{ old('nama_pemohon', $item->nama_pemohon ?? '') }}"
                        class="w-full rounded-xl border-slate-300 dark:border-neutral-700 dark:bg-neutral-800 text-sm">
                </div>

                <div>
                    <label for="nama_instansi" class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1">Nama Instansi / Pengantar (Opsional)</label>
                    <input type="text" id="nama_instansi" name="nama_instansi" maxlength="255"
                        value="{{ old('nama_instansi', $item->nama_instansi ?? '') }}"
                        class="w-full rounded-xl border-slate-300 dark:border-neutral-700 dark:bg-neutral-800 text-sm">
                </div>

                <div>
                    <label for="pimpinan_organisasi" class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1">Pimpinan Organisasi (Opsional)</label>
                    <input type="text" id="pimpinan_organisasi" name="pimpinan_organisasi" maxlength="255"
                        value="{{ old('pimpinan_organisasi', $item->pimpinan_organisasi ?? '') }}"
                        class="w-full rounded-xl border-slate-300 dark:border-neutral-700 dark:bg-neutral-800 text-sm">
                </div>

                <div>
                    <label for="nik" class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1">NIK (Terenkripsi Otomatis)</label>
                    <input type="text" id="nik" name="nik" maxlength="32" x-ref="nik"
                        value="{{ old('nik', $item->nik ?? '') }}"
                        class="w-full rounded-xl border-slate-300 dark:border-neutral-700 dark:bg-neutral-800 text-sm font-mono">
                </div>

                <div>
                    <label for="ttl" class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1">Tempat, Tanggal Lahir</label>
                    <input type="text" id="ttl" name="ttl" maxlength="150" placeholder="KEDIRI, 13/04/1960"
                        value="{{ old('ttl', $item->ttl ?? '') }}"
                        class="w-full rounded-xl border-slate-300 dark:border-neutral-700 dark:bg-neutral-800 text-sm">
                </div>

                <div>
                    <label for="no_hp" class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1">No. Telp / HP</label>
                    <input type="text" id="no_hp" name="no_hp" maxlength="32" x-ref="noHp"
                        value="{{ old('no_hp', $item->no_hp ?? '') }}"
                        class="w-full rounded-xl border-slate-300 dark:border-neutral-700 dark:bg-neutral-800 text-sm">
                </div>

                <div>
                    <label for="pekerjaan" class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1">Pekerjaan</label>
                    <input type="text" id="pekerjaan" name="pekerjaan" maxlength="150" x-ref="pekerjaan"
                        value="{{ old('pekerjaan', $item->pekerjaan ?? '') }}"
                        class="w-full rounded-xl border-slate-300 dark:border-neutral-700 dark:bg-neutral-800 text-sm">
                </div>

                <div class="sm:col-span-2 grid grid-cols-1 sm:grid-cols-6 gap-3">
                    <div class="sm:col-span-4">
                        <label for="alamat" class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1">Alamat Jalan / Lingkungan</label>
                        <input type="text" id="alamat" name="alamat" maxlength="500" x-ref="alamat"
                            value="{{ old('alamat', $item->alamat ?? '') }}"
                            class="w-full rounded-xl border-slate-300 dark:border-neutral-700 dark:bg-neutral-800 text-sm">
                    </div>
                    <div>
                        <label for="rt" class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1">RT</label>
                        <input type="text" id="rt" name="rt" maxlength="15" x-ref="rt"
                            value="{{ old('rt', $item->rt ?? '') }}"
                            class="w-full rounded-xl border-slate-300 dark:border-neutral-700 dark:bg-neutral-800 text-sm">
                    </div>
                    <div>
                        <label for="rw" class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1">RW</label>
                        <input type="text" id="rw" name="rw" maxlength="15" x-ref="rw"
                            value="{{ old('rw', $item->rw ?? '') }}"
                            class="w-full rounded-xl border-slate-300 dark:border-neutral-700 dark:bg-neutral-800 text-sm">
                    </div>
                </div>

                <div>
                    <label for="kecamatan" class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1">Kecamatan</label>
                    <input list="kecamatan-list" id="kecamatan" name="kecamatan" maxlength="120" x-ref="kecamatan"
                        value="{{ old('kecamatan', $item->kecamatan ?? '') }}"
                        class="w-full rounded-xl border-slate-300 dark:border-neutral-700 dark:bg-neutral-800 text-sm">
                    <datalist id="kecamatan-list">
                        @foreach (array_keys($kelurahanMap) as $kec)
                            <option value="{{ $kec }}">
                        @endforeach
                    </datalist>
                </div>

                <div>
                    <label for="kelurahan" class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1">Kelurahan</label>
                    <input list="kelurahan-list" id="kelurahan" name="kelurahan" maxlength="120" x-ref="kelurahan"
                        value="{{ old('kelurahan', $item->kelurahan ?? '') }}"
                        class="w-full rounded-xl border-slate-300 dark:border-neutral-700 dark:bg-neutral-800 text-sm">
                    <datalist id="kelurahan-list">
                        @foreach ($kelurahanMap as $list)
                            @foreach ($list as $kel)
                                <option value="{{ $kel }}">
                            @endforeach
                        @endforeach
                    </datalist>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="nominal" class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1">Nominal Usulan (Rp)</label>
                        <input type="text" id="nominal" name="nominal"
                            value="{{ old('nominal', $isEdit && $item->nominal !== null ? number_format((float) $item->nominal, 0, '.', '') : '') }}"
                            class="w-full rounded-xl border-slate-300 dark:border-neutral-700 dark:bg-neutral-800 text-sm font-mono">
                    </div>
                    <div>
                        <label for="status_selesai" class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1">Status Selesai <span class="text-red-500">*</span></label>
                        <select id="status_selesai" name="status_selesai" required class="w-full rounded-xl border-slate-300 dark:border-neutral-700 dark:bg-neutral-800 text-sm">
                            <option value="BELUM" @selected(old('status_selesai', $item->status_selesai ?? 'BELUM') === 'BELUM')>BELUM</option>
                            <option value="SUDAH" @selected(old('status_selesai', $item->status_selesai ?? '') === 'SUDAH')>SUDAH</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="keterangan" class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1">Status Progres <span class="text-red-500">*</span></label>
                        <select id="keterangan" name="keterangan" required class="w-full rounded-xl border-slate-300 dark:border-neutral-700 dark:bg-neutral-800 text-sm">
                            @foreach ($keteranganOptions as $ket)
                                <option value="{{ $ket }}" @selected(old('keterangan', $item->keterangan ?? 'In Progress') === $ket)>{{ $ket }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="tanggal_realisasi" class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1">Tgl / Ket. Realisasi</label>
                        <input type="text" id="tanggal_realisasi" name="tanggal_realisasi" maxlength="120"
                            value="{{ old('tanggal_realisasi', $item->tanggal_realisasi ?? '') }}"
                            class="w-full rounded-xl border-slate-300 dark:border-neutral-700 dark:bg-neutral-800 text-sm">
                    </div>
                </div>

                <div>
                    <label for="berkas_file" class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1">Upload Berkas Proposal (PDF/JPG/PNG, maks. 5 MB)</label>
                    <input type="file" id="berkas_file" name="berkas_file" accept=".pdf,.jpg,.jpeg,.png"
                        class="block w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-emerald-50 file:text-emerald-700">
                    @if ($isEdit && $item->berkas_file)
                        <a href="{{ \Illuminate\Support\Facades\URL::signedRoute('file.download', ['path' => $item->berkas_file]) }}" target="_blank" class="mt-1 inline-block text-xs font-semibold text-emerald-700 hover:underline">Lihat berkas tersimpan</a>
                    @endif
                </div>

                <div>
                    <label for="link_berkas" class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1">Link Berkas Google Drive / Portal</label>
                    <input type="url" id="link_berkas" name="link_berkas" maxlength="1000"
                        value="{{ old('link_berkas', $item->link_berkas ?? '') }}"
                        class="w-full rounded-xl border-slate-300 dark:border-neutral-700 dark:bg-neutral-800 text-sm">
                </div>

                <div class="sm:col-span-2 flex justify-end gap-2 pt-3 border-t border-slate-100 dark:border-neutral-800">
                    <a href="{{ route('admin.administrasi.arsip-surat.index', ['tab' => 'permohonan']) }}" class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50">Batal</a>
                    <button type="submit" class="rounded-xl bg-emerald-700 px-5 py-2 text-xs font-semibold text-white hover:bg-emerald-800">Simpan Arsip Permohonan</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function permohonanArsipForm(mustahiks) {
            return {
                mustahikId: @js((string) old('mustahik_id', $item->mustahik_id ?? '')),
                selectedMustahikId: @js((string) old('mustahik_id', $item->mustahik_id ?? '')),
                fillFromMustahik() {
                    const id = parseInt(this.selectedMustahikId || '0', 10);
                    this.mustahikId = id ? String(id) : '';
                    const m = mustahiks.find(item => item.id === id);
                    if (!m) return;

                    this.$refs.namaDiusulkan.value = m.nama || '';
                    this.$refs.nik.value = m.nik || '';
                    this.$refs.noHp.value = m.no_hp || '';
                    this.$refs.pekerjaan.value = m.pekerjaan || '';
                    this.$refs.alamat.value = m.alamat || '';
                    this.$refs.rt.value = m.rt || '';
                    this.$refs.rw.value = m.rw || '';
                    this.$refs.kelurahan.value = m.kelurahan || '';
                    this.$refs.kecamatan.value = m.kecamatan || '';
                },
            };
        }
    </script>
</x-app-layout>
