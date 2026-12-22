<x-muzaki-upz-layout title="Rincian Batch Input Massal — Muzaki UPZ">

    @php
        $batchBadges = [
            \App\Models\DonasiBatch::STATUS_PENDING => ['Menunggu Verifikasi', 'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300'],
            \App\Models\DonasiBatch::STATUS_PARTIAL => ['Sebagian Terverifikasi', 'bg-sky-100 text-sky-800 dark:bg-sky-950/60 dark:text-sky-300'],
            \App\Models\DonasiBatch::STATUS_APPROVED => ['Selesai Disetujui', 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300'],
            \App\Models\DonasiBatch::STATUS_REJECTED => ['Ditolak', 'bg-red-100 text-red-800 dark:bg-red-950/60 dark:text-red-300'],
        ];
        [$batchLabel, $batchCls] = $batchBadges[$batch->status] ?? [$batch->status, 'bg-slate-100 text-slate-600'];

        $approvedCount = $batch->donasis->where('status', \App\Enums\DonationStatusEnum::APPROVED)->count();
        $pendingCount = $batch->donasis->where('status', \App\Enums\DonationStatusEnum::PENDING)->count();
        $rejectedCount = $batch->donasis->where('status', \App\Enums\DonationStatusEnum::REJECTED)->count();
    @endphp

    <div class="max-w-5xl mx-auto py-2 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="font-display font-black text-2xl text-slate-900 dark:text-white">{{ $batch->file_name }}</h1>
                <p class="text-xs text-slate-500 dark:text-neutral-400 mt-1">
                    Dikirim {{ $batch->created_at->format('d/m/Y H:i') }} oleh {{ $batch->uploader?->name ?? $user->name }}
                </p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('muzaki-upz.massal.index') }}"
                   class="px-3.5 py-2 rounded-xl border border-slate-200 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-xs font-semibold text-slate-700 dark:text-neutral-200 hover:bg-slate-50">
                    Kembali ke Upload Massal
                </a>
                <span class="px-3 py-1.5 rounded-full text-xs font-bold {{ $batchCls }}">{{ $batchLabel }}</span>
            </div>
        </div>

        @if ($batch->catatan)
            <div class="rounded-2xl border border-emerald-200 dark:border-emerald-900/60 bg-emerald-50/60 dark:bg-emerald-950/30 px-4 py-3 text-xs text-emerald-900 dark:text-emerald-200">
                <span class="font-bold">Catatan Pengiriman UPZ:</span> {{ $batch->catatan }}
            </div>
        @endif

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3.5">
            <div class="bg-white dark:bg-neutral-800 rounded-2xl border border-slate-200 dark:border-neutral-700 p-4">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Total Nominal</span>
                <p class="font-display font-black text-lg text-slate-900 dark:text-white">Rp {{ number_format((float) $batch->total_amount, 0, ',', '.') }}</p>
            </div>
            <div class="bg-white dark:bg-neutral-800 rounded-2xl border border-emerald-200 dark:border-emerald-800 p-4">
                <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-600">Disetujui Admin</span>
                <p class="font-display font-black text-lg text-emerald-700 dark:text-emerald-400">{{ $approvedCount }} transaksi</p>
            </div>
            <div class="bg-white dark:bg-neutral-800 rounded-2xl border border-amber-200 dark:border-amber-800 p-4">
                <span class="text-[10px] font-bold uppercase tracking-wider text-amber-600">Menunggu Verifikasi</span>
                <p class="font-display font-black text-lg text-amber-700 dark:text-amber-400">{{ $pendingCount }} transaksi</p>
            </div>
            <div class="bg-white dark:bg-neutral-800 rounded-2xl border border-red-200 dark:border-red-800 p-4">
                <span class="text-[10px] font-bold uppercase tracking-wider text-red-600">Ditolak</span>
                <p class="font-display font-black text-lg text-red-700 dark:text-red-400">{{ $rejectedCount }} transaksi</p>
            </div>
        </div>

        <div class="bg-white dark:bg-neutral-800 rounded-3xl border border-slate-200 dark:border-neutral-700 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 dark:border-neutral-700">
                <h2 class="font-display font-extrabold text-base text-slate-900 dark:text-white">Daftar Setoran Anggota dalam Batch</h2>
                <p class="text-[11px] text-slate-400">Status tiap anggota tersinkron langsung dengan hasil verifikasi BAZNAS Kota Kediri.</p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-xs">
                    <thead>
                        <tr class="bg-slate-50 dark:bg-neutral-900 text-slate-500 dark:text-neutral-400 uppercase text-[10px] tracking-wider">
                            <th class="px-4 py-3 text-left">No</th>
                            <th class="px-4 py-3 text-left">Anggota / Muzaki</th>
                            <th class="px-4 py-3 text-left">NPWZ</th>
                            <th class="px-4 py-3 text-left">Jenis Dana</th>
                            <th class="px-4 py-3 text-left">Tanggal</th>
                            <th class="px-4 py-3 text-right">Jumlah</th>
                            <th class="px-4 py-3 text-left">Status Verifikasi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-neutral-700">
                        @forelse ($batch->donasis as $idx => $donasi)
                            <tr>
                                <td class="px-4 py-3 text-slate-400">{{ $idx + 1 }}</td>
                                <td class="px-4 py-3 font-semibold text-slate-800 dark:text-neutral-100">
                                    {{ $donasi->muzaki?->nama ?? '-' }}
                                    @if ($donasi->muzaki?->lembaga_instansi)
                                        <span class="block text-[10px] font-normal text-slate-400">{{ $donasi->muzaki->lembaga_instansi }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 font-mono text-slate-600 dark:text-neutral-300">{{ $donasi->muzaki?->npwz ?? '-' }}</td>
                                <td class="px-4 py-3 text-slate-700 dark:text-neutral-200">{{ $donasi->jenis_dana?->label() ?? '-' }}</td>
                                <td class="px-4 py-3 text-slate-500">
                                    {{ $donasi->tanggal?->format('d/m/Y') ?? '-' }}
                                    @if ($donasi->periode)
                                        <span class="block text-[10px] text-slate-400">Periode {{ $donasi->periode }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right font-bold text-slate-900 dark:text-white">Rp {{ number_format((float) $donasi->jumlah, 0, ',', '.') }}</td>
                                <td class="px-4 py-3">
                                    @if ($donasi->status === \App\Enums\DonationStatusEnum::APPROVED)
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">Masuk Kas BAZNAS</span>
                                    @elseif ($donasi->status === \App\Enums\DonationStatusEnum::PENDING)
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">Menunggu Verifikasi</span>
                                    @else
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-red-100 text-red-800">Ditolak</span>
                                        @if ($donasi->rejection_reason)
                                            <span class="block mt-1 text-[10px] text-red-600">{{ $donasi->rejection_reason }}</span>
                                        @endif
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-8 text-center text-slate-400">Tidak ada baris transaksi dalam batch ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</x-muzaki-upz-layout>
