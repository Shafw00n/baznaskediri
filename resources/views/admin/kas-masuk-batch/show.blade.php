<x-app-layout>
    <x-slot name="title">
        {{ __('Batch Kas Masuk') }} ({{ $batch->file_name }})
    </x-slot>

    @php
        $user = Auth::user();
        $canViewMuzakis = $user?->hasPermission(\App\Enums\PermissionEnum::VIEW_MUZAKIS) ?? false;

        $batchBadges = [
            \App\Models\DonasiBatch::STATUS_PENDING => ['Menunggu Verifikasi', 'bg-amber-100 text-amber-800'],
            \App\Models\DonasiBatch::STATUS_PARTIAL => ['Sebagian Terverifikasi', 'bg-sky-100 text-sky-800'],
            \App\Models\DonasiBatch::STATUS_APPROVED => ['Disetujui', 'bg-emerald-100 text-emerald-800'],
            \App\Models\DonasiBatch::STATUS_REJECTED => ['Ditolak', 'bg-rose-100 text-rose-800'],
        ];
        [$batchLabel, $batchCls] = $batchBadges[$batch->status] ?? [$batch->status, 'bg-gray-100 text-gray-600'];

        $donasiBadges = [
            \App\Enums\DonationStatusEnum::PENDING->value => ['Menunggu', 'bg-amber-100 text-amber-800'],
            \App\Enums\DonationStatusEnum::APPROVED->value => ['Disetujui', 'bg-emerald-100 text-emerald-800'],
            \App\Enums\DonationStatusEnum::REJECTED->value => ['Ditolak', 'bg-rose-100 text-rose-800'],
        ];

        $hasPending = $pendingDonasis->isNotEmpty();
        $pendingTotals = $pendingDonasis->mapWithKeys(fn ($d) => [(string) $d->id => (float) $d->jumlah]);
        $defaultSelection = $pendingDonasis->mapWithKeys(fn ($d) => [(string) $d->id => true]);
    @endphp

    <div class="space-y-6 p-4 sm:p-6">
        {{-- Info batch --}}
        <div class="bg-white dark:bg-neutral-900 rounded-2xl shadow-sm border border-slate-200 dark:border-neutral-800">
            <div class="p-6">
                <div class="flex justify-between items-start mb-4 flex-wrap gap-3">
                    <div>
                        <h1 class="text-lg font-bold text-slate-900 dark:text-neutral-100">{{ $batch->file_name }}</h1>
                        <p class="text-xs text-slate-500 dark:text-neutral-400 mt-0.5">
                            Diunggah {{ $batch->created_at->format('d/m/Y H:i') }} oleh {{ $batch->uploader?->name ?? '-' }}
                        </p>
                    </div>
                    <div class="flex items-center gap-2">
                        <a href="{{ route('admin.kas-masuk-batch.index') }}">
                            <x-secondary-button type="button">{{ __('Kembali') }}</x-secondary-button>
                        </a>
                        <span class="px-2.5 py-1 text-xs font-semibold rounded-full {{ $batchCls }}">{{ $batchLabel }}</span>
                    </div>
                </div>

                <div class="grid md:grid-cols-4 gap-4 text-sm">
                    <div class="rounded-xl border border-slate-200 dark:border-neutral-700 p-3.5">
                        <span class="block text-[11px] font-semibold uppercase tracking-wide text-slate-400">Asal Batch / UPZ</span>
                        @if ($batch->muzakiUpz)
                            <span class="font-semibold text-slate-900 dark:text-neutral-100 block mt-0.5">
                                @if ($canViewMuzakis)
                                    <a href="{{ route('muzakis.show', $batch->muzakiUpz) }}" class="text-emerald-700 hover:underline">
                                        {{ $batch->muzakiUpz->lembaga_instansi ?: $batch->muzakiUpz->nama }}
                                    </a>
                                @else
                                    {{ $batch->muzakiUpz->lembaga_instansi ?: $batch->muzakiUpz->nama }}
                                @endif
                            </span>
                            @if ($batch->muzakiUpz->lembaga_instansi && $batch->muzakiUpz->lembaga_instansi !== $batch->muzakiUpz->nama)
                                <span class="block text-xs text-slate-500">Perwakilan: {{ $batch->muzakiUpz->nama }}</span>
                            @endif
                            <span class="block font-mono text-[11px] text-slate-400 mt-0.5">NPWZ {{ $batch->muzakiUpz->npwz ?? '-' }}</span>
                        @else
                            <span class="font-semibold text-sky-700 block mt-0.5">Import Admin BAZNAS</span>
                        @endif
                    </div>

                    <div class="rounded-xl border border-slate-200 dark:border-neutral-700 p-3.5">
                        <span class="block text-[11px] font-semibold uppercase tracking-wide text-slate-400">Progres Transaksi</span>
                        <span class="font-semibold text-slate-900 dark:text-neutral-100 block mt-0.5">
                            {{ $batch->total_rows }} baris, {{ $batch->total_transactions }} transaksi
                        </span>
                        <span class="block text-xs text-slate-500 mt-0.5">
                            {{ $batchStats['approved_count'] }} disetujui, {{ $batchStats['pending_count'] }} menunggu@if ($batchStats['rejected_count'] > 0), {{ $batchStats['rejected_count'] }} ditolak@endif
                        </span>
                    </div>

                    <div class="rounded-xl border border-slate-200 dark:border-neutral-700 p-3.5">
                        <span class="block text-[11px] font-semibold uppercase tracking-wide text-slate-400">Total Nominal</span>
                        <span class="font-bold text-slate-900 dark:text-neutral-100 block mt-0.5 tabular-nums">
                            Rp {{ number_format((float) $batch->total_amount, 0, ',', '.') }}
                        </span>
                        @if ($batchStats['approved_amount'] > 0)
                            <span class="block text-xs text-emerald-700 mt-0.5">
                                Disetujui: Rp {{ number_format($batchStats['approved_amount'], 0, ',', '.') }}
                            </span>
                        @endif
                    </div>

                    <div class="rounded-xl border border-slate-200 dark:border-neutral-700 p-3.5">
                        <span class="block text-[11px] font-semibold uppercase tracking-wide text-slate-400">File Asli</span>
                        <a href="{{ \Illuminate\Support\Facades\URL::temporarySignedRoute('file.download', now()->addMinutes(60), ['path' => $batch->file_path]) }}"
                            class="inline-block mt-1 text-emerald-600 hover:text-emerald-900 underline font-semibold text-xs">
                            Download berkas Excel
                        </a>
                    </div>
                </div>

                @if ($batch->catatan)
                    <div class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50/70 px-4 py-3 text-xs text-emerald-900">
                        <span class="font-bold">Catatan UPZ:</span> {{ $batch->catatan }}
                    </div>
                @endif
            </div>
        </div>

        {{-- Checklist verifikasi --}}
        <div class="bg-white dark:bg-neutral-900 rounded-2xl shadow-sm border border-slate-200 dark:border-neutral-800 overflow-hidden"
             x-data='{
                 totals: @js($pendingTotals),
                 selection: @js($defaultSelection),
                 get count() { return Object.values(this.selection).filter(Boolean).length },
                 get sum() { return Object.entries(this.selection).filter(([k, v]) => v).reduce((s, [k]) => s + (this.totals[k] ?? 0), 0) },
                 selectAll(checked) { Object.keys(this.totals).forEach(k => this.selection[k] = checked) }
             }'>
            <form method="POST" action="{{ route('admin.kas-masuk-batch.verify', $batch) }}">
                @csrf
                <input type="hidden" name="selected_json" :value="JSON.stringify(Object.keys(selection).filter(k => selection[k]))">

                <div class="px-6 py-4 border-b border-slate-100 dark:border-neutral-800 flex items-center justify-between flex-wrap gap-3">
                    <div>
                        <h3 class="text-base font-bold text-slate-900 dark:text-neutral-100">Checklist Transaksi Anggota / Muzaki</h3>
                        <p class="text-xs text-slate-500 dark:text-neutral-400">Centang baris yang valid, lalu setujui atau tolak sekaligus.</p>
                    </div>
                    @if ($hasPending)
                        <div class="text-xs font-bold text-slate-600 dark:text-neutral-300">
                            Terpilih: <span class="text-emerald-700" x-text="count"></span> baris,
                            Rp <span class="text-emerald-700" x-text="sum.toLocaleString('id-ID')"></span>
                        </div>
                    @endif
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 dark:divide-neutral-700 text-xs">
                        <thead class="bg-slate-50 dark:bg-neutral-800 text-[11px] uppercase tracking-wider text-slate-500 dark:text-neutral-400">
                            <tr>
                                @if ($hasPending)
                                    <th class="px-4 py-3 text-center w-10">
                                        <input type="checkbox" checked @change="selectAll($event.target.checked)"
                                            class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                                    </th>
                                @endif
                                <th class="px-4 py-3 text-left font-semibold">No</th>
                                <th class="px-4 py-3 text-left font-semibold">Muzaki / Pegawai</th>
                                <th class="px-4 py-3 text-left font-semibold">Jenis Dana</th>
                                <th class="px-4 py-3 text-left font-semibold">Tanggal</th>
                                <th class="px-4 py-3 text-right font-semibold">Jumlah</th>
                                <th class="px-4 py-3 text-left font-semibold">Keterangan</th>
                                <th class="px-4 py-3 text-left font-semibold">Status</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white dark:bg-neutral-900 divide-y divide-slate-100 dark:divide-neutral-800">
                            @forelse ($batch->donasis as $i => $donasi)
                                @php $isPending = $donasi->status === \App\Enums\DonationStatusEnum::PENDING; @endphp
                                <tr class="{{ $isPending ? '' : 'bg-slate-50/60 dark:bg-neutral-800/30' }}">
                                    @if ($hasPending)
                                        <td class="px-4 py-3 text-center">
                                            @if ($isPending)
                                                <input type="checkbox" value="{{ $donasi->id }}"
                                                    x-model="selection['{{ $donasi->id }}']"
                                                    class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                                            @else
                                                <span class="text-slate-400">Selesai</span>
                                            @endif
                                        </td>
                                    @endif
                                    <td class="px-4 py-3 text-slate-500">{{ $i + 1 }}</td>
                                    <td class="px-4 py-3">
                                        @if ($donasi->muzaki && $canViewMuzakis)
                                            <a href="{{ route('muzakis.show', $donasi->muzaki) }}" class="font-semibold text-emerald-700 hover:underline">
                                                {{ $donasi->muzaki->nama }}
                                            </a>
                                        @else
                                            <span class="font-semibold text-slate-900 dark:text-neutral-100">{{ $donasi->muzaki?->nama ?? '-' }}</span>
                                        @endif
                                        <span class="block font-mono text-[11px] text-slate-500">{{ $donasi->muzaki?->npwz ?? '-' }}</span>
                                        @if ($donasi->muzaki?->lembaga_instansi || $donasi->muzaki?->no_hp)
                                            <span class="block text-[10px] text-slate-400">
                                                {{ collect([$donasi->muzaki?->lembaga_instansi, $donasi->muzaki?->no_hp])->filter()->implode(', ') }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-slate-700 dark:text-neutral-200">{{ $donasi->jenis_dana?->label() ?? '-' }}</td>
                                    <td class="px-4 py-3 text-slate-500 whitespace-nowrap">
                                        {{ $donasi->tanggal?->format('d/m/Y') ?? '-' }}
                                        @if ($donasi->periode)
                                            <span class="block text-[10px] text-slate-400">Periode: {{ $donasi->periode }}</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right font-bold text-slate-900 dark:text-neutral-100 tabular-nums whitespace-nowrap">
                                        Rp {{ number_format((float) $donasi->jumlah, 0, ',', '.') }}
                                    </td>
                                    <td class="px-4 py-3 text-slate-500 max-w-[240px]">{{ $donasi->catatan ?? '-' }}</td>
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        @php [$dLabel, $dCls] = $donasiBadges[$donasi->status->value] ?? [$donasi->status->value, 'bg-slate-100 text-slate-600']; @endphp
                                        <span class="px-2 py-0.5 text-[11px] font-semibold rounded-full {{ $dCls }}">{{ $dLabel }}</span>
                                        @if ($donasi->status === \App\Enums\DonationStatusEnum::REJECTED && $donasi->rejection_reason)
                                            <span class="block mt-1 text-[11px] text-rose-600 whitespace-normal">{{ $donasi->rejection_reason }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ $hasPending ? 8 : 7 }}" class="px-6 py-8 text-center text-slate-500">Tidak ada transaksi pada batch ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($hasPending)
                    <div class="px-6 py-4 bg-slate-50 dark:bg-neutral-800/60 border-t border-slate-200 dark:border-neutral-800 flex items-end justify-between flex-wrap gap-3">
                        <div class="flex-1 min-w-[260px] max-w-xl">
                            <label class="block text-xs font-semibold text-slate-700 dark:text-neutral-200 mb-1">
                                Alasan Penolakan <span class="text-slate-400">(wajib saat menolak)</span>
                            </label>
                            <textarea name="rejection_reason" rows="2" maxlength="1000" placeholder="Tuliskan alasan penolakan jika ada baris yang ditolak"
                                class="w-full text-xs rounded-xl border-slate-200 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-100 focus:border-rose-500 focus:ring-rose-500">{{ old('rejection_reason') }}</textarea>
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="submit" name="decision" value="approved" :disabled="count === 0"
                                class="py-2.5 px-4 bg-emerald-700 hover:bg-emerald-800 disabled:opacity-40 disabled:cursor-not-allowed text-white font-semibold text-xs rounded-xl shadow-sm transition-all flex items-center gap-1.5">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                Verifikasi Terpilih
                            </button>
                            <button type="submit" name="decision" value="rejected" :disabled="count === 0"
                                class="py-2.5 px-4 bg-rose-600 hover:bg-rose-700 disabled:opacity-40 disabled:cursor-not-allowed text-white font-semibold text-xs rounded-xl shadow-sm transition-all flex items-center gap-1.5">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                Tolak Terpilih
                            </button>
                        </div>
                    </div>
                @else
                    <div class="px-6 py-4 bg-emerald-50 dark:bg-emerald-950/30 border-t border-emerald-100 dark:border-emerald-900/50 text-xs font-semibold text-emerald-800 dark:text-emerald-300">
                        Semua transaksi pada batch ini sudah diproses.
                    </div>
                @endif
            </form>
        </div>
    </div>
</x-app-layout>
