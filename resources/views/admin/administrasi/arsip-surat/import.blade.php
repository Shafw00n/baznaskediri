<x-app-layout>
    <x-slot name="title">
        {{ __('Impor Arsip Surat Excel') }}
    </x-slot>

    <div class="max-w-3xl mx-auto rounded-2xl border border-slate-200 dark:border-neutral-800 bg-white dark:bg-neutral-900 p-6 shadow-sm">
        <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3 border-b border-slate-100 dark:border-neutral-800 pb-4">
            <div>
                <h2 class="text-base font-bold text-slate-800 dark:text-neutral-100">Impor Workbook Arsip Surat (.xlsx)</h2>
                <p class="mt-1 text-xs text-slate-500 dark:text-neutral-400">
                    Mendukung <strong>Template sistem</strong>, <strong>file hasil Ekspor Excel</strong>, maupun file asli <strong>ARSIP SURAT MASUK, SURAT KELUAR DAN SURAT PERMOHONAN.xlsx</strong> (otomatis membaca sheet <em>SURAT MASUK</em>, <em>SURAT KELUAR</em>, dan <em>PERMOHONAN MASUK</em> tanpa duplikasi).
                </p>
            </div>
            <a href="{{ route('admin.administrasi.arsip-surat.template') }}"
                class="inline-flex items-center gap-1.5 rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2 text-xs font-semibold text-emerald-700 hover:bg-emerald-100 transition shrink-0">
                <i class="ti ti-download text-sm"></i> Unduh Template (.xlsx)
            </a>
        </div>

        <form method="POST" action="{{ route('admin.administrasi.arsip-surat.import.commit') }}" enctype="multipart/form-data" class="mt-5 space-y-4">
            @csrf
            <div>
                <label for="file" class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1.5">Pilih File Excel (.xlsx, maks. 10 MB)</label>
                <input type="file" id="file" name="file" accept=".xlsx" required
                    class="block w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100">
                @error('file') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100 dark:border-neutral-800">
                <a href="{{ route('admin.administrasi.arsip-surat.index') }}" class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50">Kembali</a>
                <button type="submit" class="rounded-xl bg-emerald-700 px-5 py-2 text-xs font-semibold text-white hover:bg-emerald-800">Mulai Impor Data</button>
            </div>
        </form>
    </div>
</x-app-layout>
