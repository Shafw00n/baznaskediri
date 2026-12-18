@php
    $isEdit = isset($item);
@endphp

<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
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
            Nominal Pengeluaran (Rp) <span class="text-red-500">*</span>
        </label>
        <input type="text" id="nominal" name="nominal" required
            value="{{ old('nominal', $isEdit ? number_format((float) $item->nominal, fmod((float) $item->nominal, 1.0) !== 0.0 ? 2 : 0, '.', '') : '') }}"
            placeholder="Contoh: 11350000 atau 4421.94"
            class="w-full rounded-xl border-slate-300 dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100 text-sm font-mono focus:border-emerald-500 focus:ring-emerald-500">
        @error('nominal') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="sumber_amil" class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1.5">
            Sumber Amil <span class="text-red-500">*</span>
        </label>
        <select id="sumber_amil" name="sumber_amil" required
            class="w-full rounded-xl border-slate-300 dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100 text-sm focus:border-emerald-500 focus:ring-emerald-500">
            @foreach (\App\Models\AmilOperasional::sumberOptions() as $val => $lbl)
                <option value="{{ $val }}" @selected(old('sumber_amil', $isEdit ? $item->sumber_amil : 'INFAK') === $val)>{{ $lbl }}</option>
            @endforeach
        </select>
        @error('sumber_amil') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="kategori_sdm" class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1.5">
            Kategori Belanja (SDM / Non SDM) <span class="text-red-500">*</span>
        </label>
        <select id="kategori_sdm" name="kategori_sdm" required
            class="w-full rounded-xl border-slate-300 dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100 text-sm focus:border-emerald-500 focus:ring-emerald-500">
            @foreach (\App\Models\AmilOperasional::kategoriSdmOptions() as $val => $lbl)
                <option value="{{ $val }}" @selected(old('kategori_sdm', $isEdit ? $item->kategori_sdm : 'Non SDM') === $val)>{{ $lbl }}</option>
            @endforeach
        </select>
        @error('kategori_sdm') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
    </div>

    <div class="sm:col-span-2">
        <label for="uraian" class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1.5">
            Uraian Pengeluaran Operasional <span class="text-red-500">*</span>
        </label>
        <input type="text" id="uraian" name="uraian" required maxlength="500"
            value="{{ old('uraian', $isEdit ? $item->uraian : '') }}"
            placeholder="Contoh: GAJI STAF PELAKSANA (BULAN DESEMBER) / BAYAR LISTRIK KANTOR"
            class="w-full rounded-xl border-slate-300 dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100 text-sm focus:border-emerald-500 focus:ring-emerald-500">
        @error('uraian') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
    </div>

    <div class="sm:col-span-2">
        <label for="penerima" class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1.5">
            Penerima / Rekanan / Bank <span class="text-red-500">*</span>
        </label>
        <input type="text" id="penerima" name="penerima" required maxlength="255"
            value="{{ old('penerima', $isEdit ? $item->penerima : '') }}"
            placeholder="Contoh: PELAKSANA BAZNAS KOTA KEDIRI / BANK JATIM"
            class="w-full rounded-xl border-slate-300 dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100 text-sm focus:border-emerald-500 focus:ring-emerald-500">
        @error('penerima') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
    </div>

    <div class="sm:col-span-2">
        <label for="keterangan" class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1.5">
            Keterangan Tambahan (Opsional)
        </label>
        <textarea id="keterangan" name="keterangan" rows="2" maxlength="1000"
            placeholder="Catatan transaksi atau nomor nota..."
            class="w-full rounded-xl border-slate-300 dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100 text-sm focus:border-emerald-500 focus:ring-emerald-500">{{ old('keterangan', $isEdit ? $item->keterangan : '') }}</textarea>
        @error('keterangan') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
    </div>

    <div class="sm:col-span-2">
        <label for="bukti_file" class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1.5">
            Lampiran Nota / Bukti (Opsional — PDF/JPG/PNG, maks. 3 MB)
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
