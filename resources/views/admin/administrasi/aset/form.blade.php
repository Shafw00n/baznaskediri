@php
    $isEdit = isset($item);
@endphp

<x-app-layout>
    <x-slot name="title">
        {{ $isEdit ? __('Edit Aset Inventaris') : __('Tambah & Penomoran Aset Baru') }}
    </x-slot>

    <div class="max-w-4xl mx-auto rounded-2xl border border-slate-200 dark:border-neutral-800 bg-white dark:bg-neutral-900 p-6 shadow-sm"
         x-data="asetNumberingForm({
             noUrut: @js(old('no_urut', $isEdit ? $item->no_urut : $nextNoUrut)),
             kategoriKode: @js(old('kategori_aset_kode', $item->kategori_aset_kode ?? '01')),
             kelompokKode: @js(old('kelompok_barang_kode', $item->kelompok_barang_kode ?? '04')),
             jenisKode: @js(old('jenis_barang_kode', $item->jenis_barang_kode ?? '03')),
             jenisLabel: @js(old('jenis_barang_label', $item->jenis_barang ?? 'Komputer')),
             typeKode: @js(old('type_barang_kode', $item->type_barang_kode ?? 'KOM')),
             golonganLabel: @js(old('golongan_barang_label', $item->golongan_barang ?? 'CPU Kantor')),
             sumberKode: @js(old('sumber_dana_kode', $item->sumber_dana_kode ?? 'AML')),
             tahun: @js((string) old('tahun', $item->tahun ?? now()->format('Y'))),
             types: @js($typeOptions),
         })">

        {{-- Preview Live Nomor Aset --}}
        <div class="mb-6 rounded-2xl border border-emerald-200 dark:border-emerald-800 bg-emerald-50/60 dark:bg-emerald-950/30 p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-700 dark:text-emerald-400">Preview Nomor Aset Otomatis</span>
                <div class="mt-1 font-mono text-xl font-extrabold text-emerald-900 dark:text-emerald-200 tracking-wide" x-text="generatedNoAset"></div>
            </div>
            <div class="text-right text-[11px] text-emerald-700 dark:text-emerald-300">
                Format: URUT / TYPE / KAT / KEL / JNS / SUMBER / TAHUN
            </div>
        </div>

        <form method="POST"
            action="{{ $isEdit ? route('admin.administrasi.aset.update', $item) : route('admin.administrasi.aset.store') }}"
            enctype="multipart/form-data"
            class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

            <input type="hidden" name="no_aset" :value="generatedNoAset">
            <input type="hidden" name="jenis_barang_label" :value="jenisLabel">
            <input type="hidden" name="golongan_barang_label" :value="golonganLabel">

            <div>
                <label for="no_urut" class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1">No. Urut Barang <span class="text-red-500">*</span></label>
                <input type="text" id="no_urut" name="no_urut" required maxlength="10" x-model="noUrut"
                    class="w-full rounded-xl border-slate-300 dark:border-neutral-700 dark:bg-neutral-800 text-sm font-mono">
                @error('no_urut') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="tahun" class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1">Tahun Perolehan <span class="text-red-500">*</span></label>
                <input type="number" id="tahun" name="tahun" required min="2000" max="2100" x-model="tahun"
                    class="w-full rounded-xl border-slate-300 dark:border-neutral-700 dark:bg-neutral-800 text-sm font-mono">
            </div>

            <div class="sm:col-span-2">
                <label for="nama_barang" class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1">Nama Barang / Aset <span class="text-red-500">*</span></label>
                <input type="text" id="nama_barang" name="nama_barang" required maxlength="255"
                    value="{{ old('nama_barang', $item->nama_barang ?? '') }}"
                    placeholder="Contoh: CPU KOMPUTER PELAKSANA BIDANG 2 / PRINTER EPSON"
                    class="w-full rounded-xl border-slate-300 dark:border-neutral-700 dark:bg-neutral-800 text-sm">
                @error('nama_barang') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="merk_barang" class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1">Merk / Spesifikasi Barang</label>
                <input type="text" id="merk_barang" name="merk_barang" maxlength="255"
                    value="{{ old('merk_barang', $item->merk_barang ?? '') }}"
                    class="w-full rounded-xl border-slate-300 dark:border-neutral-700 dark:bg-neutral-800 text-sm">
            </div>

            <div>
                <label for="nama_toko" class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1">Nama Toko / Penyedia Pembelian</label>
                <input type="text" id="nama_toko" name="nama_toko" maxlength="255"
                    value="{{ old('nama_toko', $item->nama_toko ?? '') }}"
                    class="w-full rounded-xl border-slate-300 dark:border-neutral-700 dark:bg-neutral-800 text-sm">
            </div>

            <div>
                <label for="type_barang_kode" class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1">Type / Golongan Barang (DD) <span class="text-red-500">*</span></label>
                <select id="type_barang_kode" name="type_barang_kode" x-model="typeKode" @change="onTypeChanged()" required
                    class="w-full rounded-xl border-slate-300 dark:border-neutral-700 dark:bg-neutral-800 text-sm">
                    @foreach ($typeOptions as $kode => $meta)
                        <option value="{{ $kode }}">{{ $kode }} — {{ $meta['label'] }} ({{ $meta['jenis'] }})</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="kategori_aset_kode" class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1">Kategori Aset (AA) <span class="text-red-500">*</span></label>
                <select id="kategori_aset_kode" name="kategori_aset_kode" x-model="kategoriKode" required
                    class="w-full rounded-xl border-slate-300 dark:border-neutral-700 dark:bg-neutral-800 text-sm">
                    @foreach ($kategoriOptions as $kode => $meta)
                        <option value="{{ $kode }}">{{ $kode }} — {{ $meta['label'] }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="kelompok_barang_kode" class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1">Kelompok Barang (BB) <span class="text-red-500">*</span></label>
                <select id="kelompok_barang_kode" name="kelompok_barang_kode" x-model="kelompokKode" required
                    class="w-full rounded-xl border-slate-300 dark:border-neutral-700 dark:bg-neutral-800 text-sm">
                    @foreach ($kelompokOptions as $kode => $meta)
                        <option value="{{ $kode }}">{{ $kode }} — {{ $meta['label'] }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="jenis_barang_kode" class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1">Kode Jenis Barang (CC) <span class="text-red-500">*</span></label>
                <input type="text" id="jenis_barang_kode" name="jenis_barang_kode" x-model="jenisKode" required maxlength="10"
                    class="w-full rounded-xl border-slate-300 dark:border-neutral-700 dark:bg-neutral-800 text-sm font-mono">
            </div>

            <div>
                <label for="sumber_dana_kode" class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1">Sumber Dana (G) <span class="text-red-500">*</span></label>
                <select id="sumber_dana_kode" name="sumber_dana_kode" x-model="sumberKode" required
                    class="w-full rounded-xl border-slate-300 dark:border-neutral-700 dark:bg-neutral-800 text-sm">
                    @foreach ($sumberOptions as $kode => $lbl)
                        <option value="{{ $kode }}">{{ $kode }} — {{ $lbl }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="harga" class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1">Harga Perolehan (Rp) <span class="text-red-500">*</span></label>
                <input type="text" id="harga" name="harga" required
                    value="{{ old('harga', $isEdit ? number_format((float) $item->harga, 0, '.', '') : '0') }}"
                    class="w-full rounded-xl border-slate-300 dark:border-neutral-700 dark:bg-neutral-800 text-sm font-mono">
            </div>

            <div>
                <label for="tanggal_pembelian" class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1">Tanggal Pembelian</label>
                <input type="date" id="tanggal_pembelian" name="tanggal_pembelian"
                    @change="if ($event.target.value) tahun = $event.target.value.slice(0, 4)"
                    value="{{ old('tanggal_pembelian', $isEdit ? $item->tanggal_pembelian?->format('Y-m-d') : now()->format('Y-m-d')) }}"
                    class="w-full rounded-xl border-slate-300 dark:border-neutral-700 dark:bg-neutral-800 text-sm">
            </div>

            <div>
                <label for="kondisi" class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1">Kondisi Barang <span class="text-red-500">*</span></label>
                <select id="kondisi" name="kondisi" required class="w-full rounded-xl border-slate-300 dark:border-neutral-700 dark:bg-neutral-800 text-sm">
                    @foreach ($kondisiOptions as $k => $desc)
                        <option value="{{ $k }}" @selected(old('kondisi', $item->kondisi ?? 'Baik') === $k)>{{ $k }}</option>
                    @endforeach
                </select>
            </div>

            <div class="sm:col-span-2">
                <label for="penanggung_jawab" class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1">Penanggung Jawab Aset</label>
                <input type="text" id="penanggung_jawab" name="penanggung_jawab" maxlength="255"
                    value="{{ old('penanggung_jawab', $item->penanggung_jawab ?? '') }}"
                    placeholder="Contoh: Pelaksana Bidang 4 / Nama Petugas"
                    class="w-full rounded-xl border-slate-300 dark:border-neutral-700 dark:bg-neutral-800 text-sm">
            </div>

            <div>
                <label for="bukti_kwitansi_file" class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1">Upload Kwitansi Pembelian (PDF/JPG/PNG)</label>
                <input type="file" id="bukti_kwitansi_file" name="bukti_kwitansi_file" accept=".pdf,.jpg,.jpeg,.png"
                    class="block w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-emerald-50 file:text-emerald-700">
                @if ($isEdit && $item->bukti_kwitansi_file)
                    <a href="{{ \Illuminate\Support\Facades\URL::signedRoute('file.download', ['path' => $item->bukti_kwitansi_file]) }}" target="_blank" class="mt-1 inline-block text-xs font-semibold text-emerald-700 hover:underline">Lihat kwitansi tersimpan</a>
                @endif
            </div>

            <div>
                <label for="bukti_kwitansi_link" class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1">Link Kwitansi Eksternal (Opsional)</label>
                <input type="url" id="bukti_kwitansi_link" name="bukti_kwitansi_link" maxlength="1000"
                    value="{{ old('bukti_kwitansi_link', $item->bukti_kwitansi_link ?? '') }}"
                    class="w-full rounded-xl border-slate-300 dark:border-neutral-700 dark:bg-neutral-800 text-sm">
            </div>

            <div>
                <label for="surat_pj_file" class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1">Upload Surat Penanggung Jawab (PDF/JPG/PNG)</label>
                <input type="file" id="surat_pj_file" name="surat_pj_file" accept=".pdf,.jpg,.jpeg,.png"
                    class="block w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-emerald-50 file:text-emerald-700">
                @if ($isEdit && $item->surat_pj_file)
                    <a href="{{ \Illuminate\Support\Facades\URL::signedRoute('file.download', ['path' => $item->surat_pj_file]) }}" target="_blank" class="mt-1 inline-block text-xs font-semibold text-emerald-700 hover:underline">Lihat surat PJ tersimpan</a>
                @endif
            </div>

            <div>
                <label for="surat_pj_link" class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1">Link Surat PJ Eksternal (Opsional)</label>
                <input type="url" id="surat_pj_link" name="surat_pj_link" maxlength="1000"
                    value="{{ old('surat_pj_link', $item->surat_pj_link ?? '') }}"
                    class="w-full rounded-xl border-slate-300 dark:border-neutral-700 dark:bg-neutral-800 text-sm">
            </div>

            <div class="sm:col-span-2">
                <label for="keterangan" class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1">Keterangan</label>
                <textarea id="keterangan" name="keterangan" rows="2" maxlength="1000"
                    class="w-full rounded-xl border-slate-300 dark:border-neutral-700 dark:bg-neutral-800 text-sm">{{ old('keterangan', $item->keterangan ?? '') }}</textarea>
            </div>

            <div class="sm:col-span-2 flex justify-end gap-2 pt-3 border-t border-slate-100 dark:border-neutral-800">
                <a href="{{ route('admin.administrasi.aset.index') }}" class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50">Batal</a>
                <button type="submit" class="rounded-xl bg-emerald-700 px-5 py-2 text-xs font-semibold text-white hover:bg-emerald-800">Simpan Data Aset</button>
            </div>
        </form>
    </div>

    <script>
        function asetNumberingForm(cfg) {
            return {
                noUrut: cfg.noUrut || '0001',
                kategoriKode: cfg.kategoriKode || '01',
                kelompokKode: cfg.kelompokKode || '04',
                jenisKode: cfg.jenisKode || '03',
                jenisLabel: cfg.jenisLabel || 'Komputer',
                typeKode: cfg.typeKode || 'KOM',
                golonganLabel: cfg.golonganLabel || 'CPU Kantor',
                sumberKode: cfg.sumberKode || 'AML',
                tahun: cfg.tahun || String(new Date().getFullYear()),
                types: cfg.types || {},

                onTypeChanged() {
                    const t = this.types[this.typeKode];
                    if (!t) return;
                    this.kelompokKode = t.kelompok_kode;
                    this.jenisKode = t.jenis_kode;
                    this.jenisLabel = t.jenis;
                    this.golonganLabel = t.label;
                },

                get generatedNoAset() {
                    const cleanUrut = String(parseInt(String(this.noUrut).replace(/\D/g, ''), 10) || 1).padStart(4, '0');
                    const kat = String(this.kategoriKode || '01').padStart(2, '0');
                    const kel = String(this.kelompokKode || '04').padStart(2, '0');
                    const jns = String(this.jenisKode || '01').padStart(2, '0');
                    return [cleanUrut, this.typeKode, kat, kel, jns, this.sumberKode, this.tahun].join('/');
                },
            };
        }
    </script>
</x-app-layout>
