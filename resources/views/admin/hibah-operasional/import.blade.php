<x-app-layout>
    <x-slot name="title">Import Excel Hibah / APBD Operasional</x-slot>

    <div class="p-4 sm:p-6 max-w-5xl mx-auto space-y-5">
        <div class="bg-white dark:bg-neutral-800 rounded-2xl border border-slate-200 dark:border-neutral-700 p-6 shadow-sm">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-slate-100 dark:border-neutral-700 pb-4 mb-5">
                <div>
                    <h1 class="text-lg font-bold text-slate-900 dark:text-neutral-100">Import Excel Hibah / APBD Operasional (.xlsx)</h1>
                    <p class="text-xs text-slate-500 dark:text-neutral-400 mt-0.5">
                        Mendukung upload langsung file <span class="font-semibold">HIBAH OPERASIONAL 2026.xlsx</span> maupun template datar sistem.
                    </p>
                </div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('admin.hibah-operasional.template') }}"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 text-xs font-semibold transition">
                        <i class="ti ti-download text-sm"></i> Unduh Template (.xlsx)
                    </a>
                    <a href="{{ route('admin.hibah-operasional.index') }}"
                        class="px-3.5 py-2 rounded-xl border border-slate-200 dark:border-neutral-700 text-xs font-semibold text-slate-600 dark:text-neutral-300 hover:bg-slate-50">
                        ← Kembali
                    </a>
                </div>
            </div>

            <form method="POST" action="{{ route('admin.hibah-operasional.import.preview') }}" enctype="multipart/form-data" class="flex flex-col sm:flex-row sm:items-end gap-4">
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
                        <div class="text-[11px] font-semibold text-slate-500">Total Transaksi</div>
                        <div class="text-lg font-bold text-slate-900 dark:text-neutral-100 tabular-nums">{{ number_format($preview['summary']['total_rows'], 0, ',', '.') }}</div>
                    </div>
                    <div class="rounded-xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-900 p-3">
                        <div class="text-[11px] font-semibold text-emerald-700 dark:text-emerald-400">Baris Baru</div>
                        <div class="text-lg font-bold text-emerald-800 dark:text-emerald-300 tabular-nums">{{ number_format($preview['summary']['new_rows'], 0, ',', '.') }}</div>
                    </div>
                    <div class="rounded-xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-900 p-3">
                        <div class="text-[11px] font-semibold text-amber-700 dark:text-amber-400">Duplikat</div>
                        <div class="text-lg font-bold text-amber-800 dark:text-amber-300 tabular-nums">{{ number_format($preview['summary']['duplicate_rows'], 0, ',', '.') }}</div>
                    </div>
                    <div class="rounded-xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-900 p-3">
                        <div class="text-[11px] font-semibold text-emerald-700 dark:text-emerald-400">Kas Masuk</div>
                        <div class="text-sm font-extrabold text-emerald-800 dark:text-emerald-300 tabular-nums">Rp {{ number_format($preview['summary']['total_masuk'], 0, ',', '.') }}</div>
                    </div>
                    <div class="rounded-xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-900 p-3">
                        <div class="text-[11px] font-semibold text-rose-700 dark:text-rose-400">Kas Keluar</div>
                        <div class="text-sm font-extrabold text-rose-800 dark:text-rose-300 tabular-nums">Rp {{ number_format($preview['summary']['total_keluar'], 0, ',', '.') }}</div>
                    </div>
                </div>

                @if ($preview['summary']['total_rows'] > 0)
                    <div class="overflow-x-auto max-h-96 border border-slate-200 dark:border-neutral-700 rounded-xl">
                        <table class="w-full text-xs text-left border-collapse">
                            <thead class="bg-slate-50 dark:bg-neutral-900 sticky top-0 border-b border-slate-200 dark:border-neutral-700">
                                <tr>
                                    <th class="px-3 py-2 font-semibold">Baris</th>
                                    <th class="px-3 py-2 font-semibold">Jenis</th>
                                    <th class="px-3 py-2 font-semibold">Tanggal</th>
                                    <th class="px-3 py-2 font-semibold">Kegiatan & Uraian</th>
                                    <th class="px-3 py-2 font-semibold">Penerima</th>
                                    <th class="px-3 py-2 font-semibold">Ket</th>
                                    <th class="px-3 py-2 font-semibold text-right">Nominal</th>
                                    <th class="px-3 py-2 font-semibold">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-neutral-700">
                                @foreach ($preview['items'] as $row)
                                    <tr class="hover:bg-slate-50 dark:hover:bg-neutral-900/60">
                                        <td class="px-3 py-2 tabular-nums text-slate-400">#{{ $row['row'] }}</td>
                                        <td class="px-3 py-2 whitespace-nowrap">
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $row['jenis_transaksi'] === 'kas_masuk' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                                {{ $row['jenis_transaksi'] === 'kas_masuk' ? 'Kas Masuk' : 'Kas Keluar' }}
                                            </span>
                                        </td>
                                        <td class="px-3 py-2 whitespace-nowrap tabular-nums">{{ $row['tanggal'] }}</td>
                                        <td class="px-3 py-2">
                                            <div class="font-medium">{{ $row['uraian'] }}</div>
                                            @if ($row['kategori_kegiatan'])
                                                <div class="text-[10px] text-slate-400">{{ $row['kategori_kegiatan'] }}{{ $row['sub_kegiatan'] ? ' · '.$row['sub_kegiatan'] : '' }}</div>
                                            @endif
                                        </td>
                                        <td class="px-3 py-2">{{ $row['nama_penerima'] ?? '-' }}</td>
                                        <td class="px-3 py-2">{{ $row['kategori_sdm'] ?? '-' }}</td>
                                        <td class="px-3 py-2 text-right font-semibold tabular-nums">Rp {{ number_format($row['nominal'], 0, ',', '.') }}</td>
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

                    <form method="POST" action="{{ route('admin.hibah-operasional.import.commit') }}" class="flex flex-wrap items-center justify-between gap-3 pt-2">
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
