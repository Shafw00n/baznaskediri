<x-app-layout>
    <x-slot name="title">
        {{ __('Data Penyaluran') }}
    </x-slot>

    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="p-6 text-gray-900">
            <div class="flex justify-between items-center mb-4">
                <form method="GET" action="{{ route('penyalurans.index') }}" class="flex gap-2">
                    <x-text-input name="search" placeholder="Cari mustahik..." :value="request('search')" />
                    <select name="sort" class="rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring focus:ring-emerald-200 focus:ring-opacity-50 text-sm">
                        <option value="created_at" @selected(($sort ?? 'created_at') === 'created_at')>Terbaru</option>
                        <option value="tanggal" @selected(($sort ?? '') === 'tanggal')>Tanggal</option>
                        <option value="jumlah" @selected(($sort ?? '') === 'jumlah')>Jumlah</option>
                        <option value="jenis_bantuan" @selected(($sort ?? '') === 'jenis_bantuan')>Jenis Bantuan</option>
                    </select>
                    <select name="dir" class="rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring focus:ring-emerald-200 focus:ring-opacity-50 text-sm" title="Urutan">
                        <option value="desc" @selected(($direction ?? 'desc') === 'desc')>Z→A</option>
                        <option value="asc" @selected(($direction ?? 'desc') === 'asc')>A→Z</option>
                    </select>
                    <x-primary-button type="submit"><svg class="h-4 w-4 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>{{ __('Cari') }}</x-primary-button>
                </form>
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('penyalurans.export', array_merge(request()->query(), ['format' => 'simba'])) }}"
                        class="inline-flex items-center px-3.5 py-2 bg-[#28a745] hover:bg-[#218838] text-white text-xs font-semibold rounded-md shadow-sm transition-colors">
                        <i class="ti ti-file-spreadsheet mr-1.5 text-sm"></i> Export SIMBA (.xlsx)
                    </a>
                    <a href="{{ route('penyalurans.export', array_merge(request()->query(), ['format' => 'csv'])) }}"
                        class="inline-flex items-center px-3 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded-md shadow-sm transition-colors">
                        CSV
                    </a>
                    @can('create', \App\Models\Penyaluran::class)
                        <a href="{{ route('penyalurans.migrate') }}"
                            class="inline-flex items-center px-3.5 py-2 bg-sky-600 hover:bg-sky-700 text-white text-xs font-semibold rounded-md shadow-sm transition-colors">
                            <i class="ti ti-file-import mr-1.5 text-sm"></i> Import Excel
                        </a>
                        <a href="{{ route('penyalurans.create') }}" class="inline-flex items-center px-4 py-2 bg-emerald-700 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-emerald-800 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2 transition ease-in-out duration-150">
                            <svg class="h-4 w-4 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                            {{ __('Tambah Penyaluran') }}
                        </a>
                    @endcan
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left border-collapse">
                    <thead class="bg-gray-50">
                        <tr class="border-b border-gray-200">
                            <th class="px-3 py-3 font-medium text-gray-900">No</th>
                            <th class="px-3 py-3 font-medium text-gray-900">Tanggal</th>
                            <th class="px-3 py-3 font-medium text-gray-900">No Transaksi</th>
                            <th class="px-3 py-3 font-medium text-gray-900">Mustahik</th>
                            <th class="px-3 py-3 font-medium text-gray-900">NRM</th>
                            <th class="px-3 py-3 font-medium text-gray-900">Program</th>
                            <th class="px-3 py-3 font-medium text-gray-900">Jumlah</th>
                            <th class="px-3 py-3 font-medium text-gray-900">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($penyalurans as $penyaluran)
                            <tr class="border-b border-gray-100 hover:bg-gray-50">
                                <td class="px-3 py-3 text-gray-500">{{ $loop->iteration }}</td>
                                <td class="px-3 py-3 whitespace-nowrap">{{ $penyaluran->tanggal->format('d/m/Y') }}</td>
                                <td class="px-3 py-3 whitespace-nowrap font-mono text-emerald-700 font-semibold">
                                    {{ $penyaluran->tanggal->format('d/m/y') }}/kk/1/{{ str_pad($penyaluran->id, 7, '0', STR_PAD_LEFT) }}
                                </td>
                                <td class="px-3 py-3 whitespace-nowrap font-bold text-gray-900">
                                    <a href="{{ route('mustahiks.show', $penyaluran->mustahik) }}" class="text-emerald-700 hover:underline">
                                        {{ $penyaluran->mustahik->nama }}
                                    </a>
                                </td>
                                <td class="px-3 py-3 whitespace-nowrap font-mono text-gray-600 text-xs">
                                    {{ $penyaluran->mustahik->nrm ?? '-' }}
                                </td>
                                <td class="px-3 py-3 text-xs text-gray-700">
                                    {{ $penyaluran->program?->nama ?? $penyaluran->kategori_program ?? $penyaluran->jenis_bantuan }}
                                </td>
                                <td class="px-3 py-3 whitespace-nowrap font-black text-gray-900">
                                    Rp {{ number_format($penyaluran->jumlah, 0, ',', '.') }}
                                </td>
                                <td class="px-4 py-3 flex gap-1">
                                    <a href="{{ route('penyalurans.show', $penyaluran) }}" class="inline-flex items-center px-3 py-1 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition ease-in-out duration-150"><svg class="h-4 w-4 mr-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0zM2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>{{ __('Detail') }}</a>
                                    <a href="{{ route('penyalurans.edit', $penyaluran) }}" class="inline-flex items-center px-3 py-1 bg-yellow-500 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-yellow-400 focus:outline-none focus:ring-2 focus:ring-yellow-500 focus:ring-offset-2 transition ease-in-out duration-150"><svg class="h-4 w-4 mr-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>{{ __('Edit') }}</a>
                                    @can('delete', $penyaluran)
                                    <form method="POST" action="{{ route('penyalurans.destroy', $penyaluran) }}" onsubmit="confirmDelete(this, 'Yakin ingin menghapus penyaluran #{{ $penyaluran->id }}?'); return false;">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="inline-flex items-center px-3 py-1 bg-red-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-red-500 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2 transition ease-in-out duration-150"><svg class="h-4 w-4 mr-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>{{ __('Hapus') }}</button>
                                    </form>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-6 text-center text-gray-500">Belum ada data penyaluran.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4">
                {{ $penyalurans->links() }}
            </div>
        </div>
    </div>
</x-app-layout>
