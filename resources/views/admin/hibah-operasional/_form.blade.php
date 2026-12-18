@php
    $isEdit = isset($item);
    $currentJenis = old('jenis_transaksi', $isEdit ? $item->jenis_transaksi : ($defaultJenis ?? \App\Models\HibahOperasional::JENIS_KAS_KELUAR));
@endphp

<div class="grid grid-cols-1 sm:grid-cols-2 gap-4"
     x-data="{ jenis: '{{ $currentJenis }}' }">
    <div>
        <label for="jenis_transaksi" class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1.5">
            Jenis Transaksi <span class="text-red-500">*</span>
        </label>
        <select id="jenis_transaksi" name="jenis_transaksi" x-model="jenis" required
            class="w-full rounded-xl border-slate-300 dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100 text-sm focus:border-emerald-500 focus:ring-emerald-500">
            @foreach (\App\Models\HibahOperasional::jenisOptions() as $val => $lbl)
                <option value="{{ $val }}" @selected($currentJenis === $val)>{{ $lbl }}</option>
            @endforeach
        </select>
        @error('jenis_transaksi') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="sumber_dana" class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1.5">
            Sumber Dana <span class="text-red-500">*</span>
        </label>
        <select id="sumber_dana" name="sumber_dana" required
            class="w-full rounded-xl border-slate-300 dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100 text-sm focus:border-emerald-500 focus:ring-emerald-500">
            @foreach (\App\Models\HibahOperasional::sumberDanaOptions() as $val => $lbl)
                <option value="{{ $val }}" @selected(old('sumber_dana', $isEdit ? $item->sumber_dana : 'HIBAH') === $val)>{{ $lbl }}</option>
            @endforeach
        </select>
        @error('sumber_dana') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="tanggal" class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1.5">
            Tanggal Transaksi <span class="text-red-500">*</span>
        </label>
        <input type="date" id="tanggal" name="tanggal" required
            value="{{ old('tanggal', $isEdit ? $item->tanggal->format('Y-m-d') : now()->format('Y-m-d')) }}"
            class="w-full rounded-xl border-slate-300 dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100 text-sm focus:border-emerald-500 focus:ring-emerald-500">
        @error('tanggal') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="nominal" class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1.5">
            Nominal (Rp) <span class="text-red-500">*</span>
        </label>
        <input type="text" id="nominal" name="nominal" required
            value="{{ old('nominal', $isEdit ? number_format((float) $item->nominal, fmod((float) $item->nominal, 1.0) !== 0.0 ? 2 : 0, '.', '') : '') }}"
            placeholder="Contoh: 10000000"
            class="w-full rounded-xl border-slate-300 dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100 text-sm font-mono focus:border-emerald-500 focus:ring-emerald-500">
        @error('nominal') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="kategori_kegiatan" class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1.5">
            Pos / Kategori Kegiatan
        </label>
        <input type="text" id="kategori_kegiatan" name="kategori_kegiatan" maxlength="150"
            value="{{ old('kategori_kegiatan', $isEdit ? $item->kategori_kegiatan : '') }}"
            :placeholder="jenis === 'kas_masuk' ? 'Contoh: KAS MASUK DANA HIBAH' : 'Contoh: HAK KEUANGAN AMIL / SOSIALISASI UPZ / KEBUTUHAN KANTOR'"
            class="w-full rounded-xl border-slate-300 dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100 text-sm focus:border-emerald-500 focus:ring-emerald-500">
        @error('kategori_kegiatan') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="sub_kegiatan" class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1.5">
            Sub Kegiatan (Opsional)
        </label>
        <input type="text" id="sub_kegiatan" name="sub_kegiatan" maxlength="150"
            value="{{ old('sub_kegiatan', $isEdit ? $item->sub_kegiatan : '') }}"
            placeholder="Contoh: PIMPINAN / KONSUMSI / ATK / PUBLIKASI"
            class="w-full rounded-xl border-slate-300 dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100 text-sm focus:border-emerald-500 focus:ring-emerald-500">
        @error('sub_kegiatan') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
    </div>

    <div class="sm:col-span-2">
        <label for="uraian" class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1.5">
            Uraian Transaksi <span class="text-red-500">*</span>
        </label>
        <input type="text" id="uraian" name="uraian" required maxlength="500"
            value="{{ old('uraian', $isEdit ? $item->uraian : '') }}"
            :placeholder="jenis === 'kas_masuk' ? 'Contoh: Pencairan Dana Hibah Tahap I Pemkot Kediri' : 'Contoh: Jamuan Prasmanan Raker / Honor Pimpinan Bulan Juli'"
            class="w-full rounded-xl border-slate-300 dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100 text-sm focus:border-emerald-500 focus:ring-emerald-500">
        @error('uraian') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="nama_penerima" class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1.5"
               x-text="jenis === 'kas_masuk' ? 'Pemberi / Instansi Sumber Dana' : 'Nama Penerima / Vendor'"></label>
        <input type="text" id="nama_penerima" name="nama_penerima" maxlength="255"
            value="{{ old('nama_penerima', $isEdit ? $item->nama_penerima : '') }}"
            :placeholder="jenis === 'kas_masuk' ? 'Contoh: PEMERINTAH KOTA KEDIRI' : 'Contoh: PIMPINAN BAZNAS KOTA KEDIRI / NIEK CATERING'"
            class="w-full rounded-xl border-slate-300 dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100 text-sm focus:border-emerald-500 focus:ring-emerald-500">
        @error('nama_penerima') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
    </div>

    <div x-show="jenis === 'kas_keluar'" x-cloak>
        <label for="kategori_sdm" class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1.5">
            Keterangan (SDM / NON SDM) <span class="text-red-500">*</span>
        </label>
        <select id="kategori_sdm" name="kategori_sdm" :required="jenis === 'kas_keluar'"
            class="w-full rounded-xl border-slate-300 dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100 text-sm focus:border-emerald-500 focus:ring-emerald-500">
            @foreach (\App\Models\HibahOperasional::kategoriSdmOptions() as $val => $lbl)
                <option value="{{ $val }}" @selected(old('kategori_sdm', $isEdit ? ($item->kategori_sdm ?? 'NON SDM') : 'NON SDM') === $val)>{{ $lbl }}</option>
            @endforeach
        </select>
        @error('kategori_sdm') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
    </div>

    <div class="sm:col-span-2">
        <label for="keterangan" class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1.5">
            Catatan Tambahan (Opsional)
        </label>
        <textarea id="keterangan" name="keterangan" rows="2" maxlength="1000"
            placeholder="Nomor SP2D / kuitansi / catatan..."
            class="w-full rounded-xl border-slate-300 dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100 text-sm focus:border-emerald-500 focus:ring-emerald-500">{{ old('keterangan', $isEdit ? $item->keterangan : '') }}</textarea>
        @error('keterangan') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
    </div>

    <div class="sm:col-span-2">
        <label for="bukti_file" class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1.5">
            Lampiran Dokumen / Nota (Opsional — PDF/JPG/PNG, maks. 3 MB)
        </label>
        <input type="file" id="bukti_file" name="bukti_file" accept=".pdf,.jpg,.jpeg,.png"
            class="block w-full text-xs text-slate-500 dark:text-neutral-400 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100">
        @if ($isEdit && $item->bukti_file)
            <p class="mt-1.5 text-xs text-slate-500 dark:text-neutral-400">
                Bukti tersimpan:
                <a href="{{ \Illuminate\Support\Facades\URL::signedRoute('file.download', ['path' => $item->bukti_file]) }}" target="_blank" class="text-emerald-700 dark:text-emerald-400 font-semibold hover:underline">Lihat Bukti</a>
            </p>
        @endif
        @error('bukti_file') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
    </div>
</div>
