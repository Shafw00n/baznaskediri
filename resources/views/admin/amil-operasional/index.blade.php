<x-app-layout>
    <x-slot name="title">Amil Operasional (Kas Keluar)</x-slot>

    <div class="p-4 sm:p-6 space-y-5" x-data="{ showRekap: false }">
        {{-- Header --}}
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 bg-white dark:bg-neutral-800 rounded-2xl border border-slate-200 dark:border-neutral-700 p-5 shadow-sm">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="text-xl font-bold text-slate-900 dark:text-neutral-100">Amil Operasional</h1>
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                        Kas Keluar Saja · RBAC
                    </span>
                </div>
                <p class="text-xs text-slate-500 dark:text-neutral-400 mt-1">
                    Pencatatan belanja dan biaya operasional Amil BAZNAS Kota Kediri (sumber dana Zakat / Infak, klasifikasi SDM / Non SDM).
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <button type="button" @click="showRekap = !showRekap"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-neutral-700 bg-slate-50 dark:bg-neutral-900 text-slate-700 dark:text-neutral-200 hover:bg-slate-100 text-xs font-semibold transition">
                    <i class="ti ti-calendar-stats text-sm"></i>
                    <span x-text="showRekap ? 'Tutup Rekap Bulanan' : 'Rekap Bulanan {{ $rekapTahun }}'"></span>
                </button>
                @if (auth()->user()?->hasPermission(\App\Enums\PermissionEnum::EXPORT_DATA))
                    <a href="{{ route('admin.amil-operasional.export', request()->query()) }}"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-xl bg-[#28a745] hover:bg-[#218838] text-white text-xs font-semibold shadow-sm transition">
                        <i class="ti ti-file-spreadsheet text-sm"></i> Export Excel
                    </a>
                @endif
                @can('create', \App\Models\AmilOperasional::class)
                    <a href="{{ route('admin.amil-operasional.import') }}"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-semibold shadow-sm transition">
                        <i class="ti ti-file-import text-sm"></i> Import Excel
                    </a>
                    <a href="{{ route('admin.amil-operasional.create') }}"
                        class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-semibold shadow-sm transition">
                        <i class="ti ti-plus text-sm"></i> Tambah Kas Keluar
                    </a>
                @endcan
            </div>
        </div>

        {{-- Summary Cards --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            <div class="bg-white dark:bg-neutral-800 rounded-2xl border border-slate-200 dark:border-neutral-700 p-4 shadow-sm lg:col-span-1">
                <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 dark:text-neutral-500">Total Dana Amil Terpakai</div>
                <div class="mt-1 text-lg font-extrabold text-emerald-700 dark:text-emerald-400 tabular-nums">
                    Rp {{ number_format($totalNominal, 2, ',', '.') }}
                </div>
                <div class="mt-0.5 text-[11px] text-slate-500 tabular-nums">{{ number_format($items->total(), 0, ',', '.') }} transaksi</div>
            </div>
            <div class="bg-white dark:bg-neutral-800 rounded-2xl border border-slate-200 dark:border-neutral-700 p-4 shadow-sm">
                <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 dark:text-neutral-500">SDM (Zakat)</div>
                <div class="mt-1 text-base font-bold text-slate-900 dark:text-neutral-100 tabular-nums">Rp {{ number_format($totalSdmZakat, 2, ',', '.') }}</div>
            </div>
            <div class="bg-white dark:bg-neutral-800 rounded-2xl border border-slate-200 dark:border-neutral-700 p-4 shadow-sm">
                <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 dark:text-neutral-500">SDM (Infak)</div>
                <div class="mt-1 text-base font-bold text-slate-900 dark:text-neutral-100 tabular-nums">Rp {{ number_format($totalSdmInfak, 2, ',', '.') }}</div>
            </div>
            <div class="bg-white dark:bg-neutral-800 rounded-2xl border border-slate-200 dark:border-neutral-700 p-4 shadow-sm">
                <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 dark:text-neutral-500">Non SDM (Zakat)</div>
                <div class="mt-1 text-base font-bold text-slate-900 dark:text-neutral-100 tabular-nums">Rp {{ number_format($totalNonSdmZakat, 2, ',', '.') }}</div>
            </div>
            <div class="bg-white dark:bg-neutral-800 rounded-2xl border border-slate-200 dark:border-neutral-700 p-4 shadow-sm">
                <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 dark:text-neutral-500">Non SDM (Infak)</div>
                <div class="mt-1 text-base font-bold text-slate-900 dark:text-neutral-100 tabular-nums">Rp {{ number_format($totalNonSdmInfak, 2, ',', '.') }}</div>
            </div>
        </div>

        {{-- Panel Rekap Bulanan Jan-Des --}}
        <div x-show="showRekap" x-cloak x-transition
            class="bg-white dark:bg-neutral-800 rounded-2xl border border-slate-200 dark:border-neutral-700 p-5 shadow-sm">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-sm font-bold text-slate-900 dark:text-neutral-100">Rekapitulasi Bulanan Amil Operasional Tahun {{ $rekapTahun }}</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left border-collapse">
                    <thead class="bg-slate-50 dark:bg-neutral-900 border-b border-slate-200 dark:border-neutral-700">
                        <tr>
                            <th class="px-3 py-2.5 font-semibold">No</th>
                            <th class="px-3 py-2.5 font-semibold">Bulan</th>
                            <th class="px-3 py-2.5 font-semibold text-right">SDM (Zakat)</th>
                            <th class="px-3 py-2.5 font-semibold text-right">SDM (Infak)</th>
                            <th class="px-3 py-2.5 font-semibold text-right">Non SDM (Zakat)</th>
                            <th class="px-3 py-2.5 font-semibold text-right">Non SDM (Infak)</th>
                            <th class="px-3 py-2.5 font-semibold text-right">Total Bulan (Rp)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-neutral-700">
                        @foreach ($rekapBulanan as $num => $b)
                            <tr class="hover:bg-slate-50 dark:hover:bg-neutral-900/50">
                                <td class="px-3 py-2 tabular-nums text-slate-400">{{ $num }}</td>
                                <td class="px-3 py-2 font-semibold uppercase">{{ $b['bulan'] }}</td>
                                <td class="px-3 py-2 text-right tabular-nums">Rp {{ number_format($b['sdm_z'], 2, ',', '.') }}</td>
                                <td class="px-3 py-2 text-right tabular-nums">Rp {{ number_format($b['sdm_i'], 2, ',', '.') }}</td>
                                <td class="px-3 py-2 text-right tabular-nums">Rp {{ number_format($b['non_z'], 2, ',', '.') }}</td>
                                <td class="px-3 py-2 text-right tabular-nums">Rp {{ number_format($b['non_i'], 2, ',', '.') }}</td>
                                <td class="px-3 py-2 text-right font-bold tabular-nums text-emerald-700 dark:text-emerald-400">Rp {{ number_format($b['total'], 2, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Filter Bar --}}
        <form method="GET" action="{{ route('admin.amil-operasional.index') }}"
            class="bg-white dark:bg-neutral-800 rounded-2xl border border-slate-200 dark:border-neutral-700 p-4 shadow-sm">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-7 gap-3">
                <div class="lg:col-span-2">
                    <label class="block text-[11px] font-semibold text-slate-500 dark:text-neutral-400 mb-1">Cari Uraian / Penerima</label>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Ketik uraian, toko, bank, staf..."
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
                    <label class="block text-[11px] font-semibold text-slate-500 dark:text-neutral-400 mb-1">Bulan</label>
                    <select name="bulan" class="w-full rounded-xl border-slate-300 dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                        <option value="">Semua Bulan</option>
                        @foreach ($bulanNames as $mNum => $mName)
                            <option value="{{ $mNum }}" @selected((int) request('bulan') === $mNum)>{{ $mName }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-slate-500 dark:text-neutral-400 mb-1">Sumber Amil</label>
                    <select name="sumber_amil" class="w-full rounded-xl border-slate-300 dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                        <option value="">Semua</option>
                        <option value="ZAKAT" @selected(request('sumber_amil') === 'ZAKAT')>ZAKAT</option>
                        <option value="INFAK" @selected(request('sumber_amil') === 'INFAK')>INFAK</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-slate-500 dark:text-neutral-400 mb-1">SDM / Non SDM</label>
                    <select name="kategori_sdm" class="w-full rounded-xl border-slate-300 dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                        <option value="">Semua</option>
                        <option value="SDM" @selected(request('kategori_sdm') === 'SDM')>SDM</option>
                        <option value="Non SDM" @selected(request('kategori_sdm') === 'Non SDM')>Non SDM</option>
                    </select>
                </div>
                <div class="flex items-end gap-2">
                    <button type="submit" class="w-full px-4 py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-semibold transition">Terapkan</button>
                    @if (request()->hasAny(['search', 'tahun', 'bulan', 'sumber_amil', 'kategori_sdm', 'dari', 'sampai']))
                        <a href="{{ route('admin.amil-operasional.index') }}" class="px-3 py-2.5 rounded-xl border border-slate-200 dark:border-neutral-700 text-xs font-semibold text-slate-600 dark:text-neutral-300 hover:bg-slate-50">Reset</a>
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
                            <th class="px-4 py-3 font-semibold">Uraian</th>
                            <th class="px-4 py-3 font-semibold">Penerima</th>
                            <th class="px-4 py-3 font-semibold">Sumber Amil</th>
                            <th class="px-4 py-3 font-semibold">SDM / Non SDM</th>
                            <th class="px-4 py-3 font-semibold text-right">Nominal</th>
                            <th class="px-4 py-3 font-semibold text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-neutral-700">
                        @forelse ($items as $item)
                            <tr class="hover:bg-slate-50 dark:hover:bg-neutral-900/50 transition-colors">
                                <td class="px-4 py-3 text-xs text-slate-400 tabular-nums">{{ ($items->firstItem() ?? 1) + $loop->index }}</td>
                                <td class="px-4 py-3 text-xs whitespace-nowrap tabular-nums text-slate-700 dark:text-neutral-200">{{ $item->tanggal->format('d/m/Y') }}</td>
                                <td class="px-4 py-3 text-xs font-medium text-slate-900 dark:text-neutral-100 max-w-md">
                                    <div>{{ $item->uraian }}</div>
                                    @if ($item->keterangan)
                                        <div class="text-[11px] text-slate-400 mt-0.5">{{ $item->keterangan }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-700 dark:text-neutral-300">{{ $item->penerima }}</td>
                                <td class="px-4 py-3 text-xs whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $item->sumber_amil === 'ZAKAT' ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300' : 'bg-sky-100 text-sky-800 dark:bg-sky-900/40 dark:text-sky-300' }}">
                                        {{ $item->sumber_amil }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-xs whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $item->kategori_sdm === 'SDM' ? 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300' : 'bg-slate-100 text-slate-700 dark:bg-neutral-700 dark:text-neutral-200' }}">
                                        {{ $item->kategori_sdm }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-xs whitespace-nowrap text-right font-bold tabular-nums text-slate-900 dark:text-neutral-100">
                                    Rp {{ number_format((float) $item->nominal, fmod((float) $item->nominal, 1.0) !== 0.0 ? 2 : 0, ',', '.') }}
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
                                            <a href="{{ route('admin.amil-operasional.edit', $item) }}"
                                                class="px-2.5 py-1 rounded-lg bg-amber-500 hover:bg-amber-600 text-white text-xs font-semibold transition">
                                                Edit
                                            </a>
                                        @endcan
                                        @can('delete', $item)
                                            <form method="POST" action="{{ route('admin.amil-operasional.destroy', $item) }}"
                                                onsubmit="confirmDelete(this, 'Hapus transaksi Amil Operasional #{{ $item->id }}?'); return false;">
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
                                <td colspan="8" class="px-6 py-10 text-center text-sm text-slate-500 dark:text-neutral-400">
                                    Belum ada data Amil Operasional. Klik <strong>Tambah Kas Keluar</strong> atau <strong>Import Excel</strong> untuk mulai mengoperasikan.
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
