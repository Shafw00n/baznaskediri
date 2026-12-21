@php
    $u = Auth::user();
    $route = request()->route()?->getName() ?? '';
    $isActive = fn (string $prefix): bool => $route === $prefix || str_starts_with($route, $prefix . '.');

    $canViewLaporan = $u->hasPermission(\App\Enums\PermissionEnum::VIEW_LAPORAN);
    $canViewMuzakis = $u->hasPermission(\App\Enums\PermissionEnum::VIEW_MUZAKIS);
    $canViewMustahiks = $u->hasPermission(\App\Enums\PermissionEnum::VIEW_MUSTAHIKS);
    $canViewPermohonans = $u->hasPermission(\App\Enums\PermissionEnum::VIEW_PERMOHONANS);
    $canViewRegistrasi = $u->hasPermission(\App\Enums\PermissionEnum::VIEW_REGISTRASI);
    $canViewPrograms = $u->hasPermission(\App\Enums\PermissionEnum::VIEW_PROGRAMS);
    $canViewDonasi = $u->hasPermission(\App\Enums\PermissionEnum::VIEW_DONASI);
    $canVerifyDonasi = $u->hasPermission(\App\Enums\PermissionEnum::VERIFY_DONASI);
    $canViewPenyaluran = $u->hasPermission(\App\Enums\PermissionEnum::VIEW_PENYALURAN);
    $canViewAmilOps = $u->hasPermission(\App\Enums\PermissionEnum::VIEW_AMIL_OPERASIONAL);
    $canViewHibahOps = $u->hasPermission(\App\Enums\PermissionEnum::VIEW_HIBAH_OPERASIONAL);
    $canViewArsipSurat = $u->hasPermission(\App\Enums\PermissionEnum::VIEW_ARSIP_SURAT);
    $canViewAset = $u->hasPermission(\App\Enums\PermissionEnum::VIEW_ASET);

    $sidebarBadges = request()->attributes->get('_simbaznas_sidebar_badges');
    if (! is_array($sidebarBadges)) {
        $sidebarBadges = [
            'permohonans' => 0,
            'registrasi' => 0,
            'batch' => 0,
            'wa' => 0,
        ];
        try {
            if ($canViewPermohonans) {
                $sidebarBadges['permohonans'] = \App\Models\Permohonan::where('status', \App\Enums\StatusPermohonanEnum::PENDING_VERIFIKASI->value)->count();
            }
            if ($canViewRegistrasi) {
                $sidebarBadges['registrasi'] = \App\Models\Registration::where('status', \App\Enums\StatusRegistrasiEnum::PENDING_VERIFIKASI->value)->count();
            }
            if ($canVerifyDonasi) {
                $sidebarBadges['batch'] = \App\Models\DonasiBatch::whereIn('status', [\App\Models\DonasiBatch::STATUS_PENDING, \App\Models\DonasiBatch::STATUS_PARTIAL])->count();
            }
            if ($canViewDonasi) {
                $sidebarBadges['wa'] = \App\Models\Donasi::where('status', \App\Enums\DonationStatusEnum::APPROVED->value)
                    ->whereNull('wa_sent_at')
                    ->whereHas('muzaki', fn ($q) => $q->whereNotNull('no_hp')->where('no_hp', '!=', ''))
                    ->count();
            }
        } catch (\Throwable) {
            // Abaikan bila tabel belum dimigrasi pada test terisolasi
        }
        request()->attributes->set('_simbaznas_sidebar_badges', $sidebarBadges);
    }

    $sidebarIcons = [
        'overview' => ['M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z'],
        'users' => ['M18 18.72a9.094 9.094 0 003.741-.479 3 3 0 00-4.682-2.72m.94 3.198l.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0112 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 016 18.719m12 0a5.971 5.971 0 00-.941-3.197m0 0A5.995 5.995 0 0012 12.75a5.995 5.995 0 00-5.058 2.772m0 0a3 3 0 00-4.681 2.72 8.986 8.986 0 003.74.477m.94-3.197a5.971 5.971 0 00-.94 3.197M15 6.75a3 3 0 11-6 0 3 3 0 016 0zm6 3a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0zm-13.5 0a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0z'],
        'heart' => ['M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12z'],
        'in' => ['M12 19.5v-15m0 0l-6.75 6.75M12 4.5l6.75 6.75', 'M4.5 19.5h15'],
        'out' => ['M12 4.5v15m0 0l6.75-6.75M12 19.5l-6.75-6.75', 'M4.5 4.5h15'],
        'program' => ['M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'],
        'report' => ['M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z'],
        'verify' => ['M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z'],
        'landing' => ['M12 21a9.004 9.004 0 008.716-6.747M12 21a9.004 9.004 0 01-8.716-6.747M12 21c2.485 0 4.5-4.03 4.5-9S14.485 3 12 3m0 18c-2.485 0-4.5-4.03-4.5-9S9.515 3 12 3m0 0a8.997 8.997 0 017.843 4.582M12 3a8.997 8.997 0 00-7.843 4.582m15.686 0A11.953 11.953 0 0112 10.5c-2.998 0-5.74-1.1-7.843-2.918m15.686 0A8.959 8.959 0 0121 12c0 .778-.099 1.533-.284 2.253m0 0A17.919 17.919 0 0112 16.5c-3.162 0-6.133-.815-8.716-2.247m0 0A9.015 9.015 0 013 12c0-1.605.42-3.113 1.157-4.418'],
        'wa' => ['M8.625 12a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H8.25m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H12m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 01-2.555-.337A5.972 5.972 0 015.41 20.97a5.969 5.969 0 01-.474-.065 4.48 4.48 0 00.978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25z'],
        'audit' => ['M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z'],
    ];
@endphp

<div class="flex h-full flex-col overflow-hidden bg-white dark:bg-neutral-900">

    <div class="flex min-h-0 flex-1 flex-col overflow-y-auto" data-sidebar-scroll style="overflow-anchor: none;">

        {{-- Brand branding --}}
        <div class="flex items-center justify-between border-b border-slate-50 dark:border-neutral-800 px-5 py-3.5">
            <div class="flex items-center gap-3">
                <img src="{{ asset('img/garuda.webp') }}" alt="Garuda" class="h-9 w-9 flex-shrink-0 object-contain">
                <div>
                    <h1 class="font-display text-lg font-extrabold leading-none tracking-tight text-emerald-800">BAZNAS</h1>
                    <p class="text-[11px] font-semibold tracking-wider text-gold-600">KOTA KEDIRI</p>
                </div>
            </div>
        </div>

        {{-- User Profile Card --}}
        <div class="mx-3 my-3 rounded-2xl border border-emerald-100/50 dark:border-emerald-900/60 bg-emerald-50 dark:bg-emerald-900/30 px-4 py-3">
            <div class="flex items-center gap-3">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-700">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                    </svg>
                </div>
                <div class="min-w-0 flex-1">
                    <h4 class="truncate text-xs font-bold leading-none text-slate-800">{{ $u->name }}</h4>
                    <p class="mt-1 flex items-center gap-1 truncate text-[10px] font-semibold text-emerald-600">
                        <span class="inline-block h-1.5 w-1.5 shrink-0 animate-pulse rounded-full bg-emerald-500"></span>
                        <span class="truncate">{{ $u->role->label() }}{{ $u->bidang ? ' · ' . $u->bidang->shortLabel() : '' }}</span>
                    </p>
                </div>
            </div>
        </div>

        {{-- Navigation --}}
        <nav class="flex-1 space-y-0.5 px-3 pb-3">

            @php
                $groups = [
                    [
                        'key' => 'ringkasan',
                        'label' => 'Ringkasan',
                        'items' => array_values(array_filter([
                            ['route' => 'dashboard', 'label' => 'Dashboard', 'desc' => 'Statistik & metrik utama', 'icon' => 'overview'],
                            $canViewLaporan
                                ? ['route' => 'laporan.index', 'label' => 'Laporan', 'desc' => 'Rekap, filter & ekspor', 'icon' => 'report']
                                : null,
                        ])),
                    ],
                    [
                        'key' => 'manajemen',
                        'label' => 'Manajemen Data',
                        'items' => array_values(array_filter([
                            $canViewMuzakis
                                ? ['route' => 'muzakis.index', 'label' => 'Muzakki', 'desc' => 'Data muzakki / donatur', 'icon' => 'users']
                                : null,
                            $canViewMustahiks
                                ? ['route' => 'mustahiks.index', 'label' => 'Mustahik', 'desc' => 'Data mustahik / asnaf', 'icon' => 'heart']
                                : null,
                            $canViewPermohonans
                                ? ['route' => 'permohonans.index', 'label' => 'Permohonan', 'desc' => 'Verifikasi permohonan bantuan', 'icon' => 'program', 'badge' => $sidebarBadges['permohonans'], 'badgeKey' => 'permohonans']
                                : null,
                            $canViewRegistrasi
                                ? ['route' => 'verifikasi.registrasi.index', 'label' => 'Verifikasi Registrasi', 'desc' => 'Daftar muzaki & mustahik baru', 'icon' => 'verify', 'badge' => $sidebarBadges['registrasi'], 'badgeKey' => 'registrasi']
                                : null,
                            $canViewPrograms
                                ? ['route' => 'programs.index', 'label' => 'Program', 'desc' => 'Master program & media', 'icon' => 'program']
                                : null,
                        ])),
                    ],
                    [
                        'key' => 'transaksi',
                        'label' => 'Transaksi ZIS',
                        'items' => array_values(array_filter([
                            $canViewDonasi
                                ? ['route' => 'donasis.index', 'label' => 'Kas Masuk', 'desc' => 'Penerimaan zakat & infak', 'icon' => 'in']
                                : null,
                            $canVerifyDonasi
                                ? ['route' => 'admin.kas-masuk-batch.index', 'label' => 'Batch Kas Masuk', 'desc' => 'Verifikasi input massal UPZ', 'icon' => 'verify', 'badge' => $sidebarBadges['batch'], 'badgeKey' => 'batch']
                                : null,
                            $canViewDonasi
                                ? ['route' => 'admin.wa-kontrol', 'label' => 'Kontrol WA', 'desc' => 'Ucapan terima kasih donatur', 'icon' => 'wa', 'badge' => $sidebarBadges['wa'], 'badgeKey' => 'wa', 'badgeColor' => 'emerald']
                                : null,
                            $canViewPenyaluran
                                ? ['route' => 'penyalurans.index', 'label' => 'Kas Keluar', 'desc' => 'Penyaluran ke mustahik', 'icon' => 'out']
                                : null,
                        ])),
                    ],
                ];

                $pengaturanItems = array_values(array_filter([
                    $u->isAdmin()
                        ? ['route' => 'amils.index', 'label' => 'Amil', 'desc' => 'Kelola bidang & hak akses RBAC', 'icon' => 'users']
                        : null,
                    $u->isAdmin()
                        ? ['route' => 'landing-cms.index', 'label' => 'Landing Page CMS', 'desc' => 'Kelola konten halaman publik', 'icon' => 'landing']
                        : null,
                    $u->isSuperAdmin()
                        ? ['route' => 'admin.audit-logs.index', 'label' => 'Audit Log', 'desc' => 'Jejak perubahan data sistem', 'icon' => 'audit']
                        : null,
                ]));
            @endphp

            @foreach ($groups as $group)
                @if ($group['items'] !== [])
                    <div class="px-3 pb-1 pt-3 text-[10px] font-bold uppercase tracking-widest text-slate-400 dark:text-neutral-500">{{ $group['label'] }}</div>
                @endif
                @foreach ($group['items'] as $item)
                    @php
                        $active = $isActive($item['route']);
                        $badgeCount = (int) ($item['badge'] ?? 0);
                        $badgeColor = $item['badgeColor'] ?? 'amber';
                    @endphp
                    <a href="{{ route($item['route']) }}"
                        @if ($active) data-sidebar-active="1" @endif
                        class="group flex w-full items-center gap-3 rounded-xl px-3 py-2 text-left transition-all
                               {{ $active ? 'bg-emerald-800 text-white shadow-sm' : 'text-slate-600 dark:text-neutral-300 hover:bg-slate-50 dark:hover:bg-neutral-800 hover:text-slate-900 dark:hover:text-neutral-100' }}">
                        <div class="h-5 w-5 shrink-0 {{ $active ? 'text-white' : 'text-slate-400 dark:text-neutral-500 transition-transform group-hover:scale-105 group-hover:text-emerald-600 dark:group-hover:text-emerald-400' }}">
                            <svg class="h-full w-full" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                                @foreach ($sidebarIcons[$item['icon']] ?? [] as $iconPath)
                                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $iconPath }}" />
                                @endforeach
                            </svg>
                        </div>
                        <div class="min-w-0 flex-1 overflow-hidden">
                            <div class="text-xs font-semibold leading-none">{{ $item['label'] }}</div>
                            <div class="mt-1 truncate text-[9px] leading-none {{ $active ? 'text-emerald-100/80' : 'text-slate-400 dark:text-neutral-500' }}">{{ $item['desc'] }}</div>
                        </div>
                        @if ($badgeCount > 0)
                            <span @if (! empty($item['badgeKey'])) data-sidebar-badge="{{ $item['badgeKey'] }}" @endif
                                class="shrink-0 rounded-full px-1.5 py-0.5 text-[10px] font-bold leading-none tabular-nums
                                {{ $active
                                    ? 'bg-white/20 text-white'
                                    : ($badgeColor === 'emerald'
                                        ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/50 dark:text-emerald-300'
                                        : 'bg-amber-100 text-amber-800 dark:bg-amber-900/50 dark:text-amber-300') }}">
                                {{ $badgeCount > 99 ? '99+' : $badgeCount }}
                            </span>
                        @endif
                    </a>
                @endforeach

                @if ($group['label'] === 'Transaksi ZIS' && ($canViewAmilOps || $canViewHibahOps))
                    @php
                        $opsActive = $isActive('admin.amil-operasional') || $isActive('admin.hibah-operasional');
                    @endphp
                    <div class="pt-3"
                         x-data="{
                             openOps: {{ $opsActive ? 'true' : "localStorage.getItem('simbaznas_sidebar_ops_open') !== '0'" }},
                             toggleOps() {
                                 this.openOps = !this.openOps;
                                 localStorage.setItem('simbaznas_sidebar_ops_open', this.openOps ? '1' : '0');
                             }
                         }">
                        <div class="px-3 pb-1 text-[10px] font-bold uppercase tracking-widest text-slate-400 dark:text-neutral-500">
                            Operasional Lembaga
                        </div>
                        <button type="button"
                            @click="toggleOps()"
                            class="group flex w-full items-center justify-between gap-2 rounded-xl px-3 py-2 text-left transition-all
                                   {{ $opsActive ? 'bg-emerald-50 dark:bg-emerald-900/30 text-emerald-800 dark:text-emerald-300' : 'text-slate-600 dark:text-neutral-300 hover:bg-slate-50 dark:hover:bg-neutral-800 hover:text-slate-900 dark:hover:text-neutral-100' }}">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="h-5 w-5 shrink-0 {{ $opsActive ? 'text-emerald-700 dark:text-emerald-400' : 'text-slate-400 dark:text-neutral-500 group-hover:text-emerald-600 dark:group-hover:text-emerald-400' }}">
                                    <svg class="h-full w-full" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75M15 10.5a3 3 0 11-6 0 3 3 0 016 0zm3 0h.008v.008H18V10.5zm-12 0h.008v.008H6V10.5z" />
                                    </svg>
                                </div>
                                <div class="min-w-0 overflow-hidden">
                                    <div class="text-xs font-semibold leading-none">Amil Operasional</div>
                                    <div class="mt-1 truncate text-[9px] leading-none text-slate-400 dark:text-neutral-500">Operasional Amil &amp; Hibah</div>
                                </div>
                            </div>
                            <svg class="h-4 w-4 shrink-0 text-slate-400 transition-transform duration-200" :class="openOps ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
                            </svg>
                        </button>

                        <div x-show="openOps" data-sidebar-ops-menu class="mt-1 ml-4 space-y-1 border-l border-slate-200 dark:border-neutral-700 pl-3">
                            @if ($canViewAmilOps)
                                @php
                                    $amilOpsActive = $isActive('admin.amil-operasional');
                                @endphp
                                <a href="{{ route('admin.amil-operasional.index') }}"
                                    @if ($amilOpsActive) data-sidebar-active="1" @endif
                                    class="group flex w-full items-center gap-2.5 rounded-xl px-3 py-2 text-left transition-all
                                           {{ $amilOpsActive ? 'bg-emerald-800 text-white shadow-sm' : 'text-slate-600 dark:text-neutral-300 hover:bg-slate-50 dark:hover:bg-neutral-800 hover:text-slate-900 dark:hover:text-neutral-100' }}">
                                    <span class="h-1.5 w-1.5 rounded-full shrink-0 {{ $amilOpsActive ? 'bg-white' : 'bg-emerald-500' }}"></span>
                                    <div class="min-w-0 overflow-hidden">
                                        <div class="text-xs font-semibold leading-none">Amil Operasional</div>
                                        <div class="mt-1 truncate text-[9px] leading-none {{ $amilOpsActive ? 'text-emerald-100/80' : 'text-slate-400 dark:text-neutral-500' }}">Kas keluar saja</div>
                                    </div>
                                </a>
                            @endif

                            @if ($canViewHibahOps)
                                @php
                                    $hibahOpsActive = $isActive('admin.hibah-operasional');
                                @endphp
                                <a href="{{ route('admin.hibah-operasional.index') }}"
                                    @if ($hibahOpsActive) data-sidebar-active="1" @endif
                                    class="group flex w-full items-center gap-2.5 rounded-xl px-3 py-2 text-left transition-all
                                           {{ $hibahOpsActive ? 'bg-emerald-800 text-white shadow-sm' : 'text-slate-600 dark:text-neutral-300 hover:bg-slate-50 dark:hover:bg-neutral-800 hover:text-slate-900 dark:hover:text-neutral-100' }}">
                                    <span class="h-1.5 w-1.5 rounded-full shrink-0 {{ $hibahOpsActive ? 'bg-white' : 'bg-emerald-500' }}"></span>
                                    <div class="min-w-0 overflow-hidden">
                                        <div class="text-xs font-semibold leading-none">Hibah/APBD Operasional</div>
                                        <div class="mt-1 truncate text-[9px] leading-none {{ $hibahOpsActive ? 'text-emerald-100/80' : 'text-slate-400 dark:text-neutral-500' }}">Kas masuk &amp; kas keluar</div>
                                    </div>
                                </a>
                            @endif
                        </div>
                        @if (! $opsActive)
                            <script>
                                (function () {
                                    if (localStorage.getItem('simbaznas_sidebar_ops_open') === '0') {
                                        var m = document.currentScript && document.currentScript.previousElementSibling;
                                        if (m) m.style.display = 'none';
                                    }
                                })();
                            </script>
                        @endif
                    </div>
                @endif

                @if ($group['label'] === 'Transaksi ZIS' && ($canViewArsipSurat || $canViewAset))
                    @php
                        $admActive = $isActive('admin.administrasi.arsip-surat') || $isActive('admin.administrasi.aset');
                    @endphp
                    <div class="pt-3"
                         x-data="{
                             openAdm: {{ $admActive ? 'true' : "localStorage.getItem('simbaznas_sidebar_adm_open') !== '0'" }},
                             toggleAdm() {
                                 this.openAdm = !this.openAdm;
                                 localStorage.setItem('simbaznas_sidebar_adm_open', this.openAdm ? '1' : '0');
                             }
                         }">
                        <div class="px-3 pb-1 text-[10px] font-bold uppercase tracking-widest text-slate-400 dark:text-neutral-500">
                            Administrasi &amp; Aset
                        </div>
                        <button type="button"
                            @click="toggleAdm()"
                            class="group flex w-full items-center justify-between gap-2 rounded-xl px-3 py-2 text-left transition-all
                                   {{ $admActive ? 'bg-emerald-50 dark:bg-emerald-900/30 text-emerald-800 dark:text-emerald-300' : 'text-slate-600 dark:text-neutral-300 hover:bg-slate-50 dark:hover:bg-neutral-800 hover:text-slate-900 dark:hover:text-neutral-100' }}">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="h-5 w-5 shrink-0 {{ $admActive ? 'text-emerald-700 dark:text-emerald-400' : 'text-slate-400 dark:text-neutral-500 group-hover:text-emerald-600 dark:group-hover:text-emerald-400' }}">
                                    <svg class="h-full w-full" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12.75V12A2.25 2.25 0 014.5 9.75h15A2.25 2.25 0 0121.75 12v.75m-8.69-6.44l-2.12-2.12a1.5 1.5 0 00-1.061-.44H4.5A2.25 2.25 0 002.25 6v12a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9a2.25 2.25 0 00-2.25-2.25h-5.379a1.5 1.5 0 01-1.06-.44z" />
                                    </svg>
                                </div>
                                <div class="min-w-0 overflow-hidden">
                                    <div class="text-xs font-semibold leading-tight">Administrasi Surat dan Umum</div>
                                    <div class="mt-0.5 truncate text-[9px] leading-none text-slate-400 dark:text-neutral-500">Arsip surat &amp; penomoran aset</div>
                                </div>
                            </div>
                            <svg class="h-4 w-4 shrink-0 text-slate-400 transition-transform duration-200" :class="openAdm ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
                            </svg>
                        </button>

                        <div x-show="openAdm" class="mt-1 ml-4 space-y-1 border-l border-slate-200 dark:border-neutral-700 pl-3">
                            @if ($canViewArsipSurat)
                                @php
                                    $arsipActive = $isActive('admin.administrasi.arsip-surat');
                                @endphp
                                <a href="{{ route('admin.administrasi.arsip-surat.index') }}"
                                    @if ($arsipActive) data-sidebar-active="1" @endif
                                    class="group flex w-full items-center gap-2.5 rounded-xl px-3 py-2 text-left transition-all
                                           {{ $arsipActive ? 'bg-emerald-800 text-white shadow-sm' : 'text-slate-600 dark:text-neutral-300 hover:bg-slate-50 dark:hover:bg-neutral-800 hover:text-slate-900 dark:hover:text-neutral-100' }}">
                                    <span class="h-1.5 w-1.5 rounded-full shrink-0 {{ $arsipActive ? 'bg-white' : 'bg-emerald-500' }}"></span>
                                    <div class="min-w-0 overflow-hidden">
                                        <div class="text-xs font-semibold leading-none">Arsip Surat &amp; Permohonan</div>
                                        <div class="mt-1 truncate text-[9px] leading-none {{ $arsipActive ? 'text-emerald-100/80' : 'text-slate-400 dark:text-neutral-500' }}">Masuk, keluar &amp; proposal</div>
                                    </div>
                                </a>
                            @endif

                            @if ($canViewAset)
                                @php
                                    $asetActive = $isActive('admin.administrasi.aset');
                                @endphp
                                <a href="{{ route('admin.administrasi.aset.index') }}"
                                    @if ($asetActive) data-sidebar-active="1" @endif
                                    class="group flex w-full items-center gap-2.5 rounded-xl px-3 py-2 text-left transition-all
                                           {{ $asetActive ? 'bg-emerald-800 text-white shadow-sm' : 'text-slate-600 dark:text-neutral-300 hover:bg-slate-50 dark:hover:bg-neutral-800 hover:text-slate-900 dark:hover:text-neutral-100' }}">
                                    <span class="h-1.5 w-1.5 rounded-full shrink-0 {{ $asetActive ? 'bg-white' : 'bg-emerald-500' }}"></span>
                                    <div class="min-w-0 overflow-hidden">
                                        <div class="text-xs font-semibold leading-none">Penomoran Aset</div>
                                        <div class="mt-1 truncate text-[9px] leading-none {{ $asetActive ? 'text-emerald-100/80' : 'text-slate-400 dark:text-neutral-500' }}">Inventaris &amp; cetak label</div>
                                    </div>
                                </a>
                            @endif
                        </div>
                        @if (! $admActive)
                            <script>
                                (function () {
                                    if (localStorage.getItem('simbaznas_sidebar_adm_open') === '0') {
                                        var m = document.currentScript && document.currentScript.previousElementSibling;
                                        if (m) m.style.display = 'none';
                                    }
                                })();
                            </script>
                        @endif
                    </div>
                @endif
            @endforeach

            @if ($pengaturanItems !== [])
                @php
                    $pengaturanActive = $isActive('amils') || $isActive('landing-cms') || $isActive('admin.audit-logs');
                @endphp
                <div class="pt-3"
                     x-data="{
                         openPengaturan: {{ $pengaturanActive ? 'true' : "localStorage.getItem('simbaznas_sidebar_pengaturan_open') !== '0'" }},
                         togglePengaturan() {
                             this.openPengaturan = !this.openPengaturan;
                             localStorage.setItem('simbaznas_sidebar_pengaturan_open', this.openPengaturan ? '1' : '0');
                         }
                     }">
                    <button type="button"
                        @click="togglePengaturan()"
                        class="flex w-full items-center justify-between px-3 pb-1 text-[10px] font-bold uppercase tracking-widest text-slate-400 dark:text-neutral-500 hover:text-slate-600 dark:hover:text-neutral-300 transition">
                        <span>Pengaturan</span>
                        <svg class="h-3.5 w-3.5 transition-transform duration-200" :class="openPengaturan ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
                        </svg>
                    </button>

                    <div x-show="openPengaturan" class="space-y-0.5">
                        @foreach ($pengaturanItems as $pItem)
                            @php
                                $pActive = $isActive($pItem['route']);
                            @endphp
                            <a href="{{ route($pItem['route']) }}"
                                @if ($pActive) data-sidebar-active="1" @endif
                                class="group flex w-full items-center gap-3 rounded-xl px-3 py-2 text-left transition-all
                                       {{ $pActive ? 'bg-emerald-800 text-white shadow-sm' : 'text-slate-600 dark:text-neutral-300 hover:bg-slate-50 dark:hover:bg-neutral-800 hover:text-slate-900 dark:hover:text-neutral-100' }}">
                                <div class="h-5 w-5 shrink-0 {{ $pActive ? 'text-white' : 'text-slate-400 dark:text-neutral-500 transition-transform group-hover:scale-105 group-hover:text-emerald-600 dark:group-hover:text-emerald-400' }}">
                                    <svg class="h-full w-full" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                                        @foreach ($sidebarIcons[$pItem['icon']] ?? [] as $iconPath)
                                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $iconPath }}" />
                                        @endforeach
                                    </svg>
                                </div>
                                <div class="min-w-0 flex-1 overflow-hidden">
                                    <div class="text-xs font-semibold leading-none">{{ $pItem['label'] }}</div>
                                    <div class="mt-1 truncate text-[9px] leading-none {{ $pActive ? 'text-emerald-100/80' : 'text-slate-400 dark:text-neutral-500' }}">{{ $pItem['desc'] }}</div>
                                </div>
                            </a>
                        @endforeach
                    </div>
                    @if (! $pengaturanActive)
                        <script>
                            (function () {
                                if (localStorage.getItem('simbaznas_sidebar_pengaturan_open') === '0') {
                                    var m = document.currentScript && document.currentScript.previousElementSibling;
                                    if (m) m.style.display = 'none';
                                }
                            })();
                        </script>
                    @endif
                </div>
            @endif
        </nav>
    </div>  {{-- end scrollable area --}}

    {{-- Logout Section --}}
    <div class="shrink-0 border-t border-slate-100 dark:border-neutral-800 p-2.5">
        <form method="POST" action="{{ route('logout') }}" id="logout-form">
            @csrf
            <button type="button"
                onclick="window.confirmLogout()"
                class="group flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left text-red-600 transition-all hover:bg-red-50 dark:hover:bg-red-950/50">
                <svg class="h-5 w-5 shrink-0 text-red-400 transition-colors group-hover:text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9" />
                </svg>
                <div>
                    <span class="block text-xs font-bold leading-none">Keluar Portal</span>
                    <span class="mt-1 block text-[9px] text-slate-400 dark:text-neutral-500">Tutup sesi aman</span>
                </div>
            </button>
        </form>
    </div>

</div>