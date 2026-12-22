@php
    $ops = $dashboard['ops'] ?? [];
    $opsCount = count($ops);
    $opsGridClass = match ($opsCount) {
        1 => 'grid-cols-1',
        2 => 'grid-cols-1 sm:grid-cols-2',
        3 => 'grid-cols-1 sm:grid-cols-2 xl:grid-cols-3',
        default => 'grid-cols-1 sm:grid-cols-2 xl:grid-cols-4',
    };
@endphp

@if ($opsCount > 0)
    <section class="space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-sm font-bold text-slate-900 dark:text-neutral-100">Operasional Lembaga &amp; Administrasi</h2>
                <p class="text-xs text-slate-500 dark:text-neutral-400">Dana hak amil, hibah/APBD, arsip surat, dan inventaris aset ({{ $period['label'] }})</p>
            </div>
        </div>

        <div class="grid gap-4 {{ $opsGridClass }}">
            @if (isset($ops['amil']))
                <a href="{{ route('admin.amil-operasional.index') }}"
                    class="group min-w-0 rounded-2xl border border-slate-200 dark:border-neutral-800 bg-white dark:bg-neutral-900 p-5 shadow-sm transition hover:border-emerald-300 dark:hover:border-emerald-700">
                    <div class="flex items-start justify-between gap-2">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-700 dark:text-emerald-400">Amil Operasional</span>
                        <span class="shrink-0 rounded-full bg-emerald-50 dark:bg-emerald-950/50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700 dark:text-emerald-300">
                            {{ number_format($ops['amil']['count'], 0, ',', '.') }} entri
                        </span>
                    </div>
                    <p class="mt-3 text-xl sm:text-2xl font-bold tracking-tight text-slate-900 dark:text-neutral-100 tabular-nums whitespace-nowrap">
                        Rp {{ number_format($ops['amil']['total'], 0, ',', '.') }}
                    </p>
                    <div class="mt-3 space-y-1 text-xs text-slate-500 dark:text-neutral-400">
                        <div class="flex items-center justify-between gap-2">
                            <span>Belanja SDM</span>
                            <span class="font-semibold text-slate-800 dark:text-neutral-200 tabular-nums whitespace-nowrap">Rp {{ number_format($ops['amil']['sdm'], 0, ',', '.') }}</span>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <span>Non-SDM / Kantor</span>
                            <span class="font-semibold text-slate-800 dark:text-neutral-200 tabular-nums whitespace-nowrap">Rp {{ number_format($ops['amil']['nonSdm'], 0, ',', '.') }}</span>
                        </div>
                    </div>
                </a>
            @endif

            @if (isset($ops['hibah']))
                <a href="{{ route('admin.hibah-operasional.index') }}"
                    class="group min-w-0 rounded-2xl border border-slate-200 dark:border-neutral-800 bg-white dark:bg-neutral-900 p-5 shadow-sm transition hover:border-sky-300 dark:hover:border-sky-700">
                    <div class="flex items-start justify-between gap-2">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-sky-700 dark:text-sky-400">Saldo Hibah / APBD</span>
                        <span class="shrink-0 rounded-full bg-sky-50 dark:bg-sky-950/50 px-2.5 py-0.5 text-[11px] font-semibold text-sky-700 dark:text-sky-300">APBD / Hibah</span>
                    </div>
                    <p class="mt-3 text-xl sm:text-2xl font-bold tracking-tight tabular-nums whitespace-nowrap {{ $ops['hibah']['saldo'] < 0 ? 'text-rose-600 dark:text-rose-400' : 'text-slate-900 dark:text-neutral-100' }}">
                        {{ $ops['hibah']['saldo'] < 0 ? '-Rp ' : 'Rp ' }}{{ number_format(abs($ops['hibah']['saldo']), 0, ',', '.') }}
                    </p>
                    <div class="mt-3 space-y-1 text-xs text-slate-500 dark:text-neutral-400">
                        <div class="flex items-center justify-between gap-2">
                            <span>Kas Masuk</span>
                            <span class="font-semibold text-emerald-700 dark:text-emerald-400 tabular-nums whitespace-nowrap">Rp {{ number_format($ops['hibah']['masuk'], 0, ',', '.') }}</span>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <span>Kas Keluar</span>
                            <span class="font-semibold text-amber-700 dark:text-amber-400 tabular-nums whitespace-nowrap">Rp {{ number_format($ops['hibah']['keluar'], 0, ',', '.') }}</span>
                        </div>
                    </div>
                </a>
            @endif

            @if (isset($ops['arsip']))
                <a href="{{ route('admin.administrasi.arsip-surat.index') }}"
                    class="group min-w-0 rounded-2xl border border-slate-200 dark:border-neutral-800 bg-white dark:bg-neutral-900 p-5 shadow-sm transition hover:border-amber-300 dark:hover:border-amber-700">
                    <div class="flex items-start justify-between gap-2">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-amber-700 dark:text-amber-400">Arsip Surat &amp; Proposal</span>
                        <span class="shrink-0 rounded-full bg-amber-50 dark:bg-amber-950/50 px-2.5 py-0.5 text-[11px] font-semibold text-amber-800 dark:text-amber-300">
                            {{ number_format($ops['arsip']['permohonanProses'], 0, ',', '.') }} Proses
                        </span>
                    </div>
                    <p class="mt-3 text-xl sm:text-2xl font-bold tracking-tight text-slate-900 dark:text-neutral-100 tabular-nums whitespace-nowrap">
                        {{ number_format($ops['arsip']['masuk'] + $ops['arsip']['keluar'], 0, ',', '.') }} <span class="text-sm font-semibold text-slate-500 dark:text-neutral-400">Agenda</span>
                    </p>
                    <div class="mt-3 space-y-1 text-xs text-slate-500 dark:text-neutral-400">
                        <div class="flex items-center justify-between gap-2">
                            <span>Surat Masuk / Keluar</span>
                            <span class="font-semibold text-slate-800 dark:text-neutral-200 tabular-nums">{{ number_format($ops['arsip']['masuk'], 0, ',', '.') }} / {{ number_format($ops['arsip']['keluar'], 0, ',', '.') }}</span>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <span>Arsip Permohonan</span>
                            <span class="font-semibold text-slate-800 dark:text-neutral-200 tabular-nums">{{ number_format($ops['arsip']['permohonanTotal'], 0, ',', '.') }} berkas</span>
                        </div>
                    </div>
                </a>
            @endif

            @if (isset($ops['aset']))
                <a href="{{ route('admin.administrasi.aset.index') }}"
                    class="group min-w-0 rounded-2xl border border-slate-200 dark:border-neutral-800 bg-white dark:bg-neutral-900 p-5 shadow-sm transition hover:border-violet-300 dark:hover:border-violet-700">
                    <div class="flex items-start justify-between gap-2">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-violet-700 dark:text-violet-400">Inventaris Aset</span>
                        <span class="shrink-0 rounded-full bg-violet-50 dark:bg-violet-950/50 px-2.5 py-0.5 text-[11px] font-semibold text-violet-700 dark:text-violet-300">
                            {{ number_format($ops['aset']['unit'], 0, ',', '.') }} Unit
                        </span>
                    </div>
                    <p class="mt-3 text-xl sm:text-2xl font-bold tracking-tight text-slate-900 dark:text-neutral-100 tabular-nums whitespace-nowrap">
                        Rp {{ number_format($ops['aset']['nilai'], 0, ',', '.') }}
                    </p>
                    <p class="mt-3 text-xs text-slate-500 dark:text-neutral-400">
                        <span class="font-semibold text-emerald-700 dark:text-emerald-400">{{ number_format($ops['aset']['baik'], 0, ',', '.') }}</span> dari {{ number_format($ops['aset']['unit'], 0, ',', '.') }} unit kondisi Baru / Baik
                    </p>
                </a>
            @endif
        </div>
    </section>
@endif
