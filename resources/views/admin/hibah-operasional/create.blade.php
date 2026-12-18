<x-app-layout>
    <x-slot name="title">Tambah Hibah / APBD Operasional</x-slot>

    <div class="p-4 sm:p-6 max-w-3xl mx-auto">
        <div class="bg-white dark:bg-neutral-800 rounded-2xl border border-slate-200 dark:border-neutral-700 p-6 shadow-sm">
            <div class="flex items-center justify-between border-b border-slate-100 dark:border-neutral-700 pb-4 mb-5">
                <div>
                    <h1 class="text-lg font-bold text-slate-900 dark:text-neutral-100">Catat Transaksi Hibah / APBD Operasional</h1>
                    <p class="text-xs text-slate-500 dark:text-neutral-400 mt-0.5">Mendukung pencatatan Kas Masuk (Penghimpunan) dan Kas Keluar (Operasional).</p>
                </div>
                <a href="{{ route('admin.hibah-operasional.index') }}" class="text-xs font-semibold text-slate-500 hover:text-slate-700 dark:text-neutral-400">← Kembali</a>
            </div>

            <form method="POST" action="{{ route('admin.hibah-operasional.store') }}" enctype="multipart/form-data" class="space-y-6">
                @csrf
                @include('admin.hibah-operasional._form')

                <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100 dark:border-neutral-700">
                    <a href="{{ route('admin.hibah-operasional.index') }}"
                        class="px-4 py-2.5 rounded-xl border border-slate-200 dark:border-neutral-700 text-xs font-semibold text-slate-600 dark:text-neutral-300 hover:bg-slate-50 dark:hover:bg-neutral-700">Batal</a>
                    <button type="submit"
                        class="px-5 py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-semibold shadow-sm transition">
                        Simpan Transaksi
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
