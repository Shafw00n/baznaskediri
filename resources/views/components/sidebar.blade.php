@php
    $route = request()->route()?->getName() ?? '';
    $isActive = fn (string $prefix): bool => $route === $prefix || str_starts_with($route, $prefix . '.');
@endphp

<div class="flex h-full flex-col overflow-hidden bg-white dark:bg-neutral-900">

    <div class="flex min-h-0 flex-1 flex-col overflow-y-auto">

        {{-- Brand branding --}}
        <div class="flex items-center justify-between border-b border-slate-50 dark:border-neutral-800 px-6 py-4">
            <div class="flex items-center gap-3">
                <img src="{{ asset('img/garuda.webp') }}" alt="Garuda" class="h-10 w-10 flex-shrink-0 object-contain">
                <div>
                    <h1 class="font-display text-lg font-extrabold leading-none tracking-tight text-emerald-800">BAZNAS</h1>
                    <p class="text-xs font-semibold tracking-wider text-gold-600">KOTA KEDIRI</p>
                </div>
            </div>
        </div>

        {{-- User Profile Card --}}
        <div class="mx-3 my-4 rounded-2xl border border-emerald-100/50 dark:border-emerald-900/60 bg-emerald-50 dark:bg-emerald-900/30 px-5 py-4">
            <div class="flex items-center gap-3">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-700">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                    </svg>
                </div>
                <div class="min-w-0 flex-1">
                    <h4 class="truncate text-xs font-bold leading-none text-slate-800">{{ Auth::user()->name }}</h4>
                    <p class="mt-1 flex items-center gap-0.5 text-[10px] font-semibold text-emerald-600">
                        <span class="inline-block h-1.5 w-1.5 animate-pulse rounded-full bg-emerald-500"></span>
                        {{ Auth::user()->role->label() }}
                    </p>
                </div>
            </div>
        </div>

        {{-- Navigation --}}
        <nav class="flex-1 space-y-1 px-3">

            @php
                $groups = [
                    [
                        'label' => 'Ringkasan',
                        'items' => [
                            ['route' => 'dashboard', 'label' => 'Dashboard', 'desc' => 'Statistik & metrik utama', 'icon' => 'overview'],
                            ['route' => 'laporan.index', 'label' => 'Laporan', 'desc' => 'Rekap, filter & ekspor', 'icon' => 'report'],
                        ],
                    ],
                    [
                        'label' => 'Manajemen Data',
                        'items' => [
                            ['route' => 'muzakis.index', 'label' => 'Muzakki', 'desc' => 'Data muzakki / donatur', 'icon' => 'users'],
                            ['route' => 'mustahiks.index', 'label' => 'Mustahik', 'desc' => 'Data mustahik / asnaf', 'icon' => 'heart'],
                            ['route' => 'permohonans.index', 'label' => 'Permohonan', 'desc' => 'Verifikasi permohonan bantuan', 'icon' => 'program'],
                            ['route' => 'verifikasi.registrasi.index', 'label' => 'Verifikasi Registrasi', 'desc' => 'Daftar muzaki & mustahik baru', 'icon' => 'verify'],
                        ],
                    ],
                    [
                        'label' => 'Transaksi ZIS',
                        'items' => [
                            ['route' => 'donasis.index', 'label' => 'Kas Masuk', 'desc' => 'Penerimaan zakat & infak', 'icon' => 'in'],
                            ['route' => 'admin.kas-masuk-batch.index', 'label' => 'Batch Kas Masuk', 'desc' => 'Verifikasi input massal UPZ', 'icon' => 'verify'],
                            ['route' => 'admin.wa-kontrol', 'label' => 'Kontrol WA', 'desc' => 'Ucapan terima kasih donatur', 'icon' => 'wa'],
                            ['route' => 'penyalurans.index', 'label' => 'Kas Keluar', 'desc' => 'Penyaluran ke mustahik', 'icon' => 'out'],
                        ],
                    ],
                    [
                        'label' => 'Master & Lainnya',
                        'items' => array_values(array_filter([
                            Auth::user()->hasPermission(\App\Enums\PermissionEnum::VIEW_PROGRAMS)
                                ? ['route' => 'programs.index', 'label' => 'Program', 'desc' => 'Master program & media', 'icon' => 'program']
                                : null,
                            ['route' => 'landing-cms.index', 'label' => 'Landing Page CMS', 'desc' => 'Kelola konten halaman publik', 'icon' => 'landing'],
                            ['route' => 'profile.edit', 'label' => 'Profil Saya', 'desc' => 'Akun & pengaturan', 'icon' => 'profile'],
                        ])),
                    ],
                ];
            @endphp

            @if (Auth::user()->isAdmin())
                @php
                    $groups[1]['items'][] = ['route' => 'amils.index', 'label' => 'Amil', 'desc' => 'Kelola staff & operator', 'icon' => 'users'];
                @endphp
            @endif

            @foreach ($groups as $group)
                <div class="px-3 pb-1 pt-4 text-[10px] font-bold uppercase tracking-widest text-slate-400 dark:text-neutral-500">{{ $group['label'] }}</div>
                @foreach ($group['items'] as $item)
                    @php
                        $active = $isActive($item['route']);
                    @endphp
                    <a href="{{ route($item['route']) }}"
                        class="group flex w-full items-center gap-3 rounded-xl px-3 py-3 text-left transition-all
                               {{ $active ? 'bg-emerald-800 text-white shadow-sm' : 'text-slate-600 dark:text-neutral-300 hover:bg-slate-50 dark:hover:bg-neutral-800 hover:text-slate-900 dark:hover:text-neutral-100' }}">
                        <div class="h-5 w-5 shrink-0 {{ $active ? 'text-white' : 'text-slate-400 dark:text-neutral-500 transition-transform group-hover:scale-105 group-hover:text-emerald-600 dark:group-hover:text-emerald-400' }}">
                            @switch($item['icon'])
                            @case('overview')
                            <svg class="h-full w-full" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z" />
                            </svg>
                            @break
                            @case('users')
                            <svg class="h-full w-full" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 003.741-.479 3 3 0 00-4.682-2.72m.94 3.198l.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0112 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 016 18.719m12 0a5.971 5.971 0 00-.941-3.197m0 0A5.995 5.995 0 0012 12.75a5.995 5.995 0 00-5.058 2.772m0 0a3 3 0 00-4.681 2.72 8.986 8.986 0 003.74.477m.94-3.197a5.971 5.971 0 00-.94 3.197M15 6.75a3 3 0 11-6 0 3 3 0 016 0zm6 3a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0zm-13.5 0a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0z" />
                            </svg>
                            @break
                            @case('heart')
                            <svg class="h-full w-full" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12z" />
                            </svg>
                            @break
                            @case('in')
                            <svg class="h-full w-full" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 19.5v-15m0 0l-6.75 6.75M12 4.5l6.75 6.75" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 19.5h15" />
                            </svg>
                            @break
                            @case('out')
                            <svg class="h-full w-full" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m0 0l6.75-6.75M12 19.5l-6.75-6.75" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 4.5h15" />
                            </svg>
                            @break
                            @case('program')
                            <svg class="h-full w-full" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                            @break
                            @case('report')
                            <svg class="h-full w-full" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" />
                            </svg>
                            @break
                            @case('profile')
                            <svg class="h-full w-full" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17.982 18.725A7.488 7.488 0 0012 15.75a7.488 7.488 0 00-5.982 2.975m11.963 0a9 9 0 10-11.963 0m11.963 0A8.966 8.966 0 0112 21a8.966 8.966 0 01-5.982-2.275M15 9.75a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            @break
                            @case('verify')
                            <svg class="h-full w-full" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            @break
                            @case('landing')
                            <svg class="h-full w-full" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 21a9.004 9.004 0 008.716-6.747M12 21a9.004 9.004 0 01-8.716-6.747M12 21c2.485 0 4.5-4.03 4.5-9S14.485 3 12 3m0 18c-2.485 0-4.5-4.03-4.5-9S9.515 3 12 3m0 0a8.997 8.997 0 017.843 4.582M12 3a8.997 8.997 0 00-7.843 4.582m15.686 0A11.953 11.953 0 0112 10.5c-2.998 0-5.74-1.1-7.843-2.918m15.686 0A8.959 8.959 0 0121 12c0 .778-.099 1.533-.284 2.253m0 0A17.919 17.919 0 0112 16.5c-3.162 0-6.133-.815-8.716-2.247m0 0A9.015 9.015 0 013 12c0-1.605.42-3.113 1.157-4.418" />
                            </svg>
                            @break
                            @case('wa')
                            <svg class="h-full w-full" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H8.25m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H12m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 01-2.555-.337A5.972 5.972 0 015.41 20.97a5.969 5.969 0 01-.474-.065 4.48 4.48 0 00.978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25z" />
                            </svg>
                            @break
                            @endswitch
                        </div>
                        <div class="min-w-0 overflow-hidden">
                            <div class="text-xs font-semibold leading-none">{{ $item['label'] }}</div>
                            <div class="mt-1 truncate text-[9px] leading-none {{ $active ? 'text-emerald-100/80' : 'text-slate-400 dark:text-neutral-500' }}">{{ $item['desc'] }}</div>
                        </div>
                    </a>
                @endforeach
            @endforeach
        </nav>
    </div>  {{-- end scrollable area --}}

    {{-- Logout Section --}}
    <div class="shrink-0 border-t border-slate-100 p-3">
        <form method="POST" action="{{ route('logout') }}" id="logout-form">
            @csrf
            <button type="button"
                onclick="window.confirmLogout()"
                class="group flex w-full items-center gap-3 rounded-xl px-3 py-3 text-left text-red-600 transition-all hover:bg-red-50 dark:hover:bg-red-950/50">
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