<x-app-layout>
    <x-slot name="title">
        {{ __('Data Permohonan') }}
    </x-slot>

    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="p-6 text-gray-900">
            <div class="flex justify-between items-center mb-4 flex-wrap gap-2">
                <form method="GET" action="{{ route('permohonans.index') }}" class="flex gap-2 flex-wrap">
                    <input type="text" name="q" placeholder="Cari nama / NIK / no. ref..." value="{{ request('q') }}"
                        class="border-gray-300 focus:border-emerald-500 focus:ring-emerald-500 rounded-md shadow-sm">
                    <select name="status"
                        class="border-gray-300 focus:border-emerald-500 focus:ring-emerald-500 rounded-md shadow-sm">
                        <option value="">Semua Status</option>
                        @foreach ($statuses as $value => $label)
                            <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <select name="sort" class="rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring focus:ring-emerald-200 focus:ring-opacity-50 text-sm">
                        <option value="created_at" @selected(($sort ?? 'created_at') === 'created_at')>Terbaru</option>
                        <option value="nama" @selected(($sort ?? '') === 'nama')>Nama</option>
                        <option value="status" @selected(($sort ?? '') === 'status')>Status</option>
                    </select>
                    <select name="dir" class="rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring focus:ring-emerald-200 focus:ring-opacity-50 text-sm" title="Urutan">
                        <option value="desc" @selected(($direction ?? 'desc') === 'desc')>Z→A</option>
                        <option value="asc" @selected(($direction ?? 'desc') === 'asc')>A→Z</option>
                    </select>
                    <x-primary-button><svg class="h-4 w-4 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>{{ __('Cari') }}</x-primary-button>
                </form>
                @if ($pendingCount > 0)
                    <span class="px-3 py-1 text-xs font-semibold rounded bg-yellow-100 text-yellow-800">
                        {{ $pendingCount }} menunggu verifikasi
                    </span>
                @endif
            </div>

            @php
                $badges = [
                    \App\Enums\StatusPermohonanEnum::PENDING_VERIFIKASI->value => ['Menunggu Verifikasi', 'bg-yellow-100 text-yellow-800'],
                    \App\Enums\StatusPermohonanEnum::VERIFIED->value => ['Terverifikasi', 'bg-blue-100 text-blue-800'],
                    \App\Enums\StatusPermohonanEnum::APPROVED->value => ['Disetujui', 'bg-emerald-100 text-emerald-800'],
                    \App\Enums\StatusPermohonanEnum::PROCESSED->value => ['Diproses', 'bg-teal-100 text-teal-800'],
                    \App\Enums\StatusPermohonanEnum::REJECTED->value => ['Ditolak', 'bg-red-100 text-red-800'],
                ];
            @endphp

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">No</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">No. Referensi</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nama</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">NIK</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Program</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Dokumen</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tanggal</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse ($permohonans as $permohonan)
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap text-gray-500">{{ $permohonans->firstItem() + $loop->index }}</td>
                                <td class="px-6 py-4 whitespace-nowrap font-mono text-xs text-gray-700">{{ $permohonan->reference_number }}</td>
                                <td class="px-6 py-4 whitespace-nowrap font-medium text-gray-900">{{ $permohonan->nama }}</td>
                                <td class="px-6 py-4 whitespace-nowrap font-mono text-sm text-gray-500">{{ $permohonan->nik }}</td>
                                <td class="px-6 py-4 whitespace-nowrap">{{ $permohonan->program?->nama ?? '-' }}</td>
                                <td class="px-6 py-4 whitespace-nowrap">{{ $permohonan->files_count }} file</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ $permohonan->created_at->format('d/m/Y H:i') }}</td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    @php [$label, $cls] = $badges[$permohonan->status->value]; @endphp
                                    <span class="px-2 py-1 text-xs font-semibold rounded {{ $cls }}">{{ $label }}</span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                    <a href="{{ route('permohonans.show', $permohonan) }}"
                                        class="inline-flex items-center text-emerald-600 hover:text-emerald-900"><svg class="h-4 w-4 mr-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0zM2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>Lihat</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-6 py-4 text-center text-gray-500">Tidak ada data permohonan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4">
                {{ $permohonans->links() }}
            </div>
        </div>
    </div>
</x-app-layout>
