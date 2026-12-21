<x-app-layout>
    <x-slot name="title">
        {{ __('Penomoran Aset — Administrasi Surat dan Umum') }}
    </x-slot>

    <div class="space-y-5" x-data="{ showAcuan: false, selectedIds: [] }">
        {{-- Header --}}
        <div class="rounded-2xl border border-slate-200 dark:border-neutral-800 bg-white dark:bg-neutral-900 p-5 shadow-sm">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <span class="inline-flex items-center rounded-md bg-emerald-50 dark:bg-emerald-950/50 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-emerald-700 dark:text-emerald-300">
                        Administrasi Surat dan Umum
                    </span>
                    <h2 class="mt-1 text-lg font-bold text-slate-800 dark:text-neutral-100">Inventaris &amp; Penomoran Aset BAZNAS Kota Kediri</h2>
                    <p class="mt-0.5 text-xs text-slate-500 dark:text-neutral-400">
                        Penomoran aset terstruktur (<code class="font-mono text-emerald-700">URUT/TYPE/KAT/KEL/JNS/SUMBER/TAHUN</code>), pencatatan inventaris, dan cetak desain label Barcode &amp; QR.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" @click="showAcuan = true"
                        class="rounded-xl border border-slate-200 dark:border-neutral-700 bg-white dark:bg-neutral-800 px-3.5 py-2 text-xs font-semibold text-slate-700 dark:text-neutral-200 hover:bg-slate-50 transition">
                        Acuan Kode Aset
                    </button>
                    <a :href="selectedIds.length ? '{{ route('admin.administrasi.aset.labels') }}?' + selectedIds.map(i => 'ids[]=' + i).join('&') : '{{ route('admin.administrasi.aset.labels') }}'"
                        target="_blank"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-emerald-300 bg-emerald-50 px-3.5 py-2 text-xs font-semibold text-emerald-800 hover:bg-emerald-100 transition">
                        <span x-text="selectedIds.length ? 'Cetak Label (' + selectedIds.length + ' Dipilih)' : 'Desain & Cetak Semua Label'"></span>
                    </a>
                    @can('create', \App\Models\Aset::class)
                        <a href="{{ route('admin.administrasi.aset.import') }}"
                            class="rounded-xl border border-slate-200 dark:border-neutral-700 bg-white dark:bg-neutral-800 px-3.5 py-2 text-xs font-semibold text-slate-700 dark:text-neutral-200 hover:bg-slate-50 transition">
                            Impor Excel
                        </a>
                    @endcan
                    @if (auth()->user()?->hasPermission(\App\Enums\PermissionEnum::EXPORT_DATA))
                        <a href="{{ route('admin.administrasi.aset.export') }}"
                            class="rounded-xl border border-emerald-200 dark:border-emerald-800 bg-white dark:bg-neutral-800 px-3.5 py-2 text-xs font-semibold text-emerald-700 dark:text-emerald-300 hover:bg-emerald-50 transition">
                            Ekspor Excel
                        </a>
                    @endif
                    @can('create', \App\Models\Aset::class)
                        <a href="{{ route('admin.administrasi.aset.create') }}"
                            class="rounded-xl bg-emerald-700 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-emerald-800 transition">
                            + Tambah Aset
                        </a>
                    @endcan
                </div>
            </div>
        </div>

        {{-- Ringkasan Statistik --}}
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
            <div class="rounded-2xl border border-slate-200 dark:border-neutral-800 bg-white dark:bg-neutral-900 p-4">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Total Unit Aset</p>
                <p class="mt-1 text-2xl font-extrabold text-slate-800 dark:text-neutral-100 tabular-nums">{{ number_format($summary['total_unit'], 0, ',', '.') }}</p>
            </div>
            <div class="rounded-2xl border border-emerald-200 dark:border-emerald-900/60 bg-emerald-50/50 dark:bg-emerald-950/20 p-4">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-emerald-700 dark:text-emerald-400">Total Nilai Perolehan</p>
                <p class="mt-1 text-xl font-extrabold text-emerald-800 dark:text-emerald-300 tabular-nums">Rp {{ number_format($summary['total_nilai'], 0, ',', '.') }}</p>
            </div>
            <div class="rounded-2xl border border-slate-200 dark:border-neutral-800 bg-white dark:bg-neutral-900 p-4">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Kondisi Baru / Baik</p>
                <p class="mt-1 text-2xl font-extrabold text-emerald-700 dark:text-emerald-400 tabular-nums">{{ $summary['kondisi_baik'] }}</p>
            </div>
            <div class="rounded-2xl border border-slate-200 dark:border-neutral-800 bg-white dark:bg-neutral-900 p-4">
                <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Rusak Ringan / Berat</p>
                <p class="mt-1 text-2xl font-extrabold text-amber-600 dark:text-amber-400 tabular-nums">{{ $summary['perlu_perbaikan'] }}</p>
            </div>
        </div>

        {{-- Filter & Tabel --}}
        <div class="rounded-2xl border border-slate-200 dark:border-neutral-800 bg-white dark:bg-neutral-900 p-5 shadow-sm">
            <form method="GET" action="{{ route('admin.administrasi.aset.index') }}" class="mb-4 flex flex-wrap items-center gap-2">
                <input type="text" name="q" value="{{ $q }}" placeholder="Cari no. aset / nama barang / merk / PJ..."
                    class="w-full sm:w-64 rounded-xl border-slate-300 dark:border-neutral-700 dark:bg-neutral-800 text-sm">

                <select name="kategori" class="rounded-xl border-slate-300 dark:border-neutral-700 dark:bg-neutral-800 text-sm">
                    <option value="">Semua Kategori Aset</option>
                    @foreach ($kategoriOptions as $kode => $meta)
                        <option value="{{ $kode }}" @selected($kategori === $kode)>{{ $kode }} · {{ $meta['label'] }}</option>
                    @endforeach
                </select>

                <select name="sumber" class="rounded-xl border-slate-300 dark:border-neutral-700 dark:bg-neutral-800 text-sm">
                    <option value="">Semua Sumber Dana</option>
                    @foreach ($sumberOptions as $kode => $lbl)
                        <option value="{{ $kode }}" @selected($sumber === $kode)>{{ $kode }} · {{ $lbl }}</option>
                    @endforeach
                </select>

                <select name="kondisi" class="rounded-xl border-slate-300 dark:border-neutral-700 dark:bg-neutral-800 text-sm">
                    <option value="">Semua Kondisi</option>
                    @foreach (array_keys($kondisiOptions) as $k)
                        <option value="{{ $k }}" @selected($kondisi === $k)>{{ $k }}</option>
                    @endforeach
                </select>

                <select name="tahun" class="rounded-xl border-slate-300 dark:border-neutral-700 dark:bg-neutral-800 text-sm">
                    <option value="">Semua Tahun</option>
                    @foreach ($availableYears as $y)
                        <option value="{{ $y }}" @selected((int) $tahun === (int) $y)>{{ $y }}</option>
                    @endforeach
                </select>

                <button type="submit" class="rounded-xl bg-slate-800 dark:bg-emerald-700 px-4 py-2 text-xs font-semibold text-white hover:bg-slate-900">Filter</button>
                @if ($q !== '' || $kategori !== '' || $sumber !== '' || $kondisi !== '' || $tahun !== null)
                    <a href="{{ route('admin.administrasi.aset.index') }}" class="rounded-xl border border-slate-200 px-3 py-2 text-xs font-medium text-slate-600 hover:bg-slate-50">Reset</a>
                @endif
            </form>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 dark:divide-neutral-800 text-xs">
                    <thead class="bg-slate-50 dark:bg-neutral-800/60">
                        <tr>
                            <th class="px-3 py-3 text-left">
                                <input type="checkbox"
                                    @change="selectedIds = $event.target.checked ? @js($asets->pluck('id')->values()) : []"
                                    class="rounded border-slate-300 text-emerald-600">
                            </th>
                            <th class="px-3 py-3 text-left font-bold uppercase text-slate-500">Urut</th>
                            <th class="px-3 py-3 text-left font-bold uppercase text-slate-500">No. Aset</th>
                            <th class="px-3 py-3 text-left font-bold uppercase text-slate-500">Barang &amp; Merk</th>
                            <th class="px-3 py-3 text-left font-bold uppercase text-slate-500">Klasifikasi &amp; Sumber</th>
                            <th class="px-3 py-3 text-right font-bold uppercase text-slate-500">Harga &amp; Tgl Beli</th>
                            <th class="px-3 py-3 text-left font-bold uppercase text-slate-500">Kondisi / Berkas</th>
                            <th class="px-3 py-3 text-right font-bold uppercase text-slate-500">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-neutral-800">
                        @forelse ($asets as $aset)
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-neutral-800/40">
                                <td class="px-3 py-3">
                                    <input type="checkbox" value="{{ $aset->id }}" x-model.number="selectedIds"
                                        class="rounded border-slate-300 text-emerald-600">
                                </td>
                                <td class="px-3 py-3 font-mono font-bold text-slate-700 dark:text-neutral-200">{{ $aset->no_urut }}</td>
                                <td class="px-3 py-3 whitespace-nowrap">
                                    <span class="inline-block rounded-lg bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 px-2 py-1 font-mono text-[11px] font-bold text-emerald-800 dark:text-emerald-300">
                                        {{ $aset->no_aset }}
                                    </span>
                                </td>
                                <td class="px-3 py-3">
                                    <div class="font-bold text-slate-800 dark:text-neutral-100">{{ $aset->nama_barang }}</div>
                                    @if ($aset->merk_barang)
                                        <div class="text-[11px] text-slate-500">{{ $aset->merk_barang }}</div>
                                    @endif
                                    @if ($aset->nama_toko)
                                        <div class="text-[10px] text-slate-400">Toko: {{ $aset->nama_toko }}</div>
                                    @endif
                                </td>
                                <td class="px-3 py-3">
                                    <div class="font-semibold text-slate-700 dark:text-neutral-200">{{ $aset->golongan_barang }} ({{ $aset->jenis_barang }})</div>
                                    <div class="text-[11px] text-slate-500">{{ $aset->kategori_aset }} &middot; {{ $aset->sumber_dana }}</div>
                                    @if ($aset->penanggung_jawab)
                                        <div class="text-[10px] text-slate-400">PJ: {{ $aset->penanggung_jawab }}</div>
                                    @endif
                                </td>
                                <td class="px-3 py-3 whitespace-nowrap text-right">
                                    <div class="font-bold text-slate-800 dark:text-neutral-100">Rp {{ number_format((float) $aset->harga, 0, ',', '.') }}</div>
                                    <div class="text-[11px] text-slate-400">{{ $aset->tanggal_pembelian?->format('d/m/Y') ?? $aset->tahun }}</div>
                                </td>
                                <td class="px-3 py-3 whitespace-nowrap space-y-1">
                                    <span class="inline-flex rounded-full border px-2 py-0.5 text-[10px] font-bold {{ $aset->kondisiBadgeClass() }}">
                                        {{ $aset->kondisi }}
                                    </span>
                                    <div class="flex flex-wrap gap-1.5">
                                        @if ($aset->bukti_kwitansi_file)
                                            <a href="{{ \Illuminate\Support\Facades\URL::signedRoute('file.download', ['path' => $aset->bukti_kwitansi_file]) }}" target="_blank" class="text-emerald-700 font-semibold hover:underline">Kwitansi</a>
                                        @elseif ($aset->bukti_kwitansi_link)
                                            <a href="{{ $aset->bukti_kwitansi_link }}" target="_blank" rel="noopener noreferrer" class="text-sky-700 font-semibold hover:underline">Kwitansi</a>
                                        @endif
                                        @if ($aset->surat_pj_file)
                                            <a href="{{ \Illuminate\Support\Facades\URL::signedRoute('file.download', ['path' => $aset->surat_pj_file]) }}" target="_blank" class="text-emerald-700 font-semibold hover:underline">Surat PJ</a>
                                        @elseif ($aset->surat_pj_link)
                                            <a href="{{ $aset->surat_pj_link }}" target="_blank" rel="noopener noreferrer" class="text-sky-700 font-semibold hover:underline">Surat PJ</a>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-3 py-3 whitespace-nowrap text-right">
                                    <div class="inline-flex items-center gap-1">
                                        <a href="{{ route('admin.administrasi.aset.labels', ['id' => $aset->id]) }}" target="_blank"
                                            class="rounded-lg bg-emerald-700 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-emerald-800">Label</a>
                                        @can('update', $aset)
                                            <a href="{{ route('admin.administrasi.aset.edit', $aset) }}"
                                                class="rounded-lg bg-amber-500 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-amber-600">Edit</a>
                                        @endcan
                                        @can('delete', $aset)
                                            <form method="POST" action="{{ route('admin.administrasi.aset.destroy', $aset) }}" class="inline"
                                                onsubmit="confirmDelete(this, 'Hapus aset &quot;{{ $aset->nama_barang }}&quot;?'); return false;">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="rounded-lg bg-red-600 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-red-700">Hapus</button>
                                            </form>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="px-4 py-8 text-center text-slate-400">Belum ada data aset terdaftar.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4">{{ $asets->links() }}</div>
        </div>

        {{-- Modal Acuan Kode Penomoran Aset --}}
        <div x-show="showAcuan" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
            <div @click.outside="showAcuan = false" class="w-full max-w-4xl rounded-2xl bg-white dark:bg-neutral-900 p-6 shadow-2xl border border-slate-200 dark:border-neutral-800 max-h-[85vh] overflow-y-auto">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-neutral-800">
                    <div>
                        <h3 class="text-base font-bold text-slate-800 dark:text-neutral-100">Acuan Penomoran Aset BAZNAS Kota Kediri</h3>
                        <p class="text-xs text-slate-500">Format: <code class="font-mono font-semibold text-emerald-700">URUT / TYPE (DD) / KATEGORI (AA) / KELOMPOK (BB) / JENIS (CC) / SUMBER (G) / TAHUN</code></p>
                    </div>
                    <button type="button" @click="showAcuan = false" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100">&times;</button>
                </div>

                <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2 text-xs">
                    <div class="rounded-xl border border-slate-200 dark:border-neutral-800 p-3">
                        <h4 class="font-bold text-slate-800 dark:text-neutral-100 mb-2">Kategori Aset (AA) &amp; Sumber Dana (G)</h4>
                        <ul class="space-y-1 text-slate-600 dark:text-neutral-300">
                            @foreach ($kategoriOptions as $k => $m)
                                <li><span class="font-mono font-bold text-emerald-700">{{ $k }}</span> — {{ $m['label'] }}</li>
                            @endforeach
                        </ul>
                        <hr class="my-2 border-slate-100 dark:border-neutral-800">
                        <ul class="space-y-1 text-slate-600 dark:text-neutral-300">
                            @foreach ($sumberOptions as $k => $l)
                                <li><span class="font-mono font-bold text-emerald-700">{{ $k }}</span> — {{ $l }}</li>
                            @endforeach
                        </ul>
                    </div>
                    <div class="rounded-xl border border-slate-200 dark:border-neutral-800 p-3">
                        <h4 class="font-bold text-slate-800 dark:text-neutral-100 mb-2">Daftar Kode Type Barang (DD)</h4>
                        <div class="grid grid-cols-2 gap-1 max-h-56 overflow-y-auto">
                            @foreach ($typeOptions as $k => $m)
                                <div><span class="font-mono font-bold text-emerald-700">{{ $k }}</span> · {{ $m['label'] }}</div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
