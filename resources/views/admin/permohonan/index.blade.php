<x-app-layout>
    <x-slot name="title">
        {{ __('Verifikasi Permohonan Bantuan') }}
    </x-slot>

    @php
        $user = Auth::user();
        $canVerify = $user?->hasPermission(\App\Enums\PermissionEnum::VERIFY_PERMOHONANS) ?? false;
        $canArsip = $user?->hasPermission(\App\Enums\PermissionEnum::VIEW_ARSIP_SURAT) ?? false;
        $canCreateArsip = $user?->hasPermission(\App\Enums\PermissionEnum::CREATE_ARSIP_SURAT) ?? false;
        $activeStatus = (string) request('status', '');

        $badges = [
            \App\Enums\StatusPermohonanEnum::PENDING_VERIFIKASI->value => ['Menunggu Verifikasi', 'bg-amber-100 text-amber-800 dark:bg-amber-950/50 dark:text-amber-300'],
            \App\Enums\StatusPermohonanEnum::VERIFIED->value => ['Terverifikasi', 'bg-sky-100 text-sky-800 dark:bg-sky-950/50 dark:text-sky-300'],
            \App\Enums\StatusPermohonanEnum::APPROVED->value => ['Disetujui', 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300'],
            \App\Enums\StatusPermohonanEnum::PROCESSED->value => ['Diproses', 'bg-teal-100 text-teal-800 dark:bg-teal-950/50 dark:text-teal-300'],
            \App\Enums\StatusPermohonanEnum::REJECTED->value => ['Ditolak', 'bg-rose-100 text-rose-800 dark:bg-rose-950/50 dark:text-rose-300'],
        ];

        $statusPills = [
            ['value' => '', 'label' => 'Semua', 'count' => $statusCounts['all']],
            ['value' => \App\Enums\StatusPermohonanEnum::PENDING_VERIFIKASI->value, 'label' => 'Menunggu Verifikasi', 'count' => $statusCounts[\App\Enums\StatusPermohonanEnum::PENDING_VERIFIKASI->value]],
            ['value' => \App\Enums\StatusPermohonanEnum::APPROVED->value, 'label' => 'Disetujui', 'count' => $statusCounts[\App\Enums\StatusPermohonanEnum::APPROVED->value]],
            ['value' => \App\Enums\StatusPermohonanEnum::PROCESSED->value, 'label' => 'Diproses', 'count' => $statusCounts[\App\Enums\StatusPermohonanEnum::PROCESSED->value]],
            ['value' => \App\Enums\StatusPermohonanEnum::REJECTED->value, 'label' => 'Ditolak', 'count' => $statusCounts[\App\Enums\StatusPermohonanEnum::REJECTED->value]],
        ];
    @endphp

    <div class="space-y-4 p-4 sm:p-6">
        <div class="rounded-2xl border border-slate-200 dark:border-neutral-800 bg-white dark:bg-neutral-900 shadow-sm overflow-hidden">
            {{-- Header --}}
            <div class="border-b border-slate-100 dark:border-neutral-800 p-5 sm:p-6">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h1 class="text-lg sm:text-xl font-bold text-slate-900 dark:text-neutral-100">Verifikasi Permohonan Bantuan</h1>
                        <p class="mt-0.5 text-xs text-slate-500 dark:text-neutral-400">
                            Pengajuan masuk online melalui Portal Mustahik dan formulir publik, mencakup kelengkapan berkas, wilayah, nominal, serta sinkronisasi ke Mustahik dan Arsip Kantor.
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        @if ($canArsip)
                            <a href="{{ route('admin.administrasi.arsip-surat.index', ['tab' => 'permohonan']) }}"
                                class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 dark:border-neutral-700 bg-white dark:bg-neutral-800 px-3.5 py-2 text-xs font-semibold text-slate-700 dark:text-neutral-200 hover:bg-slate-50 transition">
                                Arsip Permohonan Kantor
                            </a>
                        @endif
                        @if ($canCreateArsip)
                            <a href="{{ route('admin.administrasi.arsip-surat.permohonan.create') }}"
                                class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-700 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-emerald-800 transition">
                                + Input Proposal Kantor
                            </a>
                        @endif
                    </div>
                </div>

                {{-- Status Quick Pills --}}
                <div class="mt-4 flex flex-wrap gap-2">
                    @foreach ($statusPills as $pill)
                        @php $isActive = $activeStatus === $pill['value']; @endphp
                        <a href="{{ route('permohonans.index', array_merge(request()->except('page'), ['status' => $pill['value'] !== '' ? $pill['value'] : null])) }}"
                            class="inline-flex items-center gap-2 rounded-full border px-3.5 py-1.5 text-xs font-semibold transition {{ $isActive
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

            <div class="p-5 sm:p-6">
                {{-- Filter Bar --}}
                <form method="GET" action="{{ route('permohonans.index') }}" class="mb-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-2.5 items-center">
                    <input type="text" name="q" placeholder="Cari nama / NIK / no. ref..." value="{{ request('q') }}"
                        class="lg:col-span-2 rounded-xl border-slate-200 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100 text-xs focus:border-emerald-500 focus:ring-emerald-500 shadow-sm">

                    <select name="program_id" class="rounded-xl border-slate-200 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100 text-xs focus:border-emerald-500 focus:ring-emerald-500 shadow-sm">
                        <option value="">-- Semua Program --</option>
                        @foreach ($programOptions as $prog)
                            <option value="{{ $prog->id }}" @selected($programId === $prog->id)>{{ $prog->nama }}</option>
                        @endforeach
                    </select>

                    <select name="kecamatan" class="rounded-xl border-slate-200 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100 text-xs focus:border-emerald-500 focus:ring-emerald-500 shadow-sm">
                        <option value="">-- Semua Kecamatan --</option>
                        @foreach ($kecamatanOptions as $kec)
                            <option value="{{ $kec }}" @selected($kecamatan === $kec)>{{ $kec }}</option>
                        @endforeach
                    </select>

                    <select name="status" class="rounded-xl border-slate-200 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100 text-xs focus:border-emerald-500 focus:ring-emerald-500 shadow-sm">
                        <option value="">-- Semua Status --</option>
                        @foreach ($statuses as $value => $label)
                            <option value="{{ $value }}" @selected($activeStatus === $value)>{{ $label }}</option>
                        @endforeach
                    </select>

                    <div class="flex items-center gap-1.5">
                        <select name="sort" class="w-full rounded-xl border-slate-200 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100 text-xs focus:border-emerald-500 focus:ring-emerald-500 shadow-sm">
                            <option value="created_at" @selected($sort === 'created_at')>Terbaru</option>
                            <option value="nama" @selected($sort === 'nama')>Nama</option>
                            <option value="nominal_pengajuan" @selected($sort === 'nominal_pengajuan')>Nominal</option>
                            <option value="status" @selected($sort === 'status')>Status</option>
                        </select>
                        <input type="hidden" name="dir" value="{{ $direction }}">
                        <button type="submit" class="shrink-0 rounded-xl bg-emerald-700 hover:bg-emerald-800 px-4 py-2 text-xs font-semibold text-white shadow-sm transition">
                            Cari
                        </button>
                        @if (request()->hasAny(['q', 'status', 'program_id', 'kecamatan', 'sort']))
                            <a href="{{ route('permohonans.index') }}" class="shrink-0 text-xs font-semibold text-slate-500 hover:text-emerald-700 underline ml-1">Reset</a>
                        @endif
                    </div>
                </form>

                {{-- Compact Full-Fit Table (No Horizontal Overflow on Laptop Screens) --}}
                <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-neutral-700">
                    <table class="min-w-full divide-y divide-slate-200 dark:divide-neutral-700 text-xs">
                        <thead class="bg-slate-50 dark:bg-neutral-800 text-slate-600 dark:text-neutral-300 uppercase tracking-wider text-[11px]">
                            <tr>
                                <th class="px-3.5 py-3 text-left font-bold">Pemohon &amp; Referensi</th>
                                <th class="px-3.5 py-3 text-left font-bold">Wilayah</th>
                                <th class="px-3.5 py-3 text-left font-bold">Program &amp; Berkas</th>
                                <th class="px-3.5 py-3 text-right font-bold">Nominal</th>
                                <th class="px-3.5 py-3 text-left font-bold">Status &amp; Integrasi</th>
                                <th class="px-3.5 py-3 text-right font-bold">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-neutral-800 bg-white dark:bg-neutral-900">
                            @forelse ($permohonans as $permohonan)
                                @php [$statusLabel, $statusCls] = $badges[$permohonan->status->value]; @endphp
                                <tr class="hover:bg-emerald-50/40 dark:hover:bg-neutral-800/50 transition-colors">
                                    <td class="px-3.5 py-3 align-top">
                                        <a href="{{ route('permohonans.show', $permohonan) }}"
                                            class="font-bold text-emerald-700 dark:text-emerald-400 hover:underline">
                                            {{ $permohonan->nama }}
                                        </a>
                                        <div class="mt-0.5 flex flex-wrap items-center gap-x-2 font-mono text-[11px] text-slate-500 dark:text-neutral-400">
                                            <span>{{ $permohonan->reference_number }}</span>
                                            <span>{{ $permohonan->created_at->format('d/m/Y H:i') }}</span>
                                        </div>
                                        <div class="mt-0.5 font-mono text-[11px] text-slate-500 dark:text-neutral-400">
                                            NIK {{ $permohonan->nik ?: '-' }}@if ($permohonan->no_hp), HP {{ $permohonan->no_hp }}@endif
                                        </div>
                                    </td>

                                    <td class="px-3.5 py-3 align-top">
                                        <div class="font-semibold text-slate-800 dark:text-neutral-200">
                                            {{ $permohonan->kelurahan ?: '-' }}
                                        </div>
                                        <div class="mt-0.5 text-[11px] text-slate-500 dark:text-neutral-400">
                                            {{ $permohonan->kecamatan ?: '-' }}
                                            @if ($permohonan->rt || $permohonan->rw)
                                                (RT {{ $permohonan->rt ?: '00' }}/RW {{ $permohonan->rw ?: '00' }})
                                            @endif
                                        </div>
                                    </td>

                                    <td class="px-3.5 py-3 align-top">
                                        <div class="font-semibold text-slate-800 dark:text-neutral-200">
                                            {{ $permohonan->program?->nama ?? '-' }}
                                        </div>
                                        <div class="mt-1">
                                            <span class="inline-flex items-center gap-1 rounded-md px-2 py-0.5 text-[10px] font-semibold {{ $permohonan->files_count > 0 ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                                                <i class="ti ti-paperclip"></i> {{ $permohonan->files_count }} berkas
                                            </span>
                                        </div>
                                    </td>

                                    <td class="px-3.5 py-3 text-right align-top whitespace-nowrap tabular-nums">
                                        <div class="font-bold text-slate-900 dark:text-neutral-100">
                                            Rp {{ number_format((float) ($permohonan->nominal_pengajuan ?? 0), 0, ',', '.') }}
                                        </div>
                                        @if ($permohonan->nominal_disetujui !== null)
                                            <div class="mt-0.5 text-[11px] font-semibold text-emerald-700 dark:text-emerald-400">
                                                Acc: Rp {{ number_format((float) $permohonan->nominal_disetujui, 0, ',', '.') }}
                                            </div>
                                        @endif
                                    </td>

                                    <td class="px-3.5 py-3 align-top">
                                        <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $statusCls }}">
                                            {{ $statusLabel }}
                                        </span>
                                        <div class="mt-1 flex flex-wrap gap-1">
                                            @if ($permohonan->mustahik)
                                                <span class="inline-flex items-center rounded px-1.5 py-0.5 text-[10px] font-semibold bg-emerald-50 text-emerald-700">
                                                    &check; Mustahik
                                                </span>
                                            @endif
                                            @if ($permohonan->suratPermohonan)
                                                <span class="inline-flex items-center rounded px-1.5 py-0.5 text-[10px] font-semibold bg-sky-50 text-sky-700">
                                                    &check; Arsip Kantor
                                                </span>
                                            @endif
                                        </div>
                                    </td>

                                    <td class="px-3.5 py-3 text-right align-top whitespace-nowrap">
                                        @php
                                            $isPendingAction = $canVerify && in_array($permohonan->status->value, [
                                                \App\Enums\StatusPermohonanEnum::PENDING_VERIFIKASI->value,
                                                \App\Enums\StatusPermohonanEnum::VERIFIED->value,
                                            ], true);
                                        @endphp
                                        <a href="{{ route('permohonans.show', $permohonan) }}"
                                            class="inline-flex items-center gap-1 rounded-lg px-3 py-1.5 text-xs font-semibold transition {{ $isPendingAction
                                                ? 'bg-emerald-700 text-white hover:bg-emerald-800 shadow-sm'
                                                : 'border border-slate-200 dark:border-neutral-700 text-slate-700 dark:text-neutral-200 hover:bg-slate-50 dark:hover:bg-neutral-800' }}">
                                            {{ $isPendingAction ? 'Verifikasi' : 'Lihat Detail' }}
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-10 text-center text-xs text-slate-400">
                                        Belum ada pengajuan permohonan bantuan yang sesuai filter.
                                    </td>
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
    </div>
</x-app-layout>
