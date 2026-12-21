@php
    $isEdit = isset($item);
@endphp

<x-app-layout>
    <x-slot name="title">
        {{ $isEdit ? __('Edit Surat Keluar') : __('Catat Surat Keluar') }}
    </x-slot>

    <div class="max-w-3xl mx-auto rounded-2xl border border-slate-200 dark:border-neutral-800 bg-white dark:bg-neutral-900 p-6 shadow-sm">
        <div class="mb-5 pb-4 border-b border-slate-100 dark:border-neutral-800">
            <h2 class="text-base font-bold text-slate-800 dark:text-neutral-100">{{ $isEdit ? 'Edit Agenda Surat Keluar' : 'Catat Agenda Surat Keluar Baru' }}</h2>
            <p class="text-xs text-slate-500">Penomoran &amp; pengarsipan surat resmi keluar BAZNAS Kota Kediri.</p>
        </div>

        <form method="POST"
            action="{{ $isEdit ? route('admin.administrasi.arsip-surat.keluar.update', $item) : route('admin.administrasi.arsip-surat.keluar.store') }}"
            enctype="multipart/form-data"
            class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

            <div>
                <label for="no_agenda" class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1">No. Agenda</label>
                <input type="number" id="no_agenda" name="no_agenda" min="1"
                    value="{{ old('no_agenda', $isEdit ? $item->no_agenda : ($nextAgenda ?? 1)) }}"
                    class="w-full rounded-xl border-slate-300 dark:border-neutral-700 dark:bg-neutral-800 text-sm">
            </div>

            <div>
                <label for="status_proses" class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1">Status Arsip <span class="text-red-500">*</span></label>
                <select id="status_proses" name="status_proses" required class="w-full rounded-xl border-slate-300 dark:border-neutral-700 dark:bg-neutral-800 text-sm">
                    <option value="SUDAH" @selected(old('status_proses', $item->status_proses ?? 'SUDAH') === 'SUDAH')>SUDAH</option>
                    <option value="BELUM" @selected(old('status_proses', $item->status_proses ?? '') === 'BELUM')>BELUM</option>
                </select>
            </div>

            <div>
                <label for="no_surat" class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1">Nomor Surat Keluar <span class="text-red-500">*</span></label>
                <input type="text" id="no_surat" name="no_surat" required maxlength="150"
                    value="{{ old('no_surat', $isEdit ? $item->no_surat : ($suggestedNoSurat ?? '')) }}"
                    class="w-full rounded-xl border-slate-300 dark:border-neutral-700 dark:bg-neutral-800 text-sm font-mono">
                @error('no_surat') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="tanggal_surat_keluar" class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1">Tanggal Surat Keluar</label>
                <input type="date" id="tanggal_surat_keluar" name="tanggal_surat_keluar"
                    value="{{ old('tanggal_surat_keluar', $isEdit ? $item->tanggal_surat_keluar?->format('Y-m-d') : now()->format('Y-m-d')) }}"
                    class="w-full rounded-xl border-slate-300 dark:border-neutral-700 dark:bg-neutral-800 text-sm">
            </div>

            <div class="sm:col-span-2">
                <label for="tujuan" class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1">Tujuan Surat <span class="text-red-500">*</span></label>
                <input type="text" id="tujuan" name="tujuan" required maxlength="255"
                    value="{{ old('tujuan', $item->tujuan ?? '') }}"
                    placeholder="Contoh: Ketua UPZ Se-Kota Kediri / BAZNAS RI"
                    class="w-full rounded-xl border-slate-300 dark:border-neutral-700 dark:bg-neutral-800 text-sm">
                @error('tujuan') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div class="sm:col-span-2">
                <label for="perihal" class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1">Perihal <span class="text-red-500">*</span></label>
                <textarea id="perihal" name="perihal" rows="2" required maxlength="500"
                    class="w-full rounded-xl border-slate-300 dark:border-neutral-700 dark:bg-neutral-800 text-sm">{{ old('perihal', $item->perihal ?? '') }}</textarea>
                @error('perihal') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="berkas_file" class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1">Upload Scan Surat (PDF/JPG/PNG, maks. 5 MB)</label>
                <input type="file" id="berkas_file" name="berkas_file" accept=".pdf,.jpg,.jpeg,.png"
                    class="block w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-emerald-50 file:text-emerald-700">
                @if ($isEdit && $item->berkas_file)
                    <a href="{{ \Illuminate\Support\Facades\URL::signedRoute('file.download', ['path' => $item->berkas_file]) }}" target="_blank" class="mt-1 inline-block text-xs font-semibold text-emerald-700 hover:underline">Lihat berkas tersimpan</a>
                @endif
            </div>

            <div>
                <label for="link_berkas" class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1">Link Berkas Google Drive (Opsional)</label>
                <input type="url" id="link_berkas" name="link_berkas" maxlength="1000"
                    value="{{ old('link_berkas', $item->link_berkas ?? '') }}" placeholder="https://drive.google.com/..."
                    class="w-full rounded-xl border-slate-300 dark:border-neutral-700 dark:bg-neutral-800 text-sm">
            </div>

            <div class="sm:col-span-2 flex justify-end gap-2 pt-3 border-t border-slate-100 dark:border-neutral-800">
                <a href="{{ route('admin.administrasi.arsip-surat.index', ['tab' => 'surat_keluar']) }}" class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50">Batal</a>
                <button type="submit" class="rounded-xl bg-emerald-700 px-5 py-2 text-xs font-semibold text-white hover:bg-emerald-800">Simpan Surat Keluar</button>
            </div>
        </form>
    </div>
</x-app-layout>
