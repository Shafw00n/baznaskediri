<div class="flex flex-col h-full bg-white overflow-hidden">

    <div class="flex flex-col flex-1 min-h-0 overflow-y-auto">

        {{-- Brand branding --}}
        <div class="flex items-center justify-between px-6 py-4 border-b border-slate-50">
            <div class="flex items-center gap-3">
                <img src="{{ asset('img/garuda.png') }}" alt="Garuda" class="w-10 h-10 object-contain flex-shrink-0">
                <div>
                    <h1 class="font-display font-extrabold text-lg text-emerald-800 tracking-tight leading-none">BAZNAS</h1>
                    <p class="text-xs font-semibold text-gold-600 tracking-wider">KOTA KEDIRI</p>
                </div>
            </div>
        </div>

        {{-- User Profile Card --}}
        <div class="px-5 py-4 my-4 mx-3 bg-emerald-50 rounded-2xl border border-emerald-100/50">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-emerald-100 flex items-center justify-center text-emerald-700 shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                    </svg>
                </div>
                <div class="min-w-0 flex-1">
                    <h4 class="text-xs font-bold text-slate-800 truncate leading-none">{{ Auth::user()->name }}</h4>
                    <p class="text-[10px] text-emerald-600 font-semibold mt-1 flex items-center gap-0.5">
                        <span class="inline-block w-1.5 h-1.5 bg-emerald-500 rounded-full animate-pulse"></span>
                        Admin Amil
                    </p>
                </div>
            </div>
            <div class="mt-3 pt-2.5 border-t border-emerald-100">
                <span class="flex items-center gap-1 text-[10px] text-slate-400">
                    <svg class="w-3 h-3 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z" />
                    </svg>
                    Kediri, Jatim
                </span>
            </div>
        </div>

        {{-- Navigation Links --}}
        <nav class="flex-1 px-3 space-y-1">
            <div class="px-3 mb-2 text-[10px] font-bold text-slate-400 uppercase tracking-widest">Menu Navigasi</div>

            @php
            $navItems = [
            ['tab' => 'ringkasan', 'label' => 'Ringkasan', 'desc' => 'Statistik & metrik utama', 'icon' => 'overview'],
            ['tab' => 'muzakki', 'label' => 'Muzakki (Giver)', 'desc' => 'Kelola data pembayar zakat', 'icon' => 'users'],
            ['tab' => 'mustahik', 'label' => 'Mustahik (Recipient)', 'desc' => 'Kelola asnaf & penerima', 'icon' => 'heart'],
            ['tab' => 'transaksi', 'label' => 'Transaksi', 'desc' => 'Penerimaan & penyaluran', 'icon' => 'receipt'],
            ['tab' => 'laporan', 'label' => 'Laporan & Ekspor', 'desc' => 'Unduh laporan berkala', 'icon' => 'chart'],
            ];
            @endphp

            @foreach ($navItems as $item)
            <a href="{{ route('dashboard') }}?tab={{ $item['tab'] }}"
                class="w-full flex items-center gap-3 px-3 py-3 rounded-xl text-left transition-all group text-slate-600 hover:bg-slate-50 hover:text-slate-900">
                <div class="w-5 h-5 shrink-0 transition-transform group-hover:scale-105 text-slate-400 group-hover:text-emerald-600 flex-shrink-0">
                    @switch($item['icon'])
                    @case('overview')
                    <svg class="w-full h-full" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z" />
                    </svg>
                    @break
                    @case('users')
                    <svg class="w-full h-full" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 003.741-.479 3 3 0 00-4.682-2.72m.94 3.198l.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0112 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 016 18.719m12 0a5.971 5.971 0 00-.941-3.197m0 0A5.995 5.995 0 0012 12.75a5.995 5.995 0 00-5.058 2.772m0 0a3 3 0 00-4.681 2.72 8.986 8.986 0 003.74.477m.94-3.197a5.971 5.971 0 00-.94 3.197M15 6.75a3 3 0 11-6 0 3 3 0 016 0zm6 3a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0zm-13.5 0a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0z" />
                    </svg>
                    @break
                    @case('heart')
                    <svg class="w-full h-full" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12z" />
                    </svg>
                    @break
                    @case('receipt')
                    <svg class="w-full h-full" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75M15 10.5a3 3 0 11-6 0 3 3 0 016 0zm3 0h.008v.008H18V10.5zm-12 0h.008v.008H6V10.5z" />
                    </svg>
                    @break
                    @case('chart')
                    <svg class="w-full h-full" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" />
                    </svg>
                    @break
                    @endswitch
                </div>
                <div class="min-w-0 overflow-hidden">
                    <div class="text-xs font-semibold leading-none">{{ $item['label'] }}</div>
                    <div class="text-[9px] mt-1 truncate leading-none text-slate-400">
                        {{ $item['desc'] }}
                    </div>
                </div>
            </a>
            @endforeach
        </nav>
    </div>  {{-- end scrollable area --}}

    {{-- Logout Section — sticky di bawah, tidak ikut scroll --}}
    <div class="p-3 border-t border-slate-100 shrink-0">
        <form method="POST" action="{{ route('logout') }}" id="logout-form">
            @csrf
            <button type="button"
                onclick="window.confirmLogout()"
                class="w-full flex items-center gap-3 px-3 py-3 text-red-600 hover:bg-red-50 rounded-xl text-left transition-all group">
                <svg class="w-5 h-5 shrink-0 text-red-400 group-hover:text-red-600 transition-colors flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9" />
                </svg>
                <div>
                    <span class="text-xs font-bold leading-none block">Keluar Portal</span>
                    <span class="text-[9px] text-slate-400 mt-1 block">Tutup sesi aman</span>
                </div>
            </button>
        </form>
    </div>

</div>