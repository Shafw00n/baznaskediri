<x-app-layout>
    <x-slot name="title">
        {{ __('Data Donasi') }}
    </x-slot>

    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="p-6">
            <div class="flex justify-between items-center mb-6">
                <form method="GET" action="{{ route('donasis.index') }}" class="flex gap-2">
                    <x-text-input
                        type="text"
                        name="search"
                        placeholder="Cari donasi..."
                        :value="request('search')"
                        class="w-64"
                    />
                    <select name="sort" class="rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring focus:ring-emerald-200 focus:ring-opacity-50 text-sm">
                        <option value="created_at" @selected(($sort ?? 'created_at') === 'created_at')>Terbaru</option>
                        <option value="tanggal" @selected(($sort ?? '') === 'tanggal')>Tanggal</option>
                        <option value="jumlah" @selected(($sort ?? '') === 'jumlah')>Jumlah</option>
                        <option value="status" @selected(($sort ?? '') === 'status')>Status</option>
                    </select>
                    <select name="dir" class="rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring focus:ring-emerald-200 focus:ring-opacity-50 text-sm" title="Urutan">
                        <option value="desc" @selected(($direction ?? 'desc') === 'desc')>Z→A</option>
                        <option value="asc" @selected(($direction ?? 'desc') === 'asc')>A→Z</option>
                    </select>
                    <x-primary-button type="submit">
                        <svg class="h-4 w-4 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        {{ __('Cari') }}
                    </x-primary-button>
                </form>
                <a href="{{ route('donasis.create') }}" class="inline-flex items-center px-4 py-2 bg-emerald-700 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-emerald-800 focus:bg-emerald-800 active:bg-emerald-900 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2 transition ease-in-out duration-150">
                    <svg class="h-4 w-4 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                    {{ __('Tambah Donasi') }}
                </a>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">No</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Muzaki</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Jumlah</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Jenis Dana</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tanggal</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Metode</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Bukti</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse ($donasis as $donasi)
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ $loop->iteration }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $donasi->muzaki->nama }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">Rp {{ number_format($donasi->jumlah, 0, ',', '.') }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ $donasi->jenis_dana->label() }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ \Carbon\Carbon::parse($donasi->tanggal)->format('d/m/Y') }}</td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    @if ($donasi->status === \App\Enums\DonationStatusEnum::PENDING)
                                        <span class="px-2 py-1 text-xs font-semibold rounded bg-yellow-100 text-yellow-800">{{ $donasi->status->label() }}</span>
                                    @elseif ($donasi->status === \App\Enums\DonationStatusEnum::APPROVED)
                                        <span class="px-2 py-1 text-xs font-semibold rounded bg-emerald-100 text-emerald-800">{{ $donasi->status->label() }}</span>
                                    @else
                                        <span class="px-2 py-1 text-xs font-semibold rounded bg-red-100 text-red-800">{{ $donasi->status->label() }}</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ $donasi->metode ?? '-' }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    @if ($donasi->bukti_file)
                                        <a href="{{ \Illuminate\Support\Facades\URL::temporarySignedRoute('file.download', now()->addMinutes(60), ['path' => $donasi->bukti_file]) }}" target="_blank" class="text-emerald-600 hover:text-emerald-900 underline">Lihat</a>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium space-x-2">
                                    <a href="{{ route('donasis.show', $donasi) }}" class="inline-flex items-center text-emerald-600 hover:text-emerald-900"><svg class="h-4 w-4 mr-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0zM2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>Show</a>
                                    <a href="{{ route('donasis.edit', $donasi) }}" class="inline-flex items-center px-3 py-1.5 bg-amber-500 text-white rounded-md text-xs font-semibold hover:bg-amber-600"><svg class="h-4 w-4 mr-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>Edit</a>
                                    @can('delete', $donasi)
                                    <form method="POST" action="{{ route('donasis.destroy', $donasi) }}" class="inline" onsubmit="confirmDelete(this, 'Yakin ingin menghapus donasi #{{ $donasi->id }}?'); return false;">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="inline-flex items-center px-3 py-1.5 bg-red-600 text-white rounded-md text-xs font-semibold hover:bg-red-700"><svg class="h-4 w-4 mr-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>Hapus</button>
                                    </form>
                                    @endcan
                                    @can('verify', $donasi)
                                        @if ($donasi->status === \App\Enums\DonationStatusEnum::PENDING)
                                            <span x-data="{ open: false }" class="inline-flex items-start gap-2 align-middle">
                                                <form method="POST" action="{{ route('donasis.verify', $donasi) }}" class="inline">
                                                    @csrf
                                                    <input type="hidden" name="decision" value="{{ \App\Models\Donasi::STATUS_APPROVED }}">
                                                    <button type="submit" class="px-2 py-1 text-xs font-semibold rounded-md border border-emerald-300 text-emerald-700 hover:bg-emerald-50">Approve</button>
                                                </form>
                                                <button type="button" @click="open = !open" class="px-2 py-1 text-xs font-semibold rounded-md border border-red-300 text-red-700 hover:bg-red-50">Reject</button>
                                                <form x-show="open" x-cloak method="POST" action="{{ route('donasis.verify', $donasi) }}" class="inline-flex items-start gap-2">
                                                    @csrf
                                                    <input type="hidden" name="decision" value="{{ \App\Models\Donasi::STATUS_REJECTED }}">
                                                    <textarea name="rejection_reason" required rows="2" maxlength="1000" placeholder="Alasan penolakan wajib diisi" class="w-44 text-xs rounded-md border-red-200 border px-2 py-1"></textarea>
                                                    <button type="submit" class="px-2 py-1 text-xs font-semibold rounded-md bg-red-600 text-white hover:bg-red-700">Tolak</button>
                                                </form>
                                            </span>
                                        @elseif ($donasi->verified_by)
                                            <span class="text-xs text-gray-400">Diverifikasi {{ \Carbon\Carbon::parse($donasi->verified_at)->format('d/m/Y H:i') }}</span>
                                        @endif
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-6 py-4 text-center text-sm text-gray-500">Tidak ada data donasi.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4">
                {{ $donasis->links() }}
            </div>
        </div>
    </div>
</x-app-layout>
