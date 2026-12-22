<x-app-layout>
    <x-slot name="title">
        {{ __('Laporan Terpadu Per Bidang') }}
    </x-slot>

    @php
        $activeTab = $tabMeta['active'];
        $baseQuery = array_filter([
            'dari' => $dari->format('Y-m-d'),
            'sampai' => $sampai->format('Y-m-d'),
            'jenis_dana' => $jenisDana,
            'kategori_program' => $kategoriProgram,
            'status' => $status,
        ], fn ($v) => $v !== null && $v !== '');
    @endphp

    <div class="space-y-5 p-4 sm:p-6">
        <div class="rounded-2xl border border-slate-200 dark:border-neutral-800 bg-white dark:bg-neutral-900 shadow-sm overflow-hidden">
            {{-- Header & Tab Navigasi Per Bidang --}}
            <div class="border-b border-slate-200 dark:border-neutral-800 px-5 pt-5">
                <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between pb-4">
                    <div>
                        <h1 class="text-lg font-bold text-slate-900 dark:text-neutral-100">Rekapitulasi Laporan BAZNAS Kota Kediri</h1>
                        <p class="text-xs text-slate-500 dark:text-neutral-400">
                            Pelaporan terstruktur sesuai 4 Bidang BAZNAS &amp; konsolidasi dana PSAK 109 ({{ $dari->format('d/m/Y') }} – {{ $sampai->format('d/m/Y') }}).
                        </p>
                    </div>
                </div>

                <nav class="flex flex-wrap gap-1.5 -mb-px" aria-label="Tab Laporan Bidang">
                    @foreach ($tabMeta['tabs'] as $key => $label)
                        @php $isCurrent = $activeTab === $key; @endphp
                        <a href="{{ route('laporan.index', array_merge($baseQuery, ['tab' => $key])) }}"
                            class="inline-flex items-center rounded-t-xl border px-4 py-2.5 text-xs font-semibold transition {{ $isCurrent
                                ? 'border-slate-200 dark:border-neutral-700 border-b-white dark:border-b-neutral-900 bg-white dark:bg-neutral-900 text-emerald-700 dark:text-emerald-400'
                                : 'border-transparent bg-slate-50/70 dark:bg-neutral-800/50 text-slate-600 dark:text-neutral-400 hover:bg-slate-100 dark:hover:bg-neutral-800 hover:text-slate-900 dark:hover:text-neutral-200' }}">
                            {{ $label }}
                        </a>
                    @endforeach
                </nav>
            </div>

            <div class="p-5 sm:p-6">
                {{-- Filter Bar & Ekspor --}}
                <form method="GET" action="{{ route('laporan.index') }}" class="mb-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
                    <input type="hidden" name="tab" value="{{ $activeTab }}">
                    <div>
                        <label for="dari" class="block text-xs font-semibold text-slate-700 dark:text-neutral-300">Dari Tanggal</label>
                        <input id="dari" type="date" name="dari" value="{{ $dari->format('Y-m-d') }}"
                            class="mt-1 block w-full rounded-xl border-slate-200 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 text-xs">
                    </div>
                    <div>
                        <label for="sampai" class="block text-xs font-semibold text-slate-700 dark:text-neutral-300">Sampai Tanggal</label>
                        <input id="sampai" type="date" name="sampai" value="{{ $sampai->format('Y-m-d') }}"
                            class="mt-1 block w-full rounded-xl border-slate-200 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 text-xs">
                    </div>

                    @if ($perms['pengumpulan'])
                        <div>
                            <label for="jenis_dana" class="block text-xs font-semibold text-slate-700 dark:text-neutral-300">Jenis Dana ZIS</label>
                            <select id="jenis_dana" name="jenis_dana"
                                class="mt-1 block w-full rounded-xl border-slate-200 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 text-xs">
                                <option value="">-- Semua --</option>
                                @foreach (\App\Enums\JenisDanaEnum::options() as $value => $label)
                                    <option value="{{ $value }}" @selected($jenisDana === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    @if ($perms['pendistribusian'])
                        <div>
                            <label for="kategori_program" class="block text-xs font-semibold text-slate-700 dark:text-neutral-300">Kategori Program</label>
                            <select id="kategori_program" name="kategori_program"
                                class="mt-1 block w-full rounded-xl border-slate-200 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 text-xs">
                                <option value="">-- Semua --</option>
                                @foreach ($kategoriOptions as $kategori)
                                    <option value="{{ $kategori }}" @selected($kategoriProgram === $kategori)>{{ $kategori }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    @if ($perms['pengumpulan'] || $perms['pendistribusian'])
                        <div>
                            <label for="status" class="block text-xs font-semibold text-slate-700 dark:text-neutral-300">Status Transaksi ZIS</label>
                            <select id="status" name="status"
                                class="mt-1 block w-full rounded-xl border-slate-200 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 text-xs">
                                <option value="">-- Disetujui (default) --</option>
                                <option value="pending" @selected($status === 'pending')>Menunggu Verifikasi</option>
                                <option value="approved" @selected($status === 'approved')>Disetujui</option>
                                <option value="rejected" @selected($status === 'rejected')>Ditolak</option>
                            </select>
                        </div>
                    @endif

                    <div class="sm:col-span-2 lg:col-span-5 flex flex-wrap items-center gap-2 pt-1">
                        <x-primary-button>
                            <i class="ti ti-search mr-1.5 text-sm"></i> {{ __('Terapkan Filter') }}
                        </x-primary-button>

                        @if ($perms['canExport'])
                            @if ($perms['keuangan'] && $activeTab === 'keuangan')
                                <a href="{{ route('laporan.export', array_merge($baseQuery, ['format' => 'psak109'])) }}"
                                    class="inline-flex items-center px-3.5 py-2 rounded-lg bg-violet-700 text-white text-xs font-semibold hover:bg-violet-800 transition">
                                    <i class="ti ti-file-analytics mr-1.5 text-sm"></i> Konsolidasi PSAK 109 (.xlsx)
                                </a>
                            @endif

                            @if ($perms['canDonasi'] && in_array($activeTab, ['keuangan', 'pengumpulan'], true))
                                <a href="{{ route('laporan.export', array_merge($baseQuery, ['format' => 'simba_kas_masuk'])) }}"
                                    class="inline-flex items-center px-3.5 py-2 rounded-lg bg-emerald-700 text-white text-xs font-semibold hover:bg-emerald-800 transition">
                                    <i class="ti ti-file-spreadsheet mr-1.5 text-sm"></i> SIMBA Kas Masuk (.xlsx)
                                </a>
                            @endif

                            @if ($perms['canPenyaluran'] && in_array($activeTab, ['keuangan', 'pendistribusian'], true))
                                <a href="{{ route('laporan.export', array_merge($baseQuery, ['format' => 'simba_kas_keluar'])) }}"
                                    class="inline-flex items-center px-3.5 py-2 rounded-lg bg-amber-600 text-white text-xs font-semibold hover:bg-amber-700 transition">
                                    <i class="ti ti-file-spreadsheet mr-1.5 text-sm"></i> SIMBA Kas Keluar (.xlsx)
                                </a>
                            @endif

                            @if ($perms['canDonasi'] || $perms['canPenyaluran'])
                                <a href="{{ route('laporan.export', $baseQuery) }}"
                                    class="inline-flex items-center px-3.5 py-2 rounded-lg bg-sky-600 text-white text-xs font-semibold hover:bg-sky-700 transition">
                                    <i class="ti ti-download mr-1.5 text-sm"></i> Ekspor CSV
                                </a>
                            @endif
                        @endif

                        @if (request()->hasAny(['dari', 'sampai', 'jenis_dana', 'kategori_program', 'status']))
                            <a href="{{ route('laporan.index', ['tab' => $activeTab]) }}" class="text-xs font-semibold text-slate-500 hover:text-slate-700 dark:text-neutral-400 underline ml-1">Atur Ulang</a>
                        @endif
                    </div>
                </form>

                {{-- TAB 1: KEUANGAN & PSAK 109 (BIDANG III) --}}
                @if ($activeTab === 'keuangan')
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
                        <div class="rounded-2xl border border-emerald-200 dark:border-emerald-900 bg-emerald-50/70 dark:bg-emerald-950/30 p-4">
                            <p class="text-[11px] font-bold text-emerald-700 dark:text-emerald-400 uppercase tracking-wider">Total Kas Masuk ZIS</p>
                            <p class="mt-1 text-xl sm:text-2xl font-bold text-emerald-900 dark:text-emerald-200 tabular-nums whitespace-nowrap">Rp {{ number_format($totalMasuk, 0, ',', '.') }}</p>
                        </div>
                        <div class="rounded-2xl border border-amber-200 dark:border-amber-900 bg-amber-50/70 dark:bg-amber-950/30 p-4">
                            <p class="text-[11px] font-bold text-amber-700 dark:text-amber-400 uppercase tracking-wider">Total Kas Keluar Asnaf</p>
                            <p class="mt-1 text-xl sm:text-2xl font-bold text-amber-900 dark:text-amber-200 tabular-nums whitespace-nowrap">Rp {{ number_format($totalKeluar, 0, ',', '.') }}</p>
                        </div>
                        <div class="rounded-2xl border {{ $saldo >= 0 ? 'border-sky-200 bg-sky-50/70 dark:border-sky-900 dark:bg-sky-950/30' : 'border-rose-200 bg-rose-50/70 dark:border-rose-900 dark:bg-rose-950/30' }} p-4">
                            <p class="text-[11px] font-bold {{ $saldo >= 0 ? 'text-sky-700 dark:text-sky-400' : 'text-rose-700 dark:text-rose-400' }} uppercase tracking-wider">Surplus / Saldo ZIS</p>
                            <p class="mt-1 text-xl sm:text-2xl font-bold tabular-nums whitespace-nowrap {{ $saldo >= 0 ? 'text-sky-900 dark:text-sky-200' : 'text-rose-900 dark:text-rose-200' }}">
                                {{ $saldo < 0 ? '-Rp ' : 'Rp ' }}{{ number_format(abs($saldo), 0, ',', '.') }}
                            </p>
                        </div>
                        <div class="rounded-2xl border border-violet-200 dark:border-violet-900 bg-violet-50/70 dark:bg-violet-950/30 p-4">
                            <p class="text-[11px] font-bold text-violet-700 dark:text-violet-400 uppercase tracking-wider">Rasio Penyaluran (ACR)</p>
                            <p class="mt-1 text-xl sm:text-2xl font-bold text-violet-900 dark:text-violet-200 tabular-nums">{{ number_format($acrPercent, 1, ',', '.') }}%</p>
                        </div>
                    </div>

                    <div class="space-y-6">
                        @if ($psakRows !== [])
                            <div>
                                <h3 class="text-xs font-bold text-slate-800 dark:text-neutral-200 uppercase tracking-wider mb-2">
                                    Konsolidasi Kantong Dana (PSAK 109)
                                </h3>
                                <div class="overflow-x-auto border border-slate-200 dark:border-neutral-700 rounded-xl">
                                    <table class="min-w-full divide-y divide-slate-200 dark:divide-neutral-700 text-xs sm:text-sm">
                                        <thead class="bg-slate-50 dark:bg-neutral-800">
                                            <tr>
                                                <th class="px-4 py-2.5 text-left text-[11px] font-bold text-slate-500 uppercase">Kantong Dana</th>
                                                <th class="px-4 py-2.5 text-right text-[11px] font-bold text-slate-500 uppercase">Penerimaan</th>
                                                <th class="px-4 py-2.5 text-right text-[11px] font-bold text-slate-500 uppercase">Penyaluran Program</th>
                                                <th class="px-4 py-2.5 text-right text-[11px] font-bold text-slate-500 uppercase">Operasional Amil / Ops</th>
                                                <th class="px-4 py-2.5 text-right text-[11px] font-bold text-slate-500 uppercase">Surplus / Saldo</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-slate-100 dark:divide-neutral-800">
                                            @foreach ($psakRows as $row)
                                                <tr>
                                                    <td class="px-4 py-2.5">
                                                        <div class="font-semibold text-slate-900 dark:text-neutral-100">{{ $row['kantong'] }}</div>
                                                        <div class="text-[11px] text-slate-400">{{ $row['catatan'] }}</div>
                                                    </td>
                                                    <td class="px-4 py-2.5 text-right tabular-nums whitespace-nowrap text-emerald-700 dark:text-emerald-400 font-medium">Rp {{ number_format($row['masuk'], 0, ',', '.') }}</td>
                                                    <td class="px-4 py-2.5 text-right tabular-nums whitespace-nowrap text-amber-700 dark:text-amber-400 font-medium">Rp {{ number_format($row['penyaluran'], 0, ',', '.') }}</td>
                                                    <td class="px-4 py-2.5 text-right tabular-nums whitespace-nowrap text-slate-700 dark:text-neutral-300 font-medium">Rp {{ number_format($row['amil_ops'], 0, ',', '.') }}</td>
                                                    <td class="px-4 py-2.5 text-right tabular-nums whitespace-nowrap font-bold {{ $row['saldo'] >= 0 ? 'text-slate-900 dark:text-neutral-100' : 'text-rose-600 dark:text-rose-400' }}">
                                                        {{ $row['saldo'] < 0 ? '-Rp ' : 'Rp ' }}{{ number_format(abs($row['saldo']), 0, ',', '.') }}
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        @endif

                        <div>
                            <h3 class="text-xs font-bold text-slate-800 dark:text-neutral-200 uppercase tracking-wider mb-2">Rekap Penerimaan vs Penyaluran ZIS Bulanan</h3>
                            <div class="overflow-x-auto border border-slate-200 dark:border-neutral-700 rounded-xl">
                                <table class="min-w-full divide-y divide-slate-200 dark:divide-neutral-700 text-xs sm:text-sm">
                                    <thead class="bg-slate-50 dark:bg-neutral-800">
                                        <tr>
                                            <th class="px-4 py-2.5 text-left text-[11px] font-bold text-slate-500 uppercase">Bulan</th>
                                            <th class="px-4 py-2.5 text-right text-[11px] font-bold text-slate-500 uppercase">Masuk</th>
                                            <th class="px-4 py-2.5 text-right text-[11px] font-bold text-slate-500 uppercase">Keluar</th>
                                            <th class="px-4 py-2.5 text-right text-[11px] font-bold text-slate-500 uppercase">Selisih</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100 dark:divide-neutral-800">
                                        @forelse ($bulanan as $baris)
                                            <tr>
                                                <td class="px-4 py-2.5 font-medium">{{ \Carbon\Carbon::createFromFormat('Y-m', $baris['bulan'])->locale('id')->translatedFormat('F Y') }}</td>
                                                <td class="px-4 py-2.5 text-right tabular-nums whitespace-nowrap">Rp {{ number_format($baris['masuk'], 0, ',', '.') }}</td>
                                                <td class="px-4 py-2.5 text-right tabular-nums whitespace-nowrap">Rp {{ number_format($baris['keluar'], 0, ',', '.') }}</td>
                                                <td class="px-4 py-2.5 text-right tabular-nums whitespace-nowrap font-semibold {{ $baris['selisih'] >= 0 ? 'text-emerald-700 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                                                    {{ $baris['selisih'] < 0 ? '-Rp ' : 'Rp ' }}{{ number_format(abs($baris['selisih']), 0, ',', '.') }}
                                                </td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="4" class="px-4 py-6 text-center text-xs text-slate-400">Tidak ada data transaksi pada rentang tanggal ini.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                {{-- TAB 2: PENGUMPULAN (BIDANG I) --}}
                @elseif ($activeTab === 'pengumpulan' && $pengumpulanDetail !== null)
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
                        <div class="rounded-2xl border border-emerald-200 dark:border-emerald-900 bg-emerald-50/70 dark:bg-emerald-950/30 p-4">
                            <p class="text-[11px] font-bold text-emerald-700 dark:text-emerald-400 uppercase tracking-wider">Total Penghimpunan ZIS</p>
                            <p class="mt-1 text-xl sm:text-2xl font-bold text-emerald-900 dark:text-emerald-200 tabular-nums whitespace-nowrap">Rp {{ number_format($totalMasuk, 0, ',', '.') }}</p>
                        </div>
                        <div class="rounded-2xl border border-sky-200 dark:border-sky-900 bg-sky-50/70 dark:bg-sky-950/30 p-4">
                            <p class="text-[11px] font-bold text-sky-700 dark:text-sky-400 uppercase tracking-wider">Batch Kas Masuk UPZ</p>
                            <p class="mt-1 text-xl sm:text-2xl font-bold text-sky-900 dark:text-sky-200 tabular-nums">
                                {{ $pengumpulanDetail['batchApproved'] }} Disetujui <span class="text-xs font-semibold text-amber-600">({{ $pengumpulanDetail['batchPending'] }} Menunggu)</span>
                            </p>
                        </div>
                        <div class="rounded-2xl border border-slate-200 dark:border-neutral-700 bg-slate-50 dark:bg-neutral-800/60 p-4">
                            <p class="text-[11px] font-bold text-slate-600 dark:text-neutral-400 uppercase tracking-wider">Nominal Batch UPZ Disetujui</p>
                            <p class="mt-1 text-xl sm:text-2xl font-bold text-slate-900 dark:text-neutral-100 tabular-nums whitespace-nowrap">Rp {{ number_format($pengumpulanDetail['batchApprovedAmount'], 0, ',', '.') }}</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
                        <div>
                            <h3 class="text-xs font-bold text-slate-800 dark:text-neutral-200 uppercase tracking-wider mb-2">Rincian Per Jenis Dana</h3>
                            <div class="overflow-x-auto border border-slate-200 dark:border-neutral-700 rounded-xl">
                                <table class="min-w-full divide-y divide-slate-200 dark:divide-neutral-700 text-xs sm:text-sm">
                                    <thead class="bg-slate-50 dark:bg-neutral-800">
                                        <tr>
                                            <th class="px-4 py-2.5 text-left text-[11px] font-bold text-slate-500 uppercase">Jenis Dana</th>
                                            <th class="px-4 py-2.5 text-right text-[11px] font-bold text-slate-500 uppercase">Transaksi</th>
                                            <th class="px-4 py-2.5 text-right text-[11px] font-bold text-slate-500 uppercase">Total</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100 dark:divide-neutral-800">
                                        @forelse ($pengumpulanDetail['byJenis'] as $row)
                                            <tr>
                                                <td class="px-4 py-2.5 font-medium">{{ $row['label'] }}</td>
                                                <td class="px-4 py-2.5 text-right tabular-nums">{{ number_format($row['tx_count'], 0, ',', '.') }}</td>
                                                <td class="px-4 py-2.5 text-right font-semibold tabular-nums whitespace-nowrap">Rp {{ number_format($row['total'], 0, ',', '.') }}</td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="3" class="px-4 py-5 text-center text-xs text-slate-400">Tidak ada data.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="space-y-4">
                            <div>
                                <h3 class="text-xs font-bold text-slate-800 dark:text-neutral-200 uppercase tracking-wider mb-2">Perbandingan Muzaki Perorangan vs UPZ/Lembaga</h3>
                                <div class="overflow-x-auto border border-slate-200 dark:border-neutral-700 rounded-xl">
                                    <table class="min-w-full divide-y divide-slate-200 dark:divide-neutral-700 text-xs sm:text-sm">
                                        <thead class="bg-slate-50 dark:bg-neutral-800">
                                            <tr>
                                                <th class="px-4 py-2.5 text-left text-[11px] font-bold text-slate-500 uppercase">Tipe Muzaki</th>
                                                <th class="px-4 py-2.5 text-right text-[11px] font-bold text-slate-500 uppercase">Donatur</th>
                                                <th class="px-4 py-2.5 text-right text-[11px] font-bold text-slate-500 uppercase">Total</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-slate-100 dark:divide-neutral-800">
                                            @forelse ($pengumpulanDetail['byMuzakiTipe'] as $row)
                                                <tr>
                                                    <td class="px-4 py-2.5 font-medium">{{ $row['label'] }}</td>
                                                    <td class="px-4 py-2.5 text-right tabular-nums">{{ number_format($row['donatur_count'], 0, ',', '.') }} ({{ $row['tx_count'] }} tx)</td>
                                                    <td class="px-4 py-2.5 text-right font-semibold tabular-nums whitespace-nowrap">Rp {{ number_format($row['total'], 0, ',', '.') }}</td>
                                                </tr>
                                            @empty
                                                <tr><td colspan="3" class="px-4 py-4 text-center text-xs text-slate-400">Tidak ada data.</td></tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <div>
                                <h3 class="text-xs font-bold text-slate-800 dark:text-neutral-200 uppercase tracking-wider mb-2">Kanal Pembayaran</h3>
                                <div class="overflow-x-auto border border-slate-200 dark:border-neutral-700 rounded-xl">
                                    <table class="min-w-full divide-y divide-slate-200 dark:divide-neutral-700 text-xs sm:text-sm">
                                        <thead class="bg-slate-50 dark:bg-neutral-800">
                                            <tr>
                                                <th class="px-4 py-2.5 text-left text-[11px] font-bold text-slate-500 uppercase">Metode</th>
                                                <th class="px-4 py-2.5 text-right text-[11px] font-bold text-slate-500 uppercase">Transaksi</th>
                                                <th class="px-4 py-2.5 text-right text-[11px] font-bold text-slate-500 uppercase">Total</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-slate-100 dark:divide-neutral-800">
                                            @forelse ($pengumpulanDetail['byMetode'] as $row)
                                                <tr>
                                                    <td class="px-4 py-2.5 font-medium">{{ $row['label'] }}</td>
                                                    <td class="px-4 py-2.5 text-right tabular-nums">{{ number_format($row['tx_count'], 0, ',', '.') }}</td>
                                                    <td class="px-4 py-2.5 text-right font-semibold tabular-nums whitespace-nowrap">Rp {{ number_format($row['total'], 0, ',', '.') }}</td>
                                                </tr>
                                            @empty
                                                <tr><td colspan="3" class="px-4 py-4 text-center text-xs text-slate-400">Tidak ada data.</td></tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div>
                        <h3 class="text-xs font-bold text-slate-800 dark:text-neutral-200 uppercase tracking-wider mb-2">10 Donatur / UPZ Terbesar</h3>
                        <div class="overflow-x-auto border border-slate-200 dark:border-neutral-700 rounded-xl">
                            <table class="min-w-full divide-y divide-slate-200 dark:divide-neutral-700 text-xs sm:text-sm">
                                <thead class="bg-slate-50 dark:bg-neutral-800">
                                    <tr>
                                        <th class="px-4 py-2.5 text-left text-[11px] font-bold text-slate-500 uppercase">No</th>
                                        <th class="px-4 py-2.5 text-left text-[11px] font-bold text-slate-500 uppercase">Nama Muzaki / UPZ</th>
                                        <th class="px-4 py-2.5 text-right text-[11px] font-bold text-slate-500 uppercase">Frekuensi</th>
                                        <th class="px-4 py-2.5 text-right text-[11px] font-bold text-slate-500 uppercase">Total Setoran</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 dark:divide-neutral-800">
                                    @forelse ($topMuzakis as $i => $baris)
                                        <tr>
                                            <td class="px-4 py-2.5 tabular-nums">{{ $i + 1 }}</td>
                                            <td class="px-4 py-2.5 font-medium">{{ $baris->muzaki?->nama ?? 'Donatur dihapus' }}</td>
                                            <td class="px-4 py-2.5 text-right tabular-nums">{{ $baris->tx_count }}x</td>
                                            <td class="px-4 py-2.5 text-right font-semibold tabular-nums whitespace-nowrap">Rp {{ number_format((float) $baris->total, 0, ',', '.') }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="4" class="px-4 py-5 text-center text-xs text-slate-400">Tidak ada data donatur pada periode ini.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                {{-- TAB 3: PENDISTRIBUSIAN & PENDAYAGUNAAN (BIDANG II) --}}
                @elseif ($activeTab === 'pendistribusian' && $pendistribusianDetail !== null)
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
                        <div class="rounded-2xl border border-amber-200 dark:border-amber-900 bg-amber-50/70 dark:bg-amber-950/30 p-4">
                            <p class="text-[11px] font-bold text-amber-700 dark:text-amber-400 uppercase tracking-wider">Total Dana Tersalur</p>
                            <p class="mt-1 text-xl sm:text-2xl font-bold text-amber-900 dark:text-amber-200 tabular-nums whitespace-nowrap">Rp {{ number_format($totalKeluar, 0, ',', '.') }}</p>
                        </div>
                        <div class="rounded-2xl border border-emerald-200 dark:border-emerald-900 bg-emerald-50/70 dark:bg-emerald-950/30 p-4">
                            <p class="text-[11px] font-bold text-emerald-700 dark:text-emerald-400 uppercase tracking-wider">Mustahik Penerima Unik</p>
                            <p class="mt-1 text-xl sm:text-2xl font-bold text-emerald-900 dark:text-emerald-200 tabular-nums">{{ number_format($pendistribusianDetail['mustahikUnik'], 0, ',', '.') }} Mustahik</p>
                        </div>
                        <div class="rounded-2xl border border-sky-200 dark:border-sky-900 bg-sky-50/70 dark:bg-sky-950/30 p-4">
                            <p class="text-[11px] font-bold text-sky-700 dark:text-sky-400 uppercase tracking-wider">Kategori Asnaf Terlayani</p>
                            <p class="mt-1 text-xl sm:text-2xl font-bold text-sky-900 dark:text-sky-200 tabular-nums">{{ $asnafBreakdown->count() }} Kategori</p>
                        </div>
                    </div>

                    <div class="space-y-6">
                        <div>
                            <h3 class="text-xs font-bold text-slate-800 dark:text-neutral-200 uppercase tracking-wider mb-2">
                                Realisasi Penyaluran Per Asnaf (Sesuai Rentang Tanggal)
                            </h3>
                            <div class="overflow-x-auto border border-slate-200 dark:border-neutral-700 rounded-xl">
                                <table class="min-w-full divide-y divide-slate-200 dark:divide-neutral-700 text-xs sm:text-sm">
                                    <thead class="bg-slate-50 dark:bg-neutral-800">
                                        <tr>
                                            <th class="px-4 py-2.5 text-left text-[11px] font-bold text-slate-500 uppercase">Kategori Asnaf</th>
                                            <th class="px-4 py-2.5 text-right text-[11px] font-bold text-slate-500 uppercase">Penerima Unik</th>
                                            <th class="px-4 py-2.5 text-right text-[11px] font-bold text-slate-500 uppercase">Transaksi</th>
                                            <th class="px-4 py-2.5 text-right text-[11px] font-bold text-slate-500 uppercase">Total Tersalur</th>
                                            <th class="px-4 py-2.5 text-right text-[11px] font-bold text-slate-500 uppercase">Porsi</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100 dark:divide-neutral-800">
                                        @forelse ($asnafBreakdown as $baris)
                                            <tr>
                                                <td class="px-4 py-2.5 font-semibold">{{ $baris['label'] }}</td>
                                                <td class="px-4 py-2.5 text-right tabular-nums">{{ number_format($baris['mustahik'], 0, ',', '.') }}</td>
                                                <td class="px-4 py-2.5 text-right tabular-nums">{{ number_format($baris['transaksi'], 0, ',', '.') }}</td>
                                                <td class="px-4 py-2.5 text-right font-semibold tabular-nums whitespace-nowrap">Rp {{ number_format($baris['total'], 0, ',', '.') }}</td>
                                                <td class="px-4 py-2.5 text-right tabular-nums">{{ number_format($baris['persen'], 1, ',', '.') }}%</td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="5" class="px-4 py-5 text-center text-xs text-slate-400">Tidak ada realisasi penyaluran pada periode ini.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                            <div>
                                <h3 class="text-xs font-bold text-slate-800 dark:text-neutral-200 uppercase tracking-wider mb-2">Kinerja Program &amp; Bidang Penyaluran</h3>
                                <div class="overflow-x-auto border border-slate-200 dark:border-neutral-700 rounded-xl">
                                    <table class="min-w-full divide-y divide-slate-200 dark:divide-neutral-700 text-xs sm:text-sm">
                                        <thead class="bg-slate-50 dark:bg-neutral-800">
                                            <tr>
                                                <th class="px-4 py-2.5 text-left text-[11px] font-bold text-slate-500 uppercase">Program / Kategori</th>
                                                <th class="px-4 py-2.5 text-right text-[11px] font-bold text-slate-500 uppercase">Transaksi</th>
                                                <th class="px-4 py-2.5 text-right text-[11px] font-bold text-slate-500 uppercase">Total</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-slate-100 dark:divide-neutral-800">
                                            @forelse ($performaProgram as $baris)
                                                <tr>
                                                    <td class="px-4 py-2.5 font-medium">{{ $baris->resolved_label }}</td>
                                                    <td class="px-4 py-2.5 text-right tabular-nums">{{ $baris->jumlah_transaksi }} ({{ $baris->jumlah_mustahik }} penerima)</td>
                                                    <td class="px-4 py-2.5 text-right font-semibold tabular-nums whitespace-nowrap">Rp {{ number_format((float) $baris->total, 0, ',', '.') }}</td>
                                                </tr>
                                            @empty
                                                <tr><td colspan="3" class="px-4 py-5 text-center text-xs text-slate-400">Tidak ada data program.</td></tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <div>
                                <h3 class="text-xs font-bold text-slate-800 dark:text-neutral-200 uppercase tracking-wider mb-2">Penyaluran Per Sumber Dana</h3>
                                <div class="overflow-x-auto border border-slate-200 dark:border-neutral-700 rounded-xl">
                                    <table class="min-w-full divide-y divide-slate-200 dark:divide-neutral-700 text-xs sm:text-sm">
                                        <thead class="bg-slate-50 dark:bg-neutral-800">
                                            <tr>
                                                <th class="px-4 py-2.5 text-left text-[11px] font-bold text-slate-500 uppercase">Sumber Dana</th>
                                                <th class="px-4 py-2.5 text-right text-[11px] font-bold text-slate-500 uppercase">Transaksi</th>
                                                <th class="px-4 py-2.5 text-right text-[11px] font-bold text-slate-500 uppercase">Total</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-slate-100 dark:divide-neutral-800">
                                            @forelse ($pendistribusianDetail['bySumber'] as $row)
                                                <tr>
                                                    <td class="px-4 py-2.5 font-medium">{{ $row['label'] }}</td>
                                                    <td class="px-4 py-2.5 text-right tabular-nums">{{ $row['tx_count'] }}</td>
                                                    <td class="px-4 py-2.5 text-right font-semibold tabular-nums whitespace-nowrap">Rp {{ number_format($row['total'], 0, ',', '.') }}</td>
                                                </tr>
                                            @empty
                                                <tr><td colspan="3" class="px-4 py-5 text-center text-xs text-slate-400">Tidak ada data sumber dana.</td></tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                {{-- TAB 4: ADMINISTRASI, SDM & UMUM (BIDANG IV) --}}
                @elseif ($activeTab === 'administrasi' && $administrasiDetail !== null)
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                        @if (isset($administrasiDetail['amil']))
                            <div class="rounded-2xl border border-slate-200 dark:border-neutral-700 p-5 space-y-3">
                                <div class="flex items-center justify-between gap-2">
                                    <div>
                                        <h3 class="text-sm font-bold text-slate-900 dark:text-neutral-100">Rekap Amil Operasional</h3>
                                        <p class="text-xs text-slate-500">{{ $administrasiDetail['amil']['count'] }} entri pada periode filter</p>
                                    </div>
                                    @if ($perms['canExport'])
                                        <a href="{{ route('admin.amil-operasional.export') }}" class="rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700 hover:bg-emerald-100">Ekspor (.xlsx)</a>
                                    @endif
                                </div>
                                <div class="divide-y divide-slate-100 dark:divide-neutral-800 text-xs sm:text-sm">
                                    <div class="flex justify-between py-2"><span>Hak Amil Zakat — SDM</span><span class="font-semibold tabular-nums">Rp {{ number_format($administrasiDetail['amil']['zakatSdm'], 0, ',', '.') }}</span></div>
                                    <div class="flex justify-between py-2"><span>Hak Amil Zakat — Non SDM</span><span class="font-semibold tabular-nums">Rp {{ number_format($administrasiDetail['amil']['zakatNon'], 0, ',', '.') }}</span></div>
                                    <div class="flex justify-between py-2"><span>Hak Amil Infak — SDM</span><span class="font-semibold tabular-nums">Rp {{ number_format($administrasiDetail['amil']['infakSdm'], 0, ',', '.') }}</span></div>
                                    <div class="flex justify-between py-2"><span>Hak Amil Infak — Non SDM</span><span class="font-semibold tabular-nums">Rp {{ number_format($administrasiDetail['amil']['infakNon'], 0, ',', '.') }}</span></div>
                                    <div class="flex justify-between pt-2.5 font-bold text-emerald-800 dark:text-emerald-300"><span>Total Realisasi Amil</span><span class="tabular-nums">Rp {{ number_format($administrasiDetail['amil']['total'], 0, ',', '.') }}</span></div>
                                </div>
                            </div>
                        @endif

                        @if (isset($administrasiDetail['hibah']))
                            <div class="rounded-2xl border border-slate-200 dark:border-neutral-700 p-5 space-y-3">
                                <div class="flex items-center justify-between gap-2">
                                    <div>
                                        <h3 class="text-sm font-bold text-slate-900 dark:text-neutral-100">Rekap Hibah / APBD Operasional</h3>
                                        <p class="text-xs text-slate-500">{{ $administrasiDetail['hibah']['count'] }} entri pada periode filter</p>
                                    </div>
                                    @if ($perms['canExport'])
                                        <a href="{{ route('admin.hibah-operasional.export') }}" class="rounded-lg border border-sky-200 bg-sky-50 px-3 py-1.5 text-xs font-semibold text-sky-700 hover:bg-sky-100">Ekspor (.xlsx)</a>
                                    @endif
                                </div>
                                <div class="divide-y divide-slate-100 dark:divide-neutral-800 text-xs sm:text-sm">
                                    <div class="flex justify-between py-2"><span>Kas Masuk Hibah / APBD</span><span class="font-semibold text-emerald-700 tabular-nums">Rp {{ number_format($administrasiDetail['hibah']['masuk'], 0, ',', '.') }}</span></div>
                                    <div class="flex justify-between py-2"><span>Kas Keluar Operasional</span><span class="font-semibold text-amber-700 tabular-nums">Rp {{ number_format($administrasiDetail['hibah']['keluar'], 0, ',', '.') }}</span></div>
                                    <div class="flex justify-between pt-2.5 font-bold {{ $administrasiDetail['hibah']['saldo'] >= 0 ? 'text-sky-800 dark:text-sky-300' : 'text-rose-600' }}">
                                        <span>Surplus / Saldo Hibah</span>
                                        <span class="tabular-nums">{{ $administrasiDetail['hibah']['saldo'] < 0 ? '-Rp ' : 'Rp ' }}{{ number_format(abs($administrasiDetail['hibah']['saldo']), 0, ',', '.') }}</span>
                                    </div>
                                </div>
                            </div>
                        @endif

                        @if (isset($administrasiDetail['arsip']))
                            <div class="rounded-2xl border border-slate-200 dark:border-neutral-700 p-5 space-y-3">
                                <div class="flex items-center justify-between gap-2">
                                    <div>
                                        <h3 class="text-sm font-bold text-slate-900 dark:text-neutral-100">Rekap Arsip Surat &amp; Proposal</h3>
                                        <p class="text-xs text-slate-500">Total tercatat di sistem &amp; dalam rentang tanggal</p>
                                    </div>
                                    @if ($perms['canExport'])
                                        <a href="{{ route('admin.administrasi.arsip-surat.export') }}" class="rounded-lg border border-amber-200 bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-800 hover:bg-amber-100">Ekspor (.xlsx)</a>
                                    @endif
                                </div>
                                <div class="divide-y divide-slate-100 dark:divide-neutral-800 text-xs sm:text-sm">
                                    <div class="flex justify-between py-2"><span>Surat Masuk</span><span class="font-semibold tabular-nums">{{ $administrasiDetail['arsip']['smPeriod'] }} periode ({{ $administrasiDetail['arsip']['smAll'] }} total)</span></div>
                                    <div class="flex justify-between py-2"><span>Surat Keluar</span><span class="font-semibold tabular-nums">{{ $administrasiDetail['arsip']['skPeriod'] }} periode ({{ $administrasiDetail['arsip']['skAll'] }} total)</span></div>
                                    <div class="flex justify-between py-2"><span>Proposal Selesai / In Progress</span><span class="font-semibold tabular-nums">{{ $administrasiDetail['arsip']['propSudah'] }} SUDAH / {{ $administrasiDetail['arsip']['propBelum'] }} BELUM</span></div>
                                    <div class="flex justify-between pt-2.5 font-bold text-slate-900 dark:text-neutral-100"><span>Total Nominal Usulan Arsip</span><span class="tabular-nums">Rp {{ number_format($administrasiDetail['arsip']['propNominal'], 0, ',', '.') }}</span></div>
                                </div>
                            </div>
                        @endif

                        @if (isset($administrasiDetail['aset']))
                            <div class="rounded-2xl border border-slate-200 dark:border-neutral-700 p-5 space-y-3">
                                <div class="flex items-center justify-between gap-2">
                                    <div>
                                        <h3 class="text-sm font-bold text-slate-900 dark:text-neutral-100">Rekap Inventaris &amp; Nilai Aset</h3>
                                        <p class="text-xs text-slate-500">{{ number_format($administrasiDetail['aset']['unit'], 0, ',', '.') }} unit aset aktif</p>
                                    </div>
                                    <div class="flex items-center gap-1.5">
                                        <a href="{{ route('admin.administrasi.aset.labels') }}" target="_blank" class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">Label QR</a>
                                        @if ($perms['canExport'])
                                            <a href="{{ route('admin.administrasi.aset.export') }}" class="rounded-lg border border-violet-200 bg-violet-50 px-3 py-1.5 text-xs font-semibold text-violet-700 hover:bg-violet-100">Ekspor (.xlsx)</a>
                                        @endif
                                    </div>
                                </div>
                                <div class="divide-y divide-slate-100 dark:divide-neutral-800 text-xs sm:text-sm">
                                    @foreach ($administrasiDetail['aset']['bySumber'] as $row)
                                        <div class="flex justify-between py-2">
                                            <span>{{ $row->sumber_dana }} ({{ $row->unit }} unit)</span>
                                            <span class="font-semibold tabular-nums">Rp {{ number_format((float) $row->nilai, 0, ',', '.') }}</span>
                                        </div>
                                    @endforeach
                                    <div class="flex justify-between pt-2.5 font-bold text-violet-800 dark:text-violet-300">
                                        <span>Total Nilai Perolehan Aset</span>
                                        <span class="tabular-nums">Rp {{ number_format($administrasiDetail['aset']['nilai'], 0, ',', '.') }}</span>
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
