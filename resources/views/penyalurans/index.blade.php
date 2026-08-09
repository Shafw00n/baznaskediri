<x-app-layout>
    <x-slot name="title">
        {{ __('Data Penyaluran') }}
    </x-slot>

    @if (session('success'))
        <div class="mb-4 px-4 py-3 bg-emerald-50 border border-emerald-200 text-emerald-700 rounded">
            {{ session('success') }}
        </div>
    @endif

    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="p-6 text-gray-900">
            <div class="flex justify-between items-center mb-4">
                <form method="GET" action="{{ route('penyalurans.index') }}" class="flex gap-2">
                    <x-text-input name="search" placeholder="Cari mustahik..." :value="request('search')" />
                    <x-primary-button type="submit">{{ __('Cari') }}</x-primary-button>
                </form>
                <a href="{{ route('penyalurans.create') }}" class="inline-flex items-center px-4 py-2 bg-emerald-700 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-emerald-800 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2 transition ease-in-out duration-150">
                    {{ __('Tambah Penyaluran') }}
                </a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left border-collapse">
                    <thead>
                        <tr class="border-b border-gray-200">
                            <th class="px-4 py-3 font-medium text-gray-900">No</th>
                            <th class="px-4 py-3 font-medium text-gray-900">Mustahik</th>
                            <th class="px-4 py-3 font-medium text-gray-900">Jumlah</th>
                            <th class="px-4 py-3 font-medium text-gray-900">Jenis Bantuan</th>
                            <th class="px-4 py-3 font-medium text-gray-900">Tanggal</th>
                            <th class="px-4 py-3 font-medium text-gray-900">Bukti</th>
                            <th class="px-4 py-3 font-medium text-gray-900">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($penyalurans as $penyaluran)
                            <tr class="border-b border-gray-100 hover:bg-gray-50">
                                <td class="px-4 py-3">{{ $loop->iteration }}</td>
                                <td class="px-4 py-3">{{ $penyaluran->mustahik->nama }}</td>
                                <td class="px-4 py-3">Rp {{ number_format($penyaluran->jumlah, 0, ',', '.') }}</td>
                                <td class="px-4 py-3">{{ $penyaluran->jenis_bantuan }}</td>
                                <td class="px-4 py-3">{{ $penyaluran->tanggal->format('d/m/Y') }}</td>
                                <td class="px-4 py-3">
                                    @if ($penyaluran->bukti_file)
                                        <a href="{{ asset('storage/' . $penyaluran->bukti_file) }}" target="_blank" class="text-emerald-600 hover:text-emerald-900 underline">Lihat</a>
                                    @else
                                        <span class="text-gray-400">-</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 flex gap-1">
                                    <a href="{{ route('penyalurans.show', $penyaluran) }}" class="inline-flex items-center px-3 py-1 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition ease-in-out duration-150">
                                        {{ __('Detail') }}
                                    </a>
                                    <a href="{{ route('penyalurans.edit', $penyaluran) }}" class="inline-flex items-center px-3 py-1 bg-yellow-500 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-yellow-400 focus:outline-none focus:ring-2 focus:ring-yellow-500 focus:ring-offset-2 transition ease-in-out duration-150">
                                        {{ __('Edit') }}
                                    </a>
                                    <form method="POST" action="{{ route('penyalurans.destroy', $penyaluran) }}" onsubmit="return confirm('Yakin ingin menghapus?')">
                                        @csrf
                                        @method('DELETE')
                                        <x-danger-button type="submit">{{ __('Hapus') }}</x-danger-button>
                                    </form>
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
