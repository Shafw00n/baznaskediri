<x-app-layout>
    <x-slot name="title">
        {{ __('Data Mustahik') }}
    </x-slot>

    @if (session('success'))
        <div class="mb-4 px-4 py-3 bg-emerald-100 border border-emerald-400 text-emerald-700 rounded">
            {{ session('success') }}
        </div>
    @endif

    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="p-6 text-gray-900">
            <div class="flex justify-between items-center mb-4">
                <form method="GET" action="{{ route('mustahiks.index') }}" class="flex gap-2">
                    <input type="text" name="search" placeholder="Cari mustahik..." value="{{ request('search') }}"
                        class="border-gray-300 focus:border-emerald-500 focus:ring-emerald-500 rounded-md shadow-sm">
                    <x-primary-button>{{ __('Cari') }}</x-primary-button>
                </form>
                <a href="{{ route('mustahiks.create') }}"
                    class="inline-flex items-center px-4 py-2 bg-emerald-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-emerald-500 focus:bg-emerald-500 active:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2 transition ease-in-out duration-150">
                    {{ __('Tambah Mustahik') }}
                </a>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">No</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nama</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Alamat</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Kontak</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Kategori</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse ($mustahiks as $mustahik)
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap">{{ $loop->iteration }}</td>
                                <td class="px-6 py-4 whitespace-nowrap">{{ $mustahik->nama }}</td>
                                <td class="px-6 py-4 whitespace-nowrap">{{ $mustahik->alamat }}</td>
                                <td class="px-6 py-4 whitespace-nowrap">{{ $mustahik->kontak }}</td>
                                <td class="px-6 py-4 whitespace-nowrap">{{ $mustahik->kategori }}</td>
                                <td class="px-6 py-4 whitespace-nowrap">{{ $mustahik->status }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium flex gap-1">
                                    <a href="{{ route('mustahiks.show', $mustahik) }}"
                                        class="text-emerald-600 hover:text-emerald-900">Lihat</a>
                                    <a href="{{ route('mustahiks.edit', $mustahik) }}"
                                        class="text-amber-600 hover:text-amber-900">Edit</a>
                                    <form method="POST" action="{{ route('mustahiks.destroy', $mustahik) }}" class="inline"
                                        onsubmit="return confirm('Yakin ingin menghapus?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-red-600 hover:text-red-900">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-4 text-center text-gray-500">Tidak ada data mustahik.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4">
                {{ $mustahiks->links() }}
            </div>
        </div>
    </div>
</x-app-layout>
