<x-app-layout>
    <x-slot name="title">Import Excel Amil Operasional</x-slot>

    <div class="p-4 sm:p-6 max-w-5xl mx-auto space-y-5">
        <div class="bg-white dark:bg-neutral-800 rounded-2xl border border-slate-200 dark:border-neutral-700 p-6 shadow-sm">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-slate-100 dark:border-neutral-700 pb-4 mb-5">
                <div>
                    <h1 class="text-lg font-bold text-slate-900 dark:text-neutral-100">Import Excel Amil Operasional (.xlsx)</h1>
                    <p class="text-xs text-slate-500 dark:text-neutral-400 mt-0.5">
                        Mendukung upload langsung file <span class="font-semibold">DATA OPERASIONAL 2026.xlsx</span> maupun template bersih sistem.
                    </p>
                </div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('admin.amil-operasional.template') }}"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 text-xs font-semibold transition">
                        <i class="ti ti-download text-sm"></i> Unduh Template (.xlsx)
                    </a>
                    <a href="{{ route('admin.amil-operasional.index') }}"
                        class="px-3.5 py-2 rounded-xl border border-slate-200 dark:border-neutral-700 text-xs font-semibold text-slate-600 dark:text-neutral-300 hover:bg-slate-50">
                        ← Kembali
                    </a>
                </div>
            </div>

            <form method="POST" action="{{ route('admin.amil-operasional.import.preview') }}" enctype="multipart/form-data" class="flex flex-col sm:flex-row sm:items-end gap-4">
                @csrf
                <div class="flex-1">
                    <label for="file" class="block text-xs font-semibold text-slate-700 dark:text-neutral-300 mb-1.5">
                        Pilih File Excel (.xlsx, maks. 5 MB)
                    </label>
                    <input type="file" id="file" name="file" accept=".xlsx" required
                        class="block w-full text-xs text-slate-500 dark:text-neutral-400 file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-emerald-700 file:text-white hover:file:bg-emerald-800 border border-slate-200 dark:border-neutral-700 rounded-xl p-1.5">
                    @error('file') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <button type="submit"
                    class="px-5 py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-semibold shadow-sm transition shrink-0">
                    Pratinjau Data Excel
                </button>
            </form>
        </div>

        @if (isset($preview))
            <div class="bg-white dark:bg-neutral-800 rounded-2xl border border-slate-200 dark:border-neutral-700 p-6 shadow-sm space-y-4">
                <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
                    <div class="rounded-xl bg-slate-50 dark:bg-neutral-900 border border-slate-200 dark:border-neutral-700 p-3">
                        <div class="text-[11px] font-semibold text-slate-500">Total Terbaca</div>
                        <div class="text-lg font-bold text-slate-900 dark:text-neutral-100 tabular-nums">{{ number_format($preview['summary']['total_rows'], 0, ',', '.') }} baris</div>
                    </div>
                    <div class="rounded-xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-900 p-3">
                        <div class="text-[11px] font-semibold text-emerald-700 dark:text-emerald-400">Baris Baru</div>
                        <div class="text-lg font-bold text-emerald-800 dark:text-emerald-300 tabular-nums">{{ number_format($preview['summary']['new_rows'], 0, ',', '.') }}</div>
                    </div>
                    <div class="rounded-xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-900 p-3">
                        <div class="text-[11px] font-semibold text-amber-700 dark:text-amber-400">Sudah Ada (Duplikat)</div>
                        <div class="text-lg font-bold text-amber-800 dark:text-amber-300 tabular-nums">{{ number_format($preview['summary']['duplicate_rows'], 0, ',', '.') }}</div>
                    </div>
                    <div class="rounded-xl bg-red-50 dark:bg-red-950/30 border border-red-200 dark:border-red-900 p-3">
                        <div class="text-[11px] font-semibold text-red-700 dark:text-red-400">Baris Error</div>
                        <div class="text-lg font-bold text-red-800 dark:text-red-300 tabular-nums">{{ number_format($preview['summary']['error_rows'], 0, ',', '.') }}</div>
                    </div>
                    <div class="rounded-xl bg-slate-50 dark:bg-neutral-900 border border-slate-200 dark:border-neutral-700 p-3 col-span-2 sm:col-span-1">
                        <div class="text-[11px] font-semibold text-slate-500">Total Nominal</div>
                        <div class="text-sm font-extrabold text-slate-900 dark:text-neutral-100 tabular-nums">Rp {{ number_format($preview['summary']['total_nominal'], 2, ',', '.') }}</div>
                    </div>
                </div>

                @if ($preview['summary']['total_rows'] > 0)
                    <div class="overflow-x-auto max-h-96 border border-slate-200 dark:border-neutral-700 rounded-xl">
                        <table class="w-full text-xs text-left border-collapse">
                            <thead class="bg-slate-50 dark:bg-neutral-900 sticky top-0 border-b border-slate-200 dark:border-neutral-700">
                                <tr>
                                    <th class="px-3 py-2 font-semibold">Baris</th>
                                    <th class="px-3 py-2 font-semibold">Tanggal</th>
                                    <th class="px-3 py-2 font-semibold">Uraian</th>
                                    <th class="px-3 py-2 font-semibold">Penerima</th>
                                    <th class="px-3 py-2 font-semibold">Sumber</th>
                                    <th class="px-3 py-2 font-semibold">Kategori</th>
                                    <th class="px-3 py-2 font-semibold text-right">Nominal</th>
                                    <th class="px-3 py-2 font-semibold">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-neutral-700">
                                @foreach (array_slice($preview['items'], 0, 100) as $row)
                                    <tr class="hover:bg-slate-50 dark:hover:bg-neutral-900/60">
                                        <td class="px-3 py-2 tabular-nums text-slate-400">#{{ $row['row'] }}</td>
                                        <td class="px-3 py-2 whitespace-nowrap tabular-nums">{{ $row['tanggal'] }}</td>
                                        <td class="px-3 py-2">{{ $row['uraian'] }}</td>
                                        <td class="px-3 py-2">{{ $row['penerima'] }}</td>
                                        <td class="px-3 py-2">{{ $row['sumber_amil'] }}</td>
                                        <td class="px-3 py-2">{{ $row['kategori_sdm'] }}</td>
                                        <td class="px-3 py-2 text-right font-semibold tabular-nums">Rp {{ number_format($row['nominal'], 2, ',', '.') }}</td>
                                        <td class="px-3 py-2">
                                            @if ($row['is_duplicate'])
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-100 text-amber-800">Duplikat</span>
                                            @else
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-100 text-emerald-800">Siap Impor</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <form method="POST" action="{{ route('admin.amil-operasional.import.commit') }}" class="flex flex-wrap items-center justify-between gap-3 pt-2">
                        @csrf
                        <label class="inline-flex items-center gap-2 text-xs text-slate-600 dark:text-neutral-300">
                            <input type="checkbox" name="skip_duplicates" value="1" checked class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                            Lewati otomatis transaksi yang sudah ada di sistem (cegah duplikat)
                        </label>
                        <button type="submit"
                            class="px-5 py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-semibold shadow-sm transition">
                            Konfirmasi & Impor ({{ number_format($preview['summary']['new_rows'], 0, ',', '.') }} Baru)
                        </button>
                    </form>
                @endif
            </div>
        @endif
    </div>
</x-app-layout>
