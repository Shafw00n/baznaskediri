<x-app-layout>
    <x-slot name="title">
        {{ __('Verifikasi Batch Kas Masuk') }}
    </x-slot>

    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="p-6 text-gray-900">
            <div class="flex justify-between items-center mb-4 flex-wrap gap-2">
                <form method="GET" action="{{ route('admin.kas-masuk-batch.index') }}" class="flex gap-2 flex-wrap">
                    <input type="text" name="q" placeholder="Cari file / UPZ..." value="{{ request('q') }}"
                        class="border-gray-300 focus:border-emerald-500 focus:ring-emerald-500 rounded-md shadow-sm">
                    <select name="status"
                        class="border-gray-300 focus:border-emerald-500 focus:ring-emerald-500 rounded-md shadow-sm">
                        <option value="">Semua Status</option>
                        @php
                            $statusOptions = [
                                \App\Models\DonasiBatch::STATUS_PENDING => 'Menunggu',
                                \App\Models\DonasiBatch::STATUS_PARTIAL => 'Sebagian',
                                \App\Models\DonasiBatch::STATUS_APPROVED => 'Disetujui',
                                \App\Models\DonasiBatch::STATUS_REJECTED => 'Ditolak',
                            ];
                        @endphp
                        @foreach ($statusOptions as $value => $label)
                            <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <x-primary-button><svg class="h-4 w-4 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>{{ __('Cari') }}</x-primary-button>
                </form>
                <span class="text-xs text-gray-500">Batch input massal UPZ &amp; import penghimpunan Admin.</span>
            </div>

            @php
                $badges = [
                    \App\Models\DonasiBatch::STATUS_PENDING => ['Menunggu', 'bg-yellow-100 text-yellow-800'],
                    \App\Models\DonasiBatch::STATUS_PARTIAL => ['Sebagian', 'bg-blue-100 text-blue-800'],
                    \App\Models\DonasiBatch::STATUS_APPROVED => ['Disetujui', 'bg-emerald-100 text-emerald-800'],
                    \App\Models\DonasiBatch::STATUS_REJECTED => ['Ditolak', 'bg-red-100 text-red-800'],
                ];
            @endphp

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">No</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Waktu Upload</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">File</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">UPZ</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Pengunggah</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Progres</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Total Nominal</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse ($batches as $batch)
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap text-gray-500">{{ $batches->firstItem() + $loop->index }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ $batch->created_at->format('d/m/Y H:i') }}</td>
                                <td class="px-6 py-4 text-sm font-medium text-gray-900 max-w-[220px] truncate">{{ $batch->file_name }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    @if ($batch->muzakiUpz)
                                        {{ $batch->muzakiUpz->nama }}
                                    @else
                                        <span class="px-2 py-0.5 text-[11px] font-semibold rounded bg-sky-100 text-sky-800">Import Admin</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ $batch->uploader?->name ?? '-' }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-mono text-gray-600">
                                    {{ $batch->approved_count + $batch->rejected_count }}/{{ $batch->total_transactions }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-bold text-gray-900">
                                    Rp {{ number_format((float) $batch->total_amount, 0, ',', '.') }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    @php [$label, $cls] = $badges[$batch->status] ?? [$batch->status, 'bg-gray-100 text-gray-600']; @endphp
                                    <span class="px-2 py-1 text-xs font-semibold rounded {{ $cls }}">{{ $label }}</span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                    <a href="{{ route('admin.kas-masuk-batch.show', $batch) }}"
                                        class="inline-flex items-center text-emerald-600 hover:text-emerald-900"><svg class="h-4 w-4 mr-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0zM2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>Periksa</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-6 py-4 text-center text-gray-500">Belum ada batch input massal.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4">
                {{ $batches->links() }}
            </div>
        </div>
    </div>
</x-app-layout>
