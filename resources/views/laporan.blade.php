<x-app-layout>
    <x-slot name="title">
        {{ __('Laporan') }}
    </x-slot>

    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="p-6 text-gray-900">
            <form method="GET" action="{{ route('laporan.index') }}" class="mb-6 grid grid-cols-1 md:grid-cols-5 gap-3 items-end">
                <div>
                    <label class="block text-sm font-medium text-gray-700">Dari</label>
                    <input type="date" name="dari" value="{{ $dari->format('Y-m-d') }}"
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Sampai</label>
                    <input type="date" name="sampai" value="{{ $sampai->format('Y-m-d') }}"
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Jenis Dana</label>
                    <select name="jenis_dana" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 text-sm">
                        <option value="">-- Semua --</option>
                        @foreach (\App\Enums\JenisDanaEnum::options() as $value => $label)
                            <option value="{{ $value }}" @selected($jenisDana === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Kategori Program</label>
                    <select name="kategori_program" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 text-sm">
                        <option value="">-- Semua --</option>
                        @foreach ($kategoriOptions as $kategori)
                            <option value="{{ $kategori }}" @selected($kategoriProgram === $kategori)>{{ $kategori }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Status</label>
                    <select name="status" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 text-sm">
                        <option value="">-- Disetujui (default) --</option>
                        <option value="pending" @selected($status === 'pending')>Menunggu</option>
                        <option value="approved" @selected($status === 'approved')>Disetujui</option>
                        <option value="rejected" @selected($status === 'rejected')>Ditolak</option>
                    </select>
                </div>
                <div class="md:col-span-5 flex flex-wrap items-center gap-2">
                    <x-primary-button><svg class="h-4 w-4 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>{{ __('Terapkan Filter') }}</x-primary-button>
                    <a href="{{ route('laporan.export', array_merge(request()->query(), ['format' => 'simba_kas_masuk'])) }}"
                        class="inline-flex items-center px-3.5 py-2 bg-emerald-700 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-emerald-800 transition ease-in-out duration-150">
                        <i class="ti ti-file-spreadsheet mr-1.5 text-sm"></i> {{ __('SIMBA Kas Masuk (.xlsx)') }}
                    </a>
                    <a href="{{ route('laporan.export', array_merge(request()->query(), ['format' => 'simba_kas_keluar'])) }}"
                        class="inline-flex items-center px-3.5 py-2 bg-amber-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-amber-700 transition ease-in-out duration-150">
                        <i class="ti ti-file-spreadsheet mr-1.5 text-sm"></i> {{ __('SIMBA Kas Keluar (.xlsx)') }}
                    </a>
                    <a href="{{ route('laporan.export', request()->query()) }}"
                        class="inline-flex items-center px-4 py-2 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition ease-in-out duration-150">
                        <svg class="h-4 w-4 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3"/></svg>
                        {{ __('Ekspor CSV') }}
                    </a>
                    @if (request()->has('dari') || request()->has('jenis_dana') || request()->has('kategori_program') || request()->has('status'))
                        <a href="{{ route('laporan.index') }}" class="text-sm text-gray-500 hover:text-gray-700 underline">Atur Ulang</a>
                    @endif
                </div>
            </form>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4">
                    <p class="text-xs font-semibold text-emerald-700 uppercase tracking-wider">Total Kas Masuk</p>
                    <p class="mt-1 text-2xl font-bold text-emerald-800">Rp {{ number_format($totalMasuk, 0, ',', '.') }}</p>
                </div>
                <div class="rounded-xl border border-amber-200 bg-amber-50 p-4">
                    <p class="text-xs font-semibold text-amber-700 uppercase tracking-wider">Total Kas Keluar</p>
                    <p class="mt-1 text-2xl font-bold text-amber-800">Rp {{ number_format($totalKeluar, 0, ',', '.') }}</p>
                </div>
                <div class="rounded-xl border {{ $saldo >= 0 ? 'border-blue-200 bg-blue-50' : 'border-red-200 bg-red-50' }} p-4">
                    <p class="text-xs font-semibold {{ $saldo >= 0 ? 'text-blue-700' : 'text-red-700' }} uppercase tracking-wider">Saldo</p>
                    <p class="mt-1 text-2xl font-bold {{ $saldo >= 0 ? 'text-blue-800' : 'text-red-800' }}">Rp {{ number_format($saldo, 0, ',', '.') }}</p>
                </div>
            </div>

            <div class="space-y-6">
                <div>
                    <h3 class="text-sm font-bold text-gray-800 uppercase tracking-wider mb-2">Rekap Penerimaan vs Penyaluran ZIS</h3>
                    <div class="overflow-x-auto border border-gray-200 rounded-lg">
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Bulan</th>
                                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">Masuk</th>
                                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">Keluar</th>
                                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">Selisih</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @forelse ($bulanan as $baris)
                                    <tr>
                                        <td class="px-4 py-2">{{ \Carbon\Carbon::createFromFormat('Y-m', $baris['bulan'])->locale('id')->translatedFormat('F Y') }}</td>
                                        <td class="px-4 py-2 text-right">Rp {{ number_format($baris['masuk'], 0, ',', '.') }}</td>
                                        <td class="px-4 py-2 text-right">Rp {{ number_format($baris['keluar'], 0, ',', '.') }}</td>
                                        <td class="px-4 py-2 text-right {{ $baris['selisih'] >= 0 ? 'text-emerald-700' : 'text-red-700' }}">Rp {{ number_format($baris['selisih'], 0, ',', '.') }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="px-4 py-4 text-center text-gray-500">Tidak ada data pada rentang ini.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <h3 class="text-sm font-bold text-gray-800 uppercase tracking-wider mb-2">Donatur Terbesar</h3>
                        <div class="overflow-x-auto border border-gray-200 rounded-lg">
                            <table class="min-w-full divide-y divide-gray-200 text-sm">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">No</th>
                                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Nama</th>
                                        <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">Total</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    @forelse ($topMuzakis as $i => $baris)
                                        <tr>
                                            <td class="px-4 py-2">{{ $i + 1 }}</td>
                                            <td class="px-4 py-2">{{ $baris->muzaki?->nama ?? 'Donatur dihapus' }}</td>
                                            <td class="px-4 py-2 text-right">Rp {{ number_format((float) $baris->total, 0, ',', '.') }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="3" class="px-4 py-4 text-center text-gray-500">Tidak ada data.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div>
                        <h3 class="text-sm font-bold text-gray-800 uppercase tracking-wider mb-2">Distribusi Mustahik per Kategori</h3>
                        <div class="overflow-x-auto border border-gray-200 rounded-lg">
                            <table class="min-w-full divide-y divide-gray-200 text-sm">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Kategori</th>
                                        <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">Jumlah</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    @forelse ($distribusiMustahik as $baris)
                                        <tr>
                                            <td class="px-4 py-2">{{ $baris->kategori instanceof \App\Enums\KategoriMustahikEnum ? $baris->kategori->label() : \App\Enums\KategoriMustahikEnum::from($baris->kategori)->label() }}</td>
                                            <td class="px-4 py-2 text-right">{{ $baris->total }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="2" class="px-4 py-4 text-center text-gray-500">Tidak ada data.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div>
                    <h3 class="text-sm font-bold text-gray-800 uppercase tracking-wider mb-2">Kinerja Program Bantuan</h3>
                    <div class="overflow-x-auto border border-gray-200 rounded-lg">
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Program</th>
                                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">Jumlah Transaksi</th>
                                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">Total</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @forelse ($performaProgram as $baris)
                                    <tr>
                                        <td class="px-4 py-2">{{ $baris->program?->nama ?? 'Program dihapus' }}</td>
                                        <td class="px-4 py-2 text-right">{{ $baris->jumlah_transaksi }}</td>
                                        <td class="px-4 py-2 text-right">Rp {{ number_format((float) $baris->total, 0, ',', '.') }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="px-4 py-4 text-center text-gray-500">Tidak ada data.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>