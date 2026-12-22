<x-app-layout>
    <x-slot name="title">{{ __('Dashboard') }}</x-slot>

    @php
        $user = auth()->user();
        $period = $dashboard['period'];
        $perms = $dashboard['perms'];
        $queues = $dashboard['queues'];
        $zis = $dashboard['zis'];
        $grafik = $dashboard['grafik'];
        $ops = $dashboard['ops'];

        $roleBadge = $user?->isSuperAdmin()
            ? 'Super Admin'
            : ($user?->bidang?->label() ?? ($user?->isAdmin() ? 'Admin BAZNAS' : 'Pelaksana Bidang'));

        $queueItems = array_values(array_filter([
            $perms['permohonan'] ? [
                'label' => 'Permohonan santunan',
                'count' => $queues['permohonan'],
                'url' => route('permohonans.index'),
                'icon' => 'ti-user-check',
                'tone' => 'emerald',
            ] : null,
            $perms['donasi'] ? [
                'label' => 'Penerimaan dana satuan',
                'count' => $queues['donasi'],
                'url' => route('donasis.index', ['status' => 'pending']),
                'icon' => 'ti-arrow-up-circle',
                'tone' => 'emerald',
            ] : null,
            $perms['verifyDonasi'] ? [
                'label' => 'Batch kas masuk UPZ',
                'count' => $queues['batch'],
                'url' => route('admin.kas-masuk-batch.index'),
                'icon' => 'ti-stack-2',
                'tone' => 'sky',
            ] : null,
            $perms['penyaluran'] ? [
                'label' => 'Penyaluran dana asnaf',
                'count' => $queues['penyaluran'],
                'url' => route('penyalurans.index', ['status' => 'pending']),
                'icon' => 'ti-arrow-down-circle',
                'tone' => 'amber',
            ] : null,
            $perms['registrasi'] ? [
                'label' => 'Verifikasi registrasi portal',
                'count' => $queues['registrasi'],
                'url' => route('verifikasi.registrasi.index'),
                'icon' => 'ti-id-badge-2',
                'tone' => 'violet',
            ] : null,
            $perms['donasi'] ? [
                'label' => 'Antrean kontrol WA donatur',
                'count' => $queues['wa'],
                'url' => route('admin.wa-kontrol'),
                'icon' => 'ti-brand-whatsapp',
                'tone' => 'emerald',
            ] : null,
        ]));

        $primaryQueueItem = collect($queueItems)->firstWhere('count', '>', 0) ?? ($queueItems[0] ?? null);
    @endphp

    <div class="space-y-6 p-4 sm:p-6 lg:p-8">
        {{-- Header Konteks & Filter Periode --}}
        <div class="flex flex-col gap-4 rounded-2xl border border-slate-200 dark:border-neutral-800 bg-white dark:bg-neutral-900 p-5 shadow-sm sm:flex-row sm:items-center sm:justify-between">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center rounded-full bg-emerald-50 dark:bg-emerald-950/50 px-2.5 py-0.5 text-[11px] font-bold text-emerald-700 dark:text-emerald-300">
                        {{ $roleBadge }}
                    </span>
                    <span class="text-xs font-medium text-slate-400 dark:text-neutral-500">&bull;</span>
                    <span class="text-xs font-semibold text-slate-600 dark:text-neutral-300">
                        Periode: {{ $period['label'] }}
                    </span>
                </div>
                <h1 class="mt-1.5 text-lg sm:text-xl font-bold tracking-tight text-slate-900 dark:text-neutral-100">
                    Dashboard SIM BAZNAS Kota Kediri
                </h1>
            </div>

            <form method="GET" action="{{ route('dashboard') }}" class="flex items-center gap-2 shrink-0">
                <label for="periode" class="text-xs font-semibold text-slate-500 dark:text-neutral-400">Filter Data:</label>
                <select id="periode" name="periode" onchange="this.form.submit()"
                    class="rounded-xl border border-slate-200 dark:border-neutral-700 bg-slate-50 dark:bg-neutral-800 px-3.5 py-2 text-xs font-semibold text-slate-700 dark:text-neutral-200 focus:border-emerald-500 focus:ring-emerald-500">
                    @foreach ($dashboard['periodOptions'] as $val => $label)
                        <option value="{{ $val }}" @selected($period['key'] === $val)>{{ $label }}</option>
                    @endforeach
                </select>
                <noscript>
                    <button type="submit" class="rounded-xl bg-emerald-700 px-3 py-2 text-xs font-semibold text-white">Terapkan</button>
                </noscript>
            </form>
        </div>

        @if (! $perms['seeZis'] && ! $perms['seeOps'] && $queueItems === [])
            <div class="rounded-2xl border border-slate-200 dark:border-neutral-800 bg-white dark:bg-neutral-900 p-8 text-center shadow-sm">
                <p class="text-sm font-semibold text-slate-800 dark:text-neutral-100">Akun aktif dan siap digunakan</p>
                <p class="mt-1 text-xs text-slate-500 dark:text-neutral-400">
                    Belum ada izin akses modul yang diaktifkan untuk akun ini. Silakan hubungi Superadmin untuk mengatur hak akses Bidang Anda.
                </p>
            </div>
        @endif

        {{-- Spotlight Bidang IV: letakkan Operasional & Administrasi di baris paling atas --}}
        @if ($perms['bidangEmpatFocused'] && $ops !== null)
            @include('dashboard._ops-cards')
        @endif

        {{-- Baris KPI Utama ZIS (Full-Width 4 Kolom agar angka tidak patah & badge tidak meluber) --}}
        @if ($zis !== null)
            <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                {{-- KPI 1: Penghimpunan --}}
                <div class="min-w-0 rounded-2xl border border-slate-200 dark:border-neutral-800 bg-white dark:bg-neutral-900 p-5 shadow-sm">
                    <div class="flex items-start justify-between gap-2">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-700 dark:text-emerald-400">Zakat &amp; Infak Terkumpul</span>
                        <span class="shrink-0 rounded-full bg-emerald-50 dark:bg-emerald-950/50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700 dark:text-emerald-300">Disetujui</span>
                    </div>
                    <p class="mt-3 text-xl sm:text-2xl font-bold tracking-tight text-slate-900 dark:text-neutral-100 tabular-nums whitespace-nowrap">
                        Rp {{ number_format($zis['totalDonasi'], 0, ',', '.') }}
                    </p>
                    <div class="mt-3 space-y-1 text-xs text-slate-500 dark:text-neutral-400">
                        <div class="flex items-center justify-between gap-2">
                            <span>Zakat</span>
                            <span class="font-semibold text-slate-800 dark:text-neutral-200 tabular-nums whitespace-nowrap">Rp {{ number_format($zis['totalZakat'], 0, ',', '.') }}</span>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <span>Infak, Sedekah &amp; DSKL</span>
                            <span class="font-semibold text-slate-800 dark:text-neutral-200 tabular-nums whitespace-nowrap">Rp {{ number_format($zis['totalInfakDskl'], 0, ',', '.') }}</span>
                        </div>
                    </div>
                    @if ($zis['pendingDonasi'] > 0 || $zis['pendingBatch'] > 0)
                        <p class="mt-3 flex items-center gap-1.5 text-[11px] font-semibold text-amber-600 dark:text-amber-400">
                            <i class="ti ti-clock-exclamation text-xs"></i>
                            {{ $zis['pendingDonasi'] }} satuan &bull; {{ $zis['pendingBatch'] }} batch menunggu verifikasi
                        </p>
                    @endif
                </div>

                {{-- KPI 2: Dana Disalurkan --}}
                <div class="min-w-0 rounded-2xl border border-slate-200 dark:border-neutral-800 bg-white dark:bg-neutral-900 p-5 shadow-sm">
                    <div class="flex items-start justify-between gap-2">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-amber-700 dark:text-amber-400">Dana Disalurkan</span>
                        <span class="shrink-0 rounded-full bg-amber-50 dark:bg-amber-950/50 px-2.5 py-0.5 text-[11px] font-semibold text-amber-700 dark:text-amber-300">Asnaf</span>
                    </div>
                    <p class="mt-3 text-xl sm:text-2xl font-bold tracking-tight text-slate-900 dark:text-neutral-100 tabular-nums whitespace-nowrap">
                        Rp {{ number_format($zis['totalPenyaluran'], 0, ',', '.') }}
                    </p>
                    <p class="mt-3 text-xs text-slate-500 dark:text-neutral-400">
                        <span class="font-semibold text-slate-800 dark:text-neutral-200">{{ number_format($zis['mustahikTerbantu'], 0, ',', '.') }}</span> mustahik penerima &bull;
                        <span class="font-semibold text-slate-800 dark:text-neutral-200">{{ number_format($zis['penyaluranTxCount'], 0, ',', '.') }}</span> transaksi
                    </p>
                    @if ($zis['pendingPenyaluran'] > 0)
                        <p class="mt-3 flex items-center gap-1.5 text-[11px] font-semibold text-amber-600 dark:text-amber-400">
                            <i class="ti ti-clock-exclamation text-xs"></i> {{ $zis['pendingPenyaluran'] }} penyaluran menunggu verifikasi
                        </p>
                    @endif
                </div>

                {{-- KPI 3: Saldo Kas ZIS & Rasio ACR --}}
                <div class="min-w-0 rounded-2xl border border-slate-200 dark:border-neutral-800 bg-white dark:bg-neutral-900 p-5 shadow-sm">
                    <div class="flex items-start justify-between gap-2">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-sky-700 dark:text-sky-400">Surplus / Saldo Kas ZIS</span>
                        <span class="shrink-0 rounded-full bg-slate-100 dark:bg-neutral-800 px-2.5 py-0.5 text-[11px] font-semibold text-slate-700 dark:text-neutral-300 tabular-nums">
                            ACR {{ number_format($zis['acrPercent'], 1, ',', '.') }}%
                        </span>
                    </div>
                    <p class="mt-3 text-xl sm:text-2xl font-bold tracking-tight tabular-nums whitespace-nowrap {{ $zis['saldoNet'] < 0 ? 'text-rose-600 dark:text-rose-400' : 'text-slate-900 dark:text-neutral-100' }}">
                        {{ $zis['saldoNet'] < 0 ? '-Rp ' : 'Rp ' }}{{ number_format(abs($zis['saldoNet']), 0, ',', '.') }}
                    </p>
                    <p class="mt-3 text-xs text-slate-500 dark:text-neutral-400">
                        @if ($zis['saldoNet'] < 0)
                            Penyaluran melebihi pemasukan {{ strtolower($period['label']) }} (memakai saldo periode sebelumnya).
                        @else
                            Rasio penyaluran terhadap penghimpunan (ACR): <span class="font-semibold text-slate-800 dark:text-neutral-200">{{ number_format($zis['acrPercent'], 1, ',', '.') }}%</span>
                        @endif
                    </p>
                </div>

                {{-- KPI 4: Basis Muzakki & Mustahik Aktif --}}
                <div class="min-w-0 rounded-2xl border border-slate-200 dark:border-neutral-800 bg-white dark:bg-neutral-900 p-5 shadow-sm">
                    <div class="flex items-start justify-between gap-2">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-700 dark:text-emerald-400">Muzakki &amp; Mustahik</span>
                        <span class="shrink-0 rounded-full bg-emerald-50 dark:bg-emerald-950/50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700 dark:text-emerald-300">Aktif</span>
                    </div>
                    <p class="mt-3 text-lg sm:text-xl font-bold tracking-tight text-slate-900 dark:text-neutral-100 tabular-nums">
                        {{ number_format($zis['totalMuzakki'], 0, ',', '.') }} Muzakki &bull; {{ number_format($zis['totalMustahikAktif'], 0, ',', '.') }} Mustahik
                    </p>
                    <div class="mt-3 space-y-1 text-xs text-slate-500 dark:text-neutral-400">
                        <div class="flex items-center justify-between gap-2">
                            <span>Perorangan / UPZ Lembaga</span>
                            <span class="font-semibold text-slate-800 dark:text-neutral-200 tabular-nums">{{ number_format($zis['muzakiPerorangan'], 0, ',', '.') }} / {{ number_format($zis['muzakiLembaga'], 0, ',', '.') }}</span>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <span>Permohonan &amp; Registrasi Pending</span>
                            <span class="font-semibold text-slate-800 dark:text-neutral-200 tabular-nums">{{ $queues['permohonan'] }} / {{ $queues['registrasi'] }}</span>
                        </div>
                    </div>
                </div>
            </section>
        @endif

        {{-- Grid Utama: Grafik Tren (Kiri) + Antrean & Penyebaran Asnaf (Kanan) --}}
        @if ($grafik !== null || $queueItems !== [])
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                @if ($grafik !== null)
                    <div class="lg:col-span-2 rounded-2xl border border-slate-200 dark:border-neutral-800 bg-white dark:bg-neutral-900 p-6 shadow-sm">
                        <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <h2 class="text-sm font-bold text-slate-900 dark:text-neutral-100">Tren Pengumpulan &amp; Penyaluran</h2>
                                <p class="mt-0.5 text-xs text-slate-500 dark:text-neutral-400">{{ $grafik['subtitle'] }}</p>
                            </div>
                            <div class="flex flex-wrap items-center gap-4 text-xs text-slate-500 dark:text-neutral-400">
                                <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-emerald-700"></span> Pengumpulan</span>
                                <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-amber-500"></span> Penyaluran</span>
                                @if ($perms['donasi'])
                                    <a href="{{ route('donasis.index') }}" class="font-semibold text-emerald-700 dark:text-emerald-400 hover:underline">Lihat Kas Masuk</a>
                                @endif
                            </div>
                        </div>

                        <div class="overflow-x-auto rounded-xl border border-slate-100 dark:border-neutral-800 bg-slate-50/70 dark:bg-neutral-950/40 p-4">
                            <svg viewBox="0 0 690 250" class="min-w-[540px] w-full">
                                <defs>
                                    <linearGradient id="barGreen" x1="0" y1="0" x2="0" y2="1">
                                        <stop offset="0%" stop-color="#047857" />
                                        <stop offset="100%" stop-color="#34d399" />
                                    </linearGradient>
                                    <linearGradient id="barGold" x1="0" y1="0" x2="0" y2="1">
                                        <stop offset="0%" stop-color="#d97706" />
                                        <stop offset="100%" stop-color="#fbbf24" />
                                    </linearGradient>
                                </defs>
                                <g transform="translate(0, 18)">
                                    @foreach ($grafik['ticks'] as $tick)
                                        <line x1="68" x2="672" y1="{{ $tick['y'] }}" y2="{{ $tick['y'] }}" stroke="#cbd5e1" stroke-dasharray="3 3" stroke-width="0.8" />
                                        <text x="60" y="{{ $tick['y'] + 4 }}" text-anchor="end" font-size="10" fill="#64748b">{{ $tick['label'] }}</text>
                                    @endforeach

                                    @php
                                        $months = $grafik['labels'];
                                        $penerimaan = $grafik['penerimaan'];
                                        $penyaluran = $grafik['penyaluran'];
                                        $maxVal = max(1, $grafik['maxVal']);
                                    @endphp

                                    @foreach ($months as $idx => $month)
                                        @php
                                            $xBase = 82 + ($idx * 49);
                                            $hIn = $penerimaan[$idx] > 0 ? max(3, ($penerimaan[$idx] / $maxVal) * 180) : 0;
                                            $hOut = $penyaluran[$idx] > 0 ? max(3, ($penyaluran[$idx] / $maxVal) * 180) : 0;
                                        @endphp
                                        @if ($hIn > 0)
                                            <rect x="{{ $xBase }}" y="{{ 180 - $hIn }}" width="14" height="{{ $hIn }}" rx="4" fill="url(#barGreen)">
                                                <title>{{ $month }} — Pengumpulan: Rp {{ number_format($penerimaan[$idx], 0, ',', '.') }}</title>
                                            </rect>
                                        @endif
                                        @if ($hOut > 0)
                                            <rect x="{{ $xBase + 16 }}" y="{{ 180 - $hOut }}" width="14" height="{{ $hOut }}" rx="4" fill="url(#barGold)">
                                                <title>{{ $month }} — Penyaluran: Rp {{ number_format($penyaluran[$idx], 0, ',', '.') }}</title>
                                            </rect>
                                        @endif
                                        <text x="{{ $xBase + 15 }}" y="204" text-anchor="middle" font-size="10.5" fill="#64748b">{{ $month }}</text>
                                    @endforeach
                                </g>
                            </svg>
                        </div>
                    </div>
                @endif

                {{-- Kolom Kanan: Antrean Verifikasi & Penyebaran Asnaf --}}
                <aside class="{{ $grafik !== null ? 'lg:col-span-1' : 'lg:col-span-3' }} space-y-6">
                    @if ($queueItems !== [])
                        <div class="overflow-hidden rounded-2xl border border-slate-200 dark:border-neutral-800 bg-white dark:bg-neutral-900 shadow-sm">
                            <div class="flex items-center gap-3 border-b border-slate-100 dark:border-neutral-800 px-5 py-4">
                                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-50 dark:bg-amber-950/50 text-amber-600 dark:text-amber-400">
                                    <i class="ti ti-clipboard-list text-lg"></i>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400 dark:text-neutral-500">Antrean Tindak Lanjut</p>
                                    <p class="text-lg font-bold leading-tight text-slate-900 dark:text-neutral-100 tabular-nums">
                                        {{ number_format($queues['total'], 0, ',', '.') }} Item Menunggu
                                    </p>
                                </div>
                            </div>

                            <div class="divide-y divide-slate-100 dark:divide-neutral-800">
                                @foreach ($queueItems as $qi)
                                    @php
                                        $pillCls = match ($qi['tone']) {
                                            'amber' => 'bg-amber-50 dark:bg-amber-950/50 text-amber-700 dark:text-amber-300',
                                            'sky' => 'bg-sky-50 dark:bg-sky-950/50 text-sky-700 dark:text-sky-300',
                                            'violet' => 'bg-violet-50 dark:bg-violet-950/50 text-violet-700 dark:text-violet-300',
                                            default => 'bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300',
                                        };
                                        $iconColor = match ($qi['tone']) {
                                            'amber' => 'text-amber-600 dark:text-amber-400',
                                            'sky' => 'text-sky-600 dark:text-sky-400',
                                            'violet' => 'text-violet-600 dark:text-violet-400',
                                            default => 'text-emerald-600 dark:text-emerald-400',
                                        };
                                    @endphp
                                    <a href="{{ $qi['url'] }}" class="flex items-center gap-3 px-5 py-3 transition-colors hover:bg-slate-50 dark:hover:bg-neutral-800/60">
                                        <i class="ti {{ $qi['icon'] }} text-base {{ $iconColor }}"></i>
                                        <span class="flex-1 text-xs sm:text-sm font-medium text-slate-700 dark:text-neutral-200">{{ $qi['label'] }}</span>
                                        <span class="rounded-full px-2.5 py-0.5 text-xs font-bold tabular-nums {{ $pillCls }}">{{ $qi['count'] }}</span>
                                        <i class="ti ti-chevron-right text-sm text-slate-300 dark:text-neutral-600"></i>
                                    </a>
                                @endforeach
                            </div>

                            @if ($primaryQueueItem !== null)
                                <a href="{{ $primaryQueueItem['url'] }}"
                                    class="block bg-emerald-700 px-5 py-3 text-center text-xs sm:text-sm font-semibold text-white transition-colors hover:bg-emerald-800">
                                    {{ $queues['total'] > 0 ? 'Buka Antrean Prioritas' : 'Lihat Daftar Antrean' }}
                                </a>
                            @endif
                        </div>
                    @endif

                    @if ($perms['seeZis'])
                        <div class="rounded-2xl border border-slate-200 dark:border-neutral-800 bg-white dark:bg-neutral-900 p-5 shadow-sm">
                            <div class="mb-4 flex items-start justify-between gap-2">
                                <div>
                                    <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400 dark:text-neutral-500">Penyebaran per Asnaf</p>
                                    <h3 class="mt-0.5 text-sm font-bold text-slate-900 dark:text-neutral-100">Distribusi Dana Disetujui</h3>
                                </div>
                                <span class="shrink-0 rounded-full bg-slate-100 dark:bg-neutral-800 px-2.5 py-0.5 text-[10px] font-semibold text-slate-600 dark:text-neutral-300">
                                    {{ $period['label'] }}
                                </span>
                            </div>

                            <div class="space-y-3">
                                @forelse ($dashboard['asnafDistribution'] as $item)
                                    <div class="space-y-1">
                                        <div class="flex items-center justify-between gap-2 text-xs text-slate-600 dark:text-neutral-300">
                                            <span class="font-medium">{{ $item['label'] }}</span>
                                            <span class="font-semibold text-slate-900 dark:text-neutral-100 tabular-nums whitespace-nowrap">{{ $item['percent'] }}% (Rp {{ number_format($item['amount'], 0, ',', '.') }})</span>
                                        </div>
                                        <div class="h-2.5 overflow-hidden rounded-full bg-slate-100 dark:bg-neutral-800">
                                            <div class="h-full rounded-full {{ $item['color'] }}" style="width: {{ max(2, $item['percent']) }}%"></div>
                                        </div>
                                    </div>
                                @empty
                                    <p class="py-5 text-center text-xs text-slate-400 dark:text-neutral-500">
                                        Belum ada penyaluran disetujui pada {{ strtolower($period['label']) }}.
                                    </p>
                                @endforelse
                            </div>
                        </div>
                    @endif
                </aside>
            </div>
        @endif

        {{-- Ringkasan Operasional & Administrasi untuk Superadmin, Admin, dan Bidang III --}}
        @if (! $perms['bidangEmpatFocused'] && $ops !== null)
            @include('dashboard._ops-cards')
        @endif

        {{-- Tabel Aktivitas Terbaru --}}
        @if ($perms['donasi'] || $perms['penyaluran'])
            <div class="rounded-2xl border border-slate-200 dark:border-neutral-800 bg-white dark:bg-neutral-900 p-6 shadow-sm">
                <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900 dark:text-neutral-100">Mutasi Kas ZIS Terbaru</h2>
                        <p class="mt-0.5 text-xs text-slate-500 dark:text-neutral-400">5 transaksi kas masuk &amp; keluar terakhir</p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        @can('create', \App\Models\Donasi::class)
                            <a href="{{ route('donasis.create') }}" class="rounded-xl bg-emerald-700 px-4 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-emerald-800">+ Tambah Penerimaan</a>
                        @endcan
                        @can('create', \App\Models\Penyaluran::class)
                            <a href="{{ route('penyalurans.create') }}" class="rounded-xl bg-amber-600 px-4 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-amber-700">+ Tambah Penyaluran</a>
                        @endcan
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 dark:divide-neutral-800 text-xs sm:text-sm text-slate-700 dark:text-neutral-300">
                        <thead class="bg-slate-50 dark:bg-neutral-800/70 text-left text-[11px] uppercase tracking-wider text-slate-500 dark:text-neutral-400">
                            <tr>
                                <th class="px-4 py-3">Tanggal</th>
                                <th class="px-4 py-3">Nama Pihak / Jenis</th>
                                <th class="px-4 py-3">Metode &amp; Status</th>
                                <th class="px-4 py-3">Sumber / Verifikator</th>
                                <th class="px-4 py-3 text-right">Nominal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-neutral-800 bg-white dark:bg-neutral-900">
                            @forelse ($dashboard['transactions'] as $tx)
                                @php
                                    $statusCls = match ($tx['statusValue']) {
                                        'approved' => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300',
                                        'rejected' => 'bg-rose-50 text-rose-700 dark:bg-rose-950/50 dark:text-rose-300',
                                        default => 'bg-amber-50 text-amber-700 dark:bg-amber-950/50 dark:text-amber-300',
                                    };
                                @endphp
                                <tr class="hover:bg-slate-50/60 dark:hover:bg-neutral-800/40">
                                    <td class="px-4 py-3.5 whitespace-nowrap text-slate-500 dark:text-neutral-400 tabular-nums">{{ $tx['tanggal'] }}</td>
                                    <td class="px-4 py-3.5">
                                        <div class="font-semibold text-slate-900 dark:text-neutral-100">{{ $tx['namaPihak'] }}</div>
                                        <div class="text-xs text-slate-400 dark:text-neutral-500">{{ $tx['jenis'] }} &bull; {{ $tx['tipe'] === 'penerimaan' ? 'Penerimaan' : 'Penyaluran' }}</div>
                                    </td>
                                    <td class="px-4 py-3.5 whitespace-nowrap">
                                        <span class="font-medium text-slate-700 dark:text-neutral-200">{{ $tx['metode'] }}</span>
                                        <span class="ml-1.5 inline-flex rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $statusCls }}">
                                            {{ $tx['statusLabel'] }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3.5 text-slate-600 dark:text-neutral-300">{{ $tx['sumberPetugas'] }}</td>
                                    <td class="px-4 py-3.5 text-right font-semibold whitespace-nowrap tabular-nums {{ $tx['tipe'] === 'penerimaan' ? 'text-emerald-700 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400' }}">
                                        {{ $tx['tipe'] === 'penerimaan' ? '+Rp ' : '-Rp ' }}{{ number_format($tx['jumlah'], 0, ',', '.') }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-8 text-center text-xs text-slate-400 dark:text-neutral-500">
                                        Belum ada transaksi. Tambahkan penerimaan atau penyaluran pertama Anda.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @elseif ($perms['bidangEmpatFocused'] && $perms['arsipSurat'])
            <div class="rounded-2xl border border-slate-200 dark:border-neutral-800 bg-white dark:bg-neutral-900 p-6 shadow-sm">
                <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900 dark:text-neutral-100">Arsip Surat Permohonan Terbaru</h2>
                        <p class="mt-0.5 text-xs text-slate-500 dark:text-neutral-400">5 berkas proposal permohonan masuk terakhir</p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        @can('create', \App\Models\SuratMasuk::class)
                            <a href="{{ route('admin.administrasi.arsip-surat.permohonan.create') }}" class="rounded-xl bg-emerald-700 px-4 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-emerald-800">+ Input Proposal Kantor</a>
                        @endcan
                        <a href="{{ route('admin.administrasi.arsip-surat.index', ['tab' => 'permohonan']) }}" class="rounded-xl border border-slate-200 dark:border-neutral-700 px-4 py-2 text-xs font-semibold text-slate-700 dark:text-neutral-200 hover:bg-slate-50 dark:hover:bg-neutral-800">Buka Arsip Surat</a>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 dark:divide-neutral-800 text-xs sm:text-sm text-slate-700 dark:text-neutral-300">
                        <thead class="bg-slate-50 dark:bg-neutral-800/70 text-left text-[11px] uppercase tracking-wider text-slate-500 dark:text-neutral-400">
                            <tr>
                                <th class="px-4 py-3">Tgl Masuk</th>
                                <th class="px-4 py-3">No. Proposal</th>
                                <th class="px-4 py-3">Nama Diusulkan &amp; Program</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3 text-right">Nominal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-neutral-800 bg-white dark:bg-neutral-900">
                            @forelse ($dashboard['recentProposals'] as $sp)
                                <tr>
                                    <td class="px-4 py-3.5 whitespace-nowrap text-slate-500 dark:text-neutral-400 tabular-nums">{{ $sp['tanggal'] }}</td>
                                    <td class="px-4 py-3.5 whitespace-nowrap font-semibold">{{ $sp['no_proposal'] }}</td>
                                    <td class="px-4 py-3.5">
                                        <div class="font-semibold text-slate-900 dark:text-neutral-100">{{ $sp['nama_diusulkan'] }}</div>
                                        <div class="text-xs text-slate-400">{{ $sp['kategori'] }} &bull; {{ $sp['program'] }}</div>
                                    </td>
                                    <td class="px-4 py-3.5 whitespace-nowrap">
                                        <span class="inline-flex rounded-full px-2.5 py-0.5 text-[10px] font-semibold {{ $sp['status_selesai'] === 'SUDAH' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">
                                            {{ $sp['status_selesai'] }} &bull; {{ $sp['keterangan'] }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3.5 text-right font-semibold whitespace-nowrap tabular-nums">
                                        {{ $sp['nominal'] !== null ? 'Rp '.number_format($sp['nominal'], 0, ',', '.') : '-' }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-8 text-center text-xs text-slate-400">Belum ada arsip permohonan masuk.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
</x-app-layout>
