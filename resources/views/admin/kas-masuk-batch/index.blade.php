<x-app-layout>
    <x-slot name="title">
        {{ __('Verifikasi Batch Kas Masuk') }}
    </x-slot>

    @php
        $user = Auth::user();
        $canCreateDonasi = $user?->can('create', \App\Models\Donasi::class) ?? false;
        $canViewMuzakis = $user?->hasPermission(\App\Enums\PermissionEnum::VIEW_MUZAKIS) ?? false;

        $badges = [
            \App\Models\DonasiBatch::STATUS_PENDING => ['Menunggu Verifikasi', 'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300'],
            \App\Models\DonasiBatch::STATUS_PARTIAL => ['Sebagian Terverifikasi', 'bg-sky-100 text-sky-800 dark:bg-sky-950/60 dark:text-sky-300'],
            \App\Models\DonasiBatch::STATUS_APPROVED => ['Disetujui', 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300'],
            \App\Models\DonasiBatch::STATUS_REJECTED => ['Ditolak', 'bg-rose-100 text-rose-800 dark:bg-rose-950/60 dark:text-rose-300'],
        ];

        $statusPills = [
            ['value' => '', 'label' => 'Semua', 'count' => $statusCounts['all']],
            ['value' => \App\Models\DonasiBatch::STATUS_PENDING, 'label' => 'Menunggu', 'count' => $statusCounts[\App\Models\DonasiBatch::STATUS_PENDING]],
            ['value' => \App\Models\DonasiBatch::STATUS_PARTIAL, 'label' => 'Sebagian', 'count' => $statusCounts[\App\Models\DonasiBatch::STATUS_PARTIAL]],
            ['value' => \App\Models\DonasiBatch::STATUS_APPROVED, 'label' => 'Disetujui', 'count' => $statusCounts[\App\Models\DonasiBatch::STATUS_APPROVED]],
            ['value' => \App\Models\DonasiBatch::STATUS_REJECTED, 'label' => 'Ditolak', 'count' => $statusCounts[\App\Models\DonasiBatch::STATUS_REJECTED]],
        ];

        $sourceTabs = [
            ['value' => '', 'label' => 'Semua Sumber', 'count' => $sourceCounts['upz'] + $sourceCounts['admin']],
            ['value' => 'upz', 'label' => 'Kiriman Perwakilan UPZ', 'count' => $sourceCounts['upz']],
            ['value' => 'admin', 'label' => 'Import Penghimpunan Admin', 'count' => $sourceCounts['admin']],
        ];
    @endphp

    <div class="space-y-4 p-4 sm:p-6">
        <div class="rounded-2xl border border-slate-200 dark:border-neutral-800 bg-white dark:bg-neutral-900 shadow-sm overflow-hidden">
            {{-- Header --}}
            <div class="border-b border-slate-100 dark:border-neutral-800 p-5 sm:p-6">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h1 class="text-lg sm:text-xl font-bold text-slate-900 dark:text-neutral-100">Verifikasi Batch Kas Masuk</h1>
                        <p class="mt-0.5 text-xs text-slate-500 dark:text-neutral-400">
                            Sinkronisasi input massal karyawan sekantor dari Portal Perwakilan UPZ serta batch import penghimpunan Admin sebelum masuk pembukuan Kas Masuk.
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <a href="{{ route('donasis.index') }}"
                            class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 dark:border-neutral-700 bg-white dark:bg-neutral-800 px-3.5 py-2 text-xs font-semibold text-slate-700 dark:text-neutral-200 hover:bg-slate-50 transition">
                            Kas Masuk Satuan
                        </a>
                        @if ($canCreateDonasi)
                            <a href="{{ route('donasis.import') }}"
                                class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 px-4 py-2 text-xs font-semibold text-white shadow-sm transition">
                                + Import Excel Admin
                            </a>
                        @endif
                    </div>
                </div>

                {{-- Tab Sumber Batch --}}
                <div class="mt-4 flex flex-wrap items-center gap-2 border-b border-slate-100 dark:border-neutral-800 pb-3">
                    @foreach ($sourceTabs as $tab)
                        @php $tabActive = $sumber === $tab['value']; @endphp
                        <a href="{{ route('admin.kas-masuk-batch.index', array_merge(request()->except('page'), ['sumber' => $tab['value'] !== '' ? $tab['value'] : null])) }}"
                            class="inline-flex items-center gap-2 rounded-xl px-3.5 py-1.5 text-xs font-semibold transition {{ $tabActive
                                ? 'bg-slate-900 text-white dark:bg-emerald-700'
                                : 'bg-slate-100 dark:bg-neutral-800 text-slate-600 dark:text-neutral-300 hover:bg-slate-200' }}">
                            <span>{{ $tab['label'] }}</span>
                            <span class="rounded-full px-1.5 py-0.5 text-[10px] font-bold tabular-nums {{ $tabActive ? 'bg-white/20 text-white' : 'bg-white dark:bg-neutral-700 text-slate-700 dark:text-neutral-200' }}">
                                {{ $tab['count'] }}
                            </span>
                        </a>
                    @endforeach
                </div>

                {{-- Status Quick Pills --}}
                <div class="mt-3 flex flex-wrap gap-2">
                    @foreach ($statusPills as $pill)
                        @php $isActive = $status === $pill['value']; @endphp
                        <a href="{{ route('admin.kas-masuk-batch.index', array_merge(request()->except('page'), ['status' => $pill['value'] !== '' ? $pill['value'] : null])) }}"
                            class="inline-flex items-center gap-2 rounded-full border px-3 py-1 text-xs font-semibold transition {{ $isActive
                                ? 'border-emerald-700 bg-emerald-700 text-white'
                                : 'border-slate-200 dark:border-neutral-700 bg-slate-50 dark:bg-neutral-800 text-slate-600 dark:text-neutral-300 hover:bg-slate-100' }}">
                            <span>{{ $pill['label'] }}</span>
                            <span class="rounded-full px-1.5 py-0.5 text-[10px] font-bold tabular-nums {{ $isActive ? 'bg-white/20 text-white' : 'bg-white dark:bg-neutral-700 text-slate-700 dark:text-neutral-200' }}">
                                {{ $pill['count'] }}
                            </span>
                        </a>
                    @endforeach
                </div>
            </div>

            <div class="p-5 sm:p-6 space-y-5">
                @if ($pendingManualUpzCount > 0)
                    <div class="rounded-xl border border-amber-200 bg-amber-50 dark:border-amber-900/60 dark:bg-amber-950/30 px-4 py-3 flex flex-wrap items-center justify-between gap-3">
                        <div class="text-xs text-amber-900 dark:text-amber-200">
                            Terdapat <strong>{{ $pendingManualUpzCount }} setoran satuan/manual</strong> yang diajukan melalui Portal Muzaki UPZ dan menunggu verifikasi di menu Kas Masuk.
                        </div>
                        <a href="{{ route('donasis.index', ['status' => \App\Enums\DonationStatusEnum::PENDING->value]) }}"
                            class="rounded-lg bg-amber-600 hover:bg-amber-700 px-3 py-1.5 text-xs font-semibold text-white transition">
                            Lihat Setoran Pending
                        </a>
                    </div>
                @endif

                {{-- 3 Kartu Ringkasan --}}
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <div class="rounded-xl border border-amber-200 dark:border-amber-800/70 bg-amber-50/70 dark:bg-amber-950/30 px-4 py-3">
                        <div class="text-[10px] font-bold uppercase tracking-wider text-amber-700 dark:text-amber-300">Antrean Batch</div>
                        <div class="mt-0.5 text-lg font-bold text-amber-900 dark:text-amber-100">{{ $stats['pending_batches'] }} batch</div>
                        <div class="text-[11px] text-amber-700/80 dark:text-amber-300/80">{{ $stats['pending_tx'] }} transaksi menunggu verifikasi</div>
                    </div>
                    <div class="rounded-xl border border-slate-200 dark:border-neutral-700 bg-slate-50 dark:bg-neutral-800 px-4 py-3">
                        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-neutral-400">Nominal Menunggu di Batch</div>
                        <div class="mt-0.5 text-lg font-bold text-slate-900 dark:text-neutral-100 tabular-nums">Rp {{ number_format($stats['pending_amount'], 0, ',', '.') }}</div>
                    </div>
                    <div class="rounded-xl border border-emerald-200 dark:border-emerald-800/70 bg-emerald-50/70 dark:bg-emerald-950/30 px-4 py-3">
                        <div class="text-[10px] font-bold uppercase tracking-wider text-emerald-700 dark:text-emerald-300">Sudah Disetujui dari Batch</div>
                        <div class="mt-0.5 text-lg font-bold text-emerald-900 dark:text-emerald-100 tabular-nums">Rp {{ number_format($stats['approved_amount'], 0, ',', '.') }}</div>
                    </div>
                </div>

                {{-- Filter Bar --}}
                <form method="GET" action="{{ route('admin.kas-masuk-batch.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-2.5 items-center">
                    <input type="text" name="q" placeholder="Cari file, instansi UPZ, nama anggota, atau NPWZ..." value="{{ $keyword }}"
                        class="lg:col-span-2 rounded-xl border-slate-200 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100 text-xs focus:border-emerald-500 focus:ring-emerald-500 shadow-sm">

                    <select name="sumber" class="rounded-xl border-slate-200 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100 text-xs focus:border-emerald-500 focus:ring-emerald-500 shadow-sm">
                        <option value="">Semua Sumber</option>
                        <option value="upz" @selected($sumber === 'upz')>Kiriman Perwakilan UPZ</option>
                        <option value="admin" @selected($sumber === 'admin')>Import Admin</option>
                    </select>

                    <select name="upz_id" class="rounded-xl border-slate-200 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100 text-xs focus:border-emerald-500 focus:ring-emerald-500 shadow-sm">
                        <option value="">Semua UPZ Instansi</option>
                        @foreach ($upzOptions as $upz)
                            <option value="{{ $upz->id }}" @selected($upzId === $upz->id)>
                                {{ $upz->lembaga_instansi ?: $upz->nama }}
                            </option>
                        @endforeach
                    </select>

                    <select name="status" class="rounded-xl border-slate-200 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100 text-xs focus:border-emerald-500 focus:ring-emerald-500 shadow-sm">
                        <option value="">Semua Status</option>
                        <option value="{{ \App\Models\DonasiBatch::STATUS_PENDING }}" @selected($status === \App\Models\DonasiBatch::STATUS_PENDING)>Menunggu</option>
                        <option value="{{ \App\Models\DonasiBatch::STATUS_PARTIAL }}" @selected($status === \App\Models\DonasiBatch::STATUS_PARTIAL)>Sebagian</option>
                        <option value="{{ \App\Models\DonasiBatch::STATUS_APPROVED }}" @selected($status === \App\Models\DonasiBatch::STATUS_APPROVED)>Disetujui</option>
                        <option value="{{ \App\Models\DonasiBatch::STATUS_REJECTED }}" @selected($status === \App\Models\DonasiBatch::STATUS_REJECTED)>Ditolak</option>
                    </select>

                    <div class="flex items-center gap-2">
                        <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 px-4 py-2 text-xs font-semibold text-white shadow-sm transition">
                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                            Cari
                        </button>
                        @if ($hasFilter)
                            <a href="{{ route('admin.kas-masuk-batch.index') }}" class="text-xs font-semibold text-slate-500 hover:text-emerald-700 underline">Reset</a>
                        @endif
                    </div>
                </form>

                {{-- Tabel Batch --}}
                <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-neutral-700">
                    <table class="min-w-full divide-y divide-slate-200 dark:divide-neutral-700 text-xs">
                        <thead class="bg-slate-50 dark:bg-neutral-800 text-[11px] uppercase tracking-wider text-slate-500 dark:text-neutral-400">
                            <tr>
                                <th class="px-4 py-3 text-left font-semibold">Waktu &amp; File</th>
                                <th class="px-4 py-3 text-left font-semibold">Asal Batch / UPZ</th>
                                <th class="px-4 py-3 text-left font-semibold">Pengunggah</th>
                                <th class="px-4 py-3 text-right font-semibold">Progres Verifikasi</th>
                                <th class="px-4 py-3 text-right font-semibold">Total Nominal</th>
                                <th class="px-4 py-3 text-left font-semibold">Status</th>
                                <th class="px-4 py-3 text-right font-semibold">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-neutral-800 bg-white dark:bg-neutral-900">
                            @forelse ($batches as $batch)
                                @php
                                    [$label, $cls] = $badges[$batch->status] ?? [$batch->status, 'bg-slate-100 text-slate-600'];
                                    $isPendingBatch = in_array($batch->status, [\App\Models\DonasiBatch::STATUS_PENDING, \App\Models\DonasiBatch::STATUS_PARTIAL], true);
                                @endphp
                                <tr class="hover:bg-slate-50/70 dark:hover:bg-neutral-800/40 transition-colors">
                                    <td class="px-4 py-3.5 align-top">
                                        <div class="font-semibold text-slate-900 dark:text-neutral-100 max-w-[230px] truncate">{{ $batch->file_name }}</div>
                                        <div class="mt-0.5 text-[11px] text-slate-500 dark:text-neutral-400">
                                            {{ $batch->created_at->format('d/m/Y H:i') }} ({{ $batch->total_rows }} baris)
                                        </div>
                                        @if ($batch->catatan)
                                            <div class="mt-1 text-[11px] text-emerald-700 dark:text-emerald-400 max-w-[240px] truncate">
                                                Catatan: {{ $batch->catatan }}
                                            </div>
                                        @endif
                                    </td>

                                    <td class="px-4 py-3.5 align-top">
                                        @if ($batch->muzakiUpz)
                                            <div class="font-semibold text-slate-800 dark:text-neutral-100">
                                                @if ($canViewMuzakis)
                                                    <a href="{{ route('muzakis.show', $batch->muzakiUpz) }}" class="text-emerald-700 dark:text-emerald-400 hover:underline">
                                                        {{ $batch->muzakiUpz->lembaga_instansi ?: $batch->muzakiUpz->nama }}
                                                    </a>
                                                @else
                                                    {{ $batch->muzakiUpz->lembaga_instansi ?: $batch->muzakiUpz->nama }}
                                                @endif
                                            </div>
                                            @if ($batch->muzakiUpz->lembaga_instansi && $batch->muzakiUpz->lembaga_instansi !== $batch->muzakiUpz->nama)
                                                <div class="text-[11px] text-slate-500">Perwakilan: {{ $batch->muzakiUpz->nama }}</div>
                                            @endif
                                            <div class="text-[10px] font-mono text-slate-400">NPWZ {{ $batch->muzakiUpz->npwz ?? '-' }}</div>
                                        @else
                                            <span class="inline-flex rounded-md bg-sky-50 dark:bg-sky-950/50 border border-sky-200 dark:border-sky-800 px-2 py-0.5 text-[11px] font-semibold text-sky-700 dark:text-sky-300">
                                                Import Admin
                                            </span>
                                        @endif
                                    </td>

                                    <td class="px-4 py-3.5 align-top text-slate-600 dark:text-neutral-300">
                                        {{ $batch->uploader?->name ?? '-' }}
                                    </td>

                                    <td class="px-4 py-3.5 align-top text-right tabular-nums">
                                        <div class="font-mono font-semibold text-slate-800 dark:text-neutral-200">
                                            {{ $batch->approved_count + $batch->rejected_count }}/{{ $batch->total_transactions }}
                                        </div>
                                        <div class="mt-0.5 text-[10px] text-slate-500">
                                            {{ $batch->approved_count }} acc, {{ $batch->pending_count }} menunggu@if ($batch->rejected_count > 0), {{ $batch->rejected_count }} tolak@endif
                                        </div>
                                    </td>

                                    <td class="px-4 py-3.5 align-top text-right font-bold text-slate-900 dark:text-neutral-100 tabular-nums whitespace-nowrap">
                                        Rp {{ number_format((float) $batch->total_amount, 0, ',', '.') }}
                                    </td>

                                    <td class="px-4 py-3.5 align-top whitespace-nowrap">
                                        <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $cls }}">{{ $label }}</span>
                                    </td>

                                    <td class="px-4 py-3.5 align-top text-right whitespace-nowrap">
                                        <a href="{{ route('admin.kas-masuk-batch.show', $batch) }}"
                                            class="inline-flex items-center gap-1 rounded-lg px-3 py-1.5 text-xs font-semibold transition {{ $isPendingBatch
                                                ? 'bg-emerald-700 hover:bg-emerald-800 text-white shadow-sm'
                                                : 'border border-slate-200 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-slate-700 dark:text-neutral-200 hover:bg-slate-50' }}">
                                            {{ $isPendingBatch ? 'Periksa' : 'Lihat Detail' }}
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-6 py-10 text-center text-sm text-slate-500 dark:text-neutral-400">
                                        Belum ada batch input massal UPZ maupun import admin yang sesuai filter.
                                    </td>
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
    </div>
</x-app-layout>
