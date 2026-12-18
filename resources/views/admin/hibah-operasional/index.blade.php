<x-app-layout>
    <x-slot name="title">Hibah / APBD Operasional</x-slot>

    <div class="p-4 sm:p-6 space-y-5" x-data="{ showRekap: false }">
        {{-- Header --}}
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 bg-white dark:bg-neutral-800 rounded-2xl border border-slate-200 dark:border-neutral-700 p-5 shadow-sm">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="text-xl font-bold text-slate-900 dark:text-neutral-100">Hibah / APBD Operasional</h1>
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                        Kas Masuk &amp; Kas Keluar · RBAC
                    </span>
                </div>
                <p class="text-xs text-slate-500 dark:text-neutral-400 mt-1">
                    Rekapitulasi penerimaan (penghimpunan) serta realisasi belanja operasional dana Hibah / APBD Kota Kediri.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <button type="button" @click="showRekap = !showRekap"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-neutral-700 bg-slate-50 dark:bg-neutral-900 text-slate-700 dark:text-neutral-200 hover:bg-slate-100 text-xs font-semibold transition">
                    <i class="ti ti-calendar-stats text-sm"></i>
                    <span x-text="showRekap ? 'Tutup Rekap Bulanan' : 'Rekap Bulanan {{ $rekapTahun }}'"></span>
                </button>
                @if (auth()->user()?->hasPermission(\App\Enums\PermissionEnum::EXPORT_DATA))
                    <a href="{{ route('admin.hibah-operasional.export', request()->query()) }}"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-xl bg-[#28a745] hover:bg-[#218838] text-white text-xs font-semibold shadow-sm transition">
                        <i class="ti ti-file-spreadsheet text-sm"></i> Export Excel
                    </a>
                @endif
                @can('create', \App\Models\HibahOperasional::class)
                    <a href="{{ route('admin.hibah-operasional.import') }}"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-semibold shadow-sm transition">
                        <i class="ti ti-file-import text-sm"></i> Import Excel
                    </a>
                    <a href="{{ route('admin.hibah-operasional.create', ['jenis' => 'kas_masuk']) }}"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold shadow-sm transition">
                        <i class="ti ti-arrow-down-left text-sm"></i> + Kas Masuk
                    </a>
                    <a href="{{ route('admin.hibah-operasional.create', ['jenis' => 'kas_keluar']) }}"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-xl bg-emerald-800 hover:bg-emerald-900 text-white text-xs font-semibold shadow-sm transition">
                        <i class="ti ti-arrow-up-right text-sm"></i> + Kas Keluar
                    </a>
                @endcan
            </div>
        </div>

        {{-- Summary Cards --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            <div class="bg-white dark:bg-neutral-800 rounded-2xl border border-slate-200 dark:border-neutral-700 p-4 shadow-sm">
                <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 dark:text-neutral-500">Penghimpunan (Kas Masuk)</div>
                <div class="mt-1 text-lg font-extrabold text-emerald-700 dark:text-emerald-400 tabular-nums">Rp {{ number_format($totalMasuk, 0, ',', '.') }}</div>
            </div>
            <div class="bg-white dark:bg-neutral-800 rounded-2xl border border-slate-200 dark:border-neutral-700 p-4 shadow-sm">
                <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 dark:text-neutral-500">Operasional (Kas Keluar)</div>
                <div class="mt-1 text-lg font-extrabold text-rose-600 dark:text-rose-400 tabular-nums">Rp {{ number_format($totalKeluar, 0, ',', '.') }}</div>
            </div>
            <div class="bg-white dark:bg-neutral-800 rounded-2xl border border-slate-200 dark:border-neutral-700 p-4 shadow-sm">
                <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 dark:text-neutral-500">Saldo Akhir</div>
                <div class="mt-1 text-lg font-extrabold {{ $saldo >= 0 ? 'text-slate-900 dark:text-neutral-100' : 'text-red-600' }} tabular-nums">Rp {{ number_format($saldo, 0, ',', '.') }}</div>
            </div>
            <div class="bg-white dark:bg-neutral-800 rounded-2xl border border-slate-200 dark:border-neutral-700 p-4 shadow-sm">
                <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 dark:text-neutral-500">Realisasi SDM</div>
                <div class="mt-1 text-base font-bold text-slate-900 dark:text-neutral-100 tabular-nums">Rp {{ number_format($totalSdm, 0, ',', '.') }}</div>
            </div>
            <div class="bg-white dark:bg-neutral-800 rounded-2xl border border-slate-200 dark:border-neutral-700 p-4 shadow-sm">
                <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 dark:text-neutral-500">Realisasi NON SDM</div>
                <div class="mt-1 text-base font-bold text-slate-900 dark:text-neutral-100 tabular-nums">Rp {{ number_format($totalNonSdm, 0, ',', '.') }}</div>
            </div>
        </div>

        {{-- Panel Rekap Bulanan Jan-Des --}}
        <div x-show="showRekap" x-cloak x-transition
            class="bg-white dark:bg-neutral-800 rounded-2xl border border-slate-200 dark:border-neutral-700 p-5 shadow-sm">
            <h2 class="text-sm font-bold text-slate-900 dark:text-neutral-100 mb-3">Rekapitulasi Bulanan Dana Hibah / APBD Tahun {{ $rekapTahun }}</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left border-collapse">
                    <thead class="bg-slate-50 dark:bg-neutral-900 border-b border-slate-200 dark:border-neutral-700">
                        <tr>
                            <th class="px-3 py-2.5 font-semibold">No</th>
                            <th class="px-3 py-2.5 font-semibold">Bulan</th>
                            <th class="px-3 py-2.5 font-semibold text-right">Kas Masuk (Rp)</th>
                            <th class="px-3 py-2.5 font-semibold text-right">Kas Keluar SDM</th>
                            <th class="px-3 py-2.5 font-semibold text-right">Kas Keluar Non SDM</th>
                            <th class="px-3 py-2.5 font-semibold text-right">Total Operasional</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-neutral-700">
                        @foreach ($rekapBulanan as $num => $b)
                            <tr class="hover:bg-slate-50 dark:hover:bg-neutral-900/50">
                                <td class="px-3 py-2 tabular-nums text-slate-400">{{ $num }}</td>
                                <td class="px-3 py-2 font-semibold uppercase">{{ $b['bulan'] }}</td>
                                <td class="px-3 py-2 text-right tabular-nums text-emerald-700 dark:text-emerald-400">Rp {{ number_format($b['masuk'], 0, ',', '.') }}</td>
                                <td class="px-3 py-2 text-right tabular-nums">Rp {{ number_format($b['keluar_sdm'], 0, ',', '.') }}</td>
                                <td class="px-3 py-2 text-right tabular-nums">Rp {{ number_format($b['keluar_non_sdm'], 0, ',', '.') }}</td>
                                <td class="px-3 py-2 text-right font-bold tabular-nums text-slate-900 dark:text-neutral-100">Rp {{ number_format($b['keluar_total'], 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Filter Bar --}}
        <form method="GET" action="{{ route('admin.hibah-operasional.index') }}"
            class="bg-white dark:bg-neutral-800 rounded-2xl border border-slate-200 dark:border-neutral-700 p-4 shadow-sm">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-7 gap-3">
                <div class="lg:col-span-2">
                    <label class="block text-[11px] font-semibold text-slate-500 dark:text-neutral-400 mb-1">Cari Kegiatan / Uraian / Penerima</label>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Ketik kegiatan, uraian, penerima..."
                        class="w-full rounded-xl border-slate-300 dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-slate-500 dark:text-neutral-400 mb-1">Tahun</label>
                    <select name="tahun" class="w-full rounded-xl border-slate-300 dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                        <option value="semua" @selected(request('tahun', 'semua') === 'semua')>Semua Tahun</option>
                        @foreach ($tahunOptions as $yr)
                            <option value="{{ $yr }}" @selected((string) request('tahun') === (string) $yr)>{{ $yr }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-slate-500 dark:text-neutral-400 mb-1">Jenis</label>
                    <select name="jenis_transaksi" class="w-full rounded-xl border-slate-300 dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                        <option value="">Semua Jenis</option>
                        <option value="kas_masuk" @selected(request('jenis_transaksi') === 'kas_masuk')>Kas Masuk</option>
                        <option value="kas_keluar" @selected(request('jenis_transaksi') === 'kas_keluar')>Kas Keluar</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-slate-500 dark:text-neutral-400 mb-1">Sumber Dana</label>
                    <select name="sumber_dana" class="w-full rounded-xl border-slate-300 dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                        <option value="">Semua</option>
                        <option value="HIBAH" @selected(request('sumber_dana') === 'HIBAH')>HIBAH</option>
                        <option value="APBD" @selected(request('sumber_dana') === 'APBD')>APBD</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-slate-500 dark:text-neutral-400 mb-1">SDM / NON SDM</label>
                    <select name="kategori_sdm" class="w-full rounded-xl border-slate-300 dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                        <option value="">Semua</option>
                        <option value="SDM" @selected(request('kategori_sdm') === 'SDM')>SDM</option>
                        <option value="NON SDM" @selected(request('kategori_sdm') === 'NON SDM')>NON SDM</option>
                    </select>
                </div>
                <div class="flex items-end gap-2">
                    <button type="submit" class="w-full px-4 py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-semibold transition">Terapkan</button>
                    @if (request()->hasAny(['search', 'tahun', 'bulan', 'jenis_transaksi', 'sumber_dana', 'kategori_sdm']))
                        <a href="{{ route('admin.hibah-operasional.index') }}" class="px-3 py-2.5 rounded-xl border border-slate-200 dark:border-neutral-700 text-xs font-semibold text-slate-600 dark:text-neutral-300 hover:bg-slate-50">Reset</a>
                    @endif
                </div>
            </div>
        </form>

        {{-- Table --}}
        <div class="bg-white dark:bg-neutral-800 rounded-2xl border border-slate-200 dark:border-neutral-700 overflow-hidden shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left border-collapse">
                    <thead class="bg-slate-50 dark:bg-neutral-900 border-b border-slate-200 dark:border-neutral-700 text-xs uppercase text-slate-500 dark:text-neutral-400">
                        <tr>
                            <th class="px-4 py-3 font-semibold">No</th>
                            <th class="px-4 py-3 font-semibold">Tanggal</th>
                            <th class="px-4 py-3 font-semibold">Uraian &amp; Pos Kegiatan</th>
                            <th class="px-4 py-3 font-semibold">Nama Penerima</th>
                            <th class="px-4 py-3 font-semibold">Ket</th>
                            <th class="px-4 py-3 font-semibold text-right">Penghimpunan (Masuk)</th>
                            <th class="px-4 py-3 font-semibold text-right">Operasional (Keluar)</th>
                            <th class="px-4 py-3 font-semibold text-right">Saldo Berjalan</th>
                            <th class="px-4 py-3 font-semibold text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-neutral-700">
                        @forelse ($items as $item)
                            @php
                                $isMasuk = $item->jenis_transaksi === \App\Models\HibahOperasional::JENIS_KAS_MASUK;
                                $runningSaldo = $saldoMap[$item->id] ?? 0;
                            @endphp
                            <tr class="hover:bg-slate-50 dark:hover:bg-neutral-900/50 transition-colors {{ $isMasuk ? 'bg-emerald-50/40 dark:bg-emerald-950/15' : '' }}">
                                <td class="px-4 py-3 text-xs text-slate-400 tabular-nums">{{ ($items->firstItem() ?? 1) + $loop->index }}</td>
                                <td class="px-4 py-3 text-xs whitespace-nowrap tabular-nums text-slate-700 dark:text-neutral-200">{{ $item->tanggal->format('d/m/Y') }}</td>
                                <td class="px-4 py-3 text-xs max-w-md">
                                    <div class="font-semibold text-slate-900 dark:text-neutral-100">{{ $item->uraian }}</div>
                                    <div class="text-[11px] text-slate-500 dark:text-neutral-400 mt-0.5 flex flex-wrap items-center gap-1.5">
                                        <span class="px-1.5 py-0.5 rounded bg-slate-100 dark:bg-neutral-700 font-semibold text-[10px]">{{ $item->sumber_dana }}</span>
                                        @if ($item->kategori_kegiatan)
                                            <span>{{ $item->kategori_kegiatan }}</span>
                                        @endif
                                        @if ($item->sub_kegiatan)
                                            <span>· {{ $item->sub_kegiatan }}</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-700 dark:text-neutral-300">{{ $item->nama_penerima ?? '-' }}</td>
                                <td class="px-4 py-3 text-xs whitespace-nowrap">
                                    @if ($isMasuk)
                                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300">Kas Masuk</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $item->kategori_sdm === 'SDM' ? 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300' : 'bg-slate-100 text-slate-700 dark:bg-neutral-700 dark:text-neutral-200' }}">
                                            {{ $item->kategori_sdm }}
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-xs whitespace-nowrap text-right font-bold tabular-nums text-emerald-700 dark:text-emerald-400">
                                    {{ $isMasuk ? 'Rp '.number_format((float) $item->nominal, 0, ',', '.') : '-' }}
                                </td>
                                <td class="px-4 py-3 text-xs whitespace-nowrap text-right font-bold tabular-nums text-rose-600 dark:text-rose-400">
                                    {{ $isMasuk ? '-' : 'Rp '.number_format((float) $item->nominal, 0, ',', '.') }}
                                </td>
                                <td class="px-4 py-3 text-xs whitespace-nowrap text-right font-bold tabular-nums text-slate-900 dark:text-neutral-100">
                                    Rp {{ number_format($runningSaldo, 0, ',', '.') }}
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <div class="flex items-center justify-center gap-1.5">
                                        @if ($item->bukti_file)
                                            <a href="{{ \Illuminate\Support\Facades\URL::signedRoute('file.download', ['path' => $item->bukti_file]) }}" target="_blank"
                                                title="Lihat Bukti" class="px-2 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold">
                                                <i class="ti ti-paperclip"></i>
                                            </a>
                                        @endif
                                        @can('update', $item)
                                            <a href="{{ route('admin.hibah-operasional.edit', $item) }}"
                                                class="px-2.5 py-1 rounded-lg bg-amber-500 hover:bg-amber-600 text-white text-xs font-semibold transition">
                                                Edit
                                            </a>
                                        @endcan
                                        @can('delete', $item)
                                            <form method="POST" action="{{ route('admin.hibah-operasional.destroy', $item) }}"
                                                onsubmit="confirmDelete(this, 'Hapus transaksi Hibah/APBD #{{ $item->id }}?'); return false;">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="px-2.5 py-1 rounded-lg bg-red-600 hover:bg-red-700 text-white text-xs font-semibold transition">
                                                    Hapus
                                                </button>
                                            </form>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-6 py-10 text-center text-sm text-slate-500 dark:text-neutral-400">
                                    Belum ada data Hibah/APBD Operasional. Klik <strong>+ Kas Masuk</strong>, <strong>+ Kas Keluar</strong>, atau <strong>Import Excel</strong>.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($items->hasPages())
                <div class="px-5 py-3 border-t border-slate-100 dark:border-neutral-700">
                    {{ $items->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
