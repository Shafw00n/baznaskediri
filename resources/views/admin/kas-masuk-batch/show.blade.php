<x-app-layout>
    <x-slot name="title">
        {{ __('Batch Kas Masuk') }} — {{ $batch->file_name }}
    </x-slot>

    @php
        $batchBadges = [
            \App\Models\DonasiBatch::STATUS_PENDING => ['Menunggu Verifikasi', 'bg-yellow-100 text-yellow-800'],
            \App\Models\DonasiBatch::STATUS_PARTIAL => ['Sebagian Terverifikasi', 'bg-blue-100 text-blue-800'],
            \App\Models\DonasiBatch::STATUS_APPROVED => ['Disetujui', 'bg-emerald-100 text-emerald-800'],
            \App\Models\DonasiBatch::STATUS_REJECTED => ['Ditolak', 'bg-red-100 text-red-800'],
        ];
        [$batchLabel, $batchCls] = $batchBadges[$batch->status] ?? [$batch->status, 'bg-gray-100 text-gray-600'];

        $donasiBadges = [
            \App\Enums\DonationStatusEnum::PENDING->value => ['Menunggu', 'bg-yellow-100 text-yellow-800'],
            \App\Enums\DonationStatusEnum::APPROVED->value => ['Disetujui', 'bg-emerald-100 text-emerald-800'],
            \App\Enums\DonationStatusEnum::REJECTED->value => ['Ditolak', 'bg-red-100 text-red-800'],
        ];

        $hasPending = $pendingDonasis->isNotEmpty();
        $pendingTotals = $pendingDonasis->mapWithKeys(fn ($d) => [(string) $d->id => (float) $d->jumlah]);
        $defaultSelection = $pendingDonasis->mapWithKeys(fn ($d) => [(string) $d->id => true]);
    @endphp

    <div class="space-y-6">
        {{-- Info batch --}}
        <div class="bg-white rounded-xl shadow-sm border border-gray-200">
            <div class="p-6">
                <div class="flex justify-between items-start mb-4 flex-wrap gap-3">
                    <div>
                        <h2 class="text-lg font-semibold text-gray-900">{{ $batch->file_name }}</h2>
                        <p class="text-sm text-gray-500">Diunggah {{ $batch->created_at->format('d/m/Y H:i') }} oleh {{ $batch->uploader?->name ?? '-' }}</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <a href="{{ route('admin.kas-masuk-batch.index') }}">
                            <x-secondary-button type="button">{{ __('Kembali') }}</x-secondary-button>
                        </a>
                        <span class="px-2 py-1 text-xs font-semibold rounded {{ $batchCls }}">{{ $batchLabel }}</span>
                    </div>
                </div>

                <div class="grid md:grid-cols-4 gap-4 text-sm">
                    <div class="rounded-lg border border-gray-200 p-3">
                        <span class="block text-xs text-gray-500">UPZ</span>
                        <span class="font-semibold text-gray-900">{{ $batch->muzakiUpz?->nama ?? '-' }}</span>
                        <span class="block font-mono text-xs text-gray-400">{{ $batch->muzakiUpz?->npwz }}</span>
                    </div>
                    <div class="rounded-lg border border-gray-200 p-3">
                        <span class="block text-xs text-gray-500">Baris File / Transaksi</span>
                        <span class="font-semibold text-gray-900">{{ $batch->total_rows }} baris &bull; {{ $batch->total_transactions }} transaksi</span>
                    </div>
                    <div class="rounded-lg border border-gray-200 p-3">
                        <span class="block text-xs text-gray-500">Total Nominal</span>
                        <span class="font-bold text-gray-900">Rp {{ number_format((float) $batch->total_amount, 0, ',', '.') }}</span>
                    </div>
                    <div class="rounded-lg border border-gray-200 p-3">
                        <span class="block text-xs text-gray-500">File Asli</span>
                        <a href="{{ \Illuminate\Support\Facades\URL::temporarySignedRoute('file.download', now()->addMinutes(60), ['path' => $batch->file_path]) }}"
                            class="text-emerald-600 hover:text-emerald-900 underline font-semibold">Download berkas</a>
                    </div>
                </div>

                @if ($batch->catatan)
                    <p class="mt-4 text-sm text-gray-500"><span class="font-medium text-gray-900">Catatan UPZ:</span> {{ $batch->catatan }}</p>
                @endif
            </div>
        </div>

        {{-- Checklist verifikasi --}}
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden"
             x-data='{
                 totals: @js($pendingTotals),
                 selection: @js($defaultSelection),
                 get count() { return Object.values(this.selection).filter(Boolean).length },
                 get sum() { return Object.entries(this.selection).filter(([k, v]) => v).reduce((s, [k]) => s + (this.totals[k] ?? 0), 0) },
                 selectAll(checked) { Object.keys(this.totals).forEach(k => this.selection[k] = checked) }
             }'>
            <form method="POST" action="{{ route('admin.kas-masuk-batch.verify', $batch) }}">
                @csrf

                <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between flex-wrap gap-3">
                    <div>
                        <h3 class="text-base font-bold text-gray-900">Checklist Transaksi</h3>
                        <p class="text-xs text-gray-500">Centang baris yang valid, lalu verifikasi sekaligus.</p>
                    </div>
                    @if ($hasPending)
                        <div class="text-xs font-bold text-gray-600">
                            Terpilih: <span class="text-emerald-700" x-text="count"></span> baris
                            &bull; Rp <span class="text-emerald-700" x-text="sum.toLocaleString('id-ID')"></span>
                        </div>
                    @endif
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                @if ($hasPending)
                                    <th class="px-4 py-3 text-center w-10">
                                        <input type="checkbox" checked @change="selectAll($event.target.checked)"
                                            class="rounded border-gray-300 text-emerald-600 focus:ring-emerald-500">
                                    </th>
                                @endif
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">No</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Muzaki</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Jenis Dana</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tanggal</th>
                                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Jumlah</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Keterangan</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @forelse ($batch->donasis as $i => $donasi)
                                @php $isPending = $donasi->status === \App\Enums\DonationStatusEnum::PENDING; @endphp
                                <tr class="{{ $isPending ? '' : 'bg-gray-50/60' }}">
                                    @if ($hasPending)
                                        <td class="px-4 py-3 text-center">
                                            @if ($isPending)
                                                <input type="checkbox" name="selected[]" value="{{ $donasi->id }}"
                                                    x-model="selection['{{ $donasi->id }}']"
                                                    class="rounded border-gray-300 text-emerald-600 focus:ring-emerald-500">
                                            @else
                                                <span class="text-gray-300">&mdash;</span>
                                            @endif
                                        </td>
                                    @endif
                                    <td class="px-4 py-3 text-gray-500">{{ $i + 1 }}</td>
                                    <td class="px-4 py-3">
                                        <span class="font-semibold text-gray-900">{{ $donasi->muzaki?->nama ?? '-' }}</span>
                                        <span class="block font-mono text-xs text-gray-400">{{ $donasi->muzaki?->npwz }}</span>
                                    </td>
                                    <td class="px-4 py-3 text-gray-700">{{ $donasi->jenis_dana?->label() ?? '-' }}</td>
                                    <td class="px-4 py-3 text-gray-500">
                                        {{ $donasi->tanggal?->format('d/m/Y') ?? '-' }}
                                        @if ($donasi->periode)
                                            <span class="block text-xs text-gray-400">Periode: {{ $donasi->periode }}</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right font-bold text-gray-900">Rp {{ number_format((float) $donasi->jumlah, 0, ',', '.') }}</td>
                                    <td class="px-4 py-3 text-gray-500 max-w-[240px]">{{ $donasi->catatan ?? '-' }}</td>
                                    <td class="px-4 py-3">
                                        @php [$dLabel, $dCls] = $donasiBadges[$donasi->status->value] ?? [$donasi->status->value, 'bg-gray-100 text-gray-600']; @endphp
                                        <span class="px-2 py-1 text-xs font-semibold rounded {{ $dCls }}">{{ $dLabel }}</span>
                                        @if ($donasi->status === \App\Enums\DonationStatusEnum::REJECTED && $donasi->rejection_reason)
                                            <span class="block mt-1 text-xs text-red-600">{{ $donasi->rejection_reason }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ $hasPending ? 8 : 7 }}" class="px-6 py-4 text-center text-gray-500">Tidak ada transaksi pada batch ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($hasPending)
                    <div class="px-6 py-4 bg-gray-50 border-t border-gray-200 flex items-end justify-between flex-wrap gap-3">
                        <div class="flex-1 min-w-[260px] max-w-xl">
                            <label class="block text-xs font-semibold text-gray-700 mb-1">
                                Alasan Penolakan <span class="text-gray-400">(wajib saat menolak)</span>
                            </label>
                            <textarea name="rejection_reason" rows="2" maxlength="1000" placeholder="Tuliskan alasan penolakan..."
                                class="w-full text-sm rounded-lg border-gray-300 focus:border-red-500 focus:ring-red-500">{{ old('rejection_reason') }}</textarea>
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="submit" name="decision" value="approved" :disabled="count === 0"
                                class="py-2.5 px-4 bg-emerald-600 hover:bg-emerald-700 disabled:opacity-40 disabled:cursor-not-allowed text-white font-bold text-xs rounded-lg shadow-sm transition-all flex items-center gap-2">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                Verifikasi Terpilih
                            </button>
                            <button type="submit" name="decision" value="rejected" :disabled="count === 0"
                                class="py-2.5 px-4 bg-red-600 hover:bg-red-700 disabled:opacity-40 disabled:cursor-not-allowed text-white font-bold text-xs rounded-lg shadow-sm transition-all flex items-center gap-2">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                Tolak Terpilih
                            </button>
                        </div>
                    </div>
                @else
                    <div class="px-6 py-4 bg-emerald-50 border-t border-emerald-100 text-sm font-semibold text-emerald-800">
                        Semua transaksi pada batch ini sudah diproses.
                    </div>
                @endif
            </form>
        </div>
    </div>
</x-app-layout>
