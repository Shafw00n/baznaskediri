<x-app-layout>
    <x-slot name="title">{{ __('Dashboard') }}</x-slot>

    <div x-data="dashboardPage()" x-init="init()" class="space-y-6 p-6 lg:p-8">
        <section class="space-y-6">
            <div x-show="activeTab === 'ringkasan'" x-cloak>
                <div class="grid gap-6 xl:grid-cols-[1.35fr_0.85fr]">
                    <div class="space-y-6">
                        <div class="grid gap-2 md:grid-cols-2 xl:grid-cols-4">
                            <div class="rounded-[1.75rem] border border-slate-200 bg-white p-5 shadow-sm">
                                <div class="flex items-center justify-between mb-4">
                                    <span class="text-xs font-semibold uppercase tracking-[0.24em] text-emerald-700">Zakat & Infak Terkumpul</span>
                                    <span class="rounded-full bg-emerald-50 px-3 py-1 text-[11px] font-semibold text-emerald-700">Total Masuk</span>
                                </div>
                                <p class="text-2xl font-semibold text-slate-900" x-text="formatCurrency(totalDonasi)"></p>
                                <div class="mt-3 space-y-2 text-xs text-slate-500">
                                    <div class="flex items-center justify-between"><span>Maal</span><span class="font-semibold text-slate-900" x-text="formatCurrency(totalDonasi * 0.78)"></span></div>
                                    <div class="flex items-center justify-between"><span>Fitrah</span><span class="font-semibold text-slate-900" x-text="formatCurrency(totalDonasi * 0.22)"></span></div>
                                </div>
                            </div>
                            <div class="rounded-[1.75rem] border border-slate-200 bg-white p-5 shadow-sm">
                                <div class="flex items-center justify-between mb-4">
                                    <span class="text-xs font-semibold uppercase tracking-[0.24em] text-amber-700">Dana Disalurkan</span>
                                    <span class="rounded-full bg-amber-50 px-3 py-1 text-[11px] font-semibold text-amber-700">Asnaf</span>
                                </div>
                                <p class="text-2xl font-semibold text-slate-900" x-text="formatCurrency(totalPenyaluran)"></p>
                                <div class="mt-3 text-xs text-slate-500" x-text="totalMustahik + ' Mustahik terbantu • Penyaluran tepat sasaran'"></div>
                            </div>
                            <div class="rounded-[1.75rem] border border-slate-200 bg-white p-5 shadow-sm">
                                <div class="flex items-center justify-between mb-4">
                                    <span class="text-xs font-semibold uppercase tracking-[0.24em] text-sky-700">Sisa Kas Penyaluran</span>
                                    <span class="rounded-full bg-slate-100 px-3 py-1 text-[11px] font-semibold text-slate-700">Efisiensi</span>
                                </div>
                                <p class="text-2xl font-semibold text-slate-900" x-text="formatCurrency(totalSaldo)"></p>
                                <p class="mt-3 text-xs text-slate-500">Efisiensi kas: <span class="font-semibold text-slate-900" x-text="Math.round(totalSaldo / Math.max(totalDonasi, 1) * 100) + '%' "></span></p>
                            </div>
                            <div class="rounded-[1.75rem] border border-slate-200 bg-white p-5 shadow-sm">
                                <div class="flex items-center justify-between mb-4">
                                    <span class="text-xs font-semibold uppercase tracking-[0.24em] text-emerald-700">Muzakki / Mustahik</span>
                                    <span class="rounded-full bg-emerald-50 px-3 py-1 text-[11px] font-semibold text-emerald-700">Terverifikasi</span>
                                </div>
                                <p class="text-2xl font-semibold text-slate-900" x-text="totalMuzakki + totalMustahik + ' Jiwa'"></p>
                                <p class="mt-3 text-xs text-slate-500" x-text="pendingMustahik + ' Pending • Butuh Verifikasi' "></p>
                            </div>
                        </div>

                        <div class="rounded-[2rem] border border-slate-200 bg-white p-6 shadow-sm">
                            <div class="mb-5 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                                <div>
                                    <p class="text-sm font-semibold text-slate-900">Tren Pengumpulan & Penyaluran</p>
                                    <p class="mt-1 text-xs text-slate-500">Diagram batang 6 bulan terakhir</p>
                                </div>
                                <div class="flex items-center gap-3 text-xs text-slate-500">
                                    <span class="inline-flex items-center gap-2"><span class="h-2 w-2 rounded-full bg-emerald-700"></span> Pengumpulan</span>
                                    <span class="inline-flex items-center gap-2"><span class="h-2 w-2 rounded-full bg-amber-500"></span> Penyaluran</span>
                                </div>
                            </div>
                            <div class="relative overflow-hidden rounded-[1.5rem] border border-slate-100 bg-slate-50 p-5">
                                <svg viewBox="0 0 600 280" class="w-full overflow-visible">
                                    <defs>
                                        <linearGradient id="barGreen" x1="0" y1="0" x2="0" y2="1">
                                            <stop offset="0%" stop-color="#047857" />
                                            <stop offset="100%" stop-color="#34d399" />
                                        </linearGradient>
                                        <linearGradient id="barGold" x1="0" y1="0" x2="0" y2="1">
                                            <stop offset="0%" stop-color="#f59e0b" />
                                            <stop offset="100%" stop-color="#fbbf24" />
                                        </linearGradient>
                                    </defs>
                                    <g transform="translate(50,20)">
                                        <g stroke="#e2e8f0" stroke-width="1">
                                            @for ($i = 0; $i
                                            <= 4; $i++)
                                                <line x1="0" x2="500" y1="{{ 45 * $i }}" y2="{{ 45 * $i }}" />
                                            @endfor
                                        </g>
                                        @php
                                        $months = ['Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul'];
                                        $penerimaan = [85000000, 92000000, 78000000, 105000000, 98000000, 112000000];
                                        $penyaluran = [62000000, 75000000, 69000000, 88000000, 81000000, 95000000];
                                        $maxVal = max(max($penerimaan), max($penyaluran));
                                        @endphp
                                        @foreach ($months as $idx => $month)
                                        @php
                                        $x = $idx * 80;
                                        $h1 = ($penerimaan[$idx] / $maxVal) * 200;
                                        $h2 = ($penyaluran[$idx] / $maxVal) * 200;
                                        @endphp
                                        <rect x="{{ $x }}" y="{{ 220 - $h1 }}" width="20" height="{{ $h1 }}" rx="8" fill="url(#barGreen)">
                                            <title>{{ $month }}: Rp {{ number_format($penerimaan[$idx], 0, ',', '.') }}</title>
                                        </rect>
                                        <rect x="{{ $x + 26 }}" y="{{ 220 - $h2 }}" width="20" height="{{ $h2 }}" rx="8" fill="url(#barGold)">
                                            <title>{{ $month }}: Rp {{ number_format($penyaluran[$idx], 0, ',', '.') }}</title>
                                        </rect>
                                        <text x="{{ $x + 18 }}" y="250" text-anchor="middle" font-size="11" fill="#64748b">{{ $month }}</text>
                                        @endforeach
                                    </g>
                                </svg>
                            </div>
                        </div>
                    </div>

                    <aside class="space-y-6">
                        <div class="rounded-[2rem] border border-slate-200 bg-white p-6 shadow-sm">
                            <div class="mb-5">
                                <p class="text-xs font-semibold uppercase tracking-[0.24em] text-slate-400">Penyebaran Zakat per Asnaf</p>
                                <h2 class="mt-3 text-lg font-semibold text-slate-900">Distribusi berdasarkan asnaf utama</h2>
                            </div>
                            <template x-for="item in asnafDistribution" :key="item.label">
                                <div class="space-y-2">
                                    <div class="flex items-center justify-between text-sm text-slate-600">
                                        <span x-text="item.label"></span>
                                        <span class="font-semibold text-slate-900" x-text="item.percent + '% (Rp ' + item.amount.toLocaleString('id-ID') + ')' "></span>
                                    </div>
                                    <div class="h-3 rounded-full bg-slate-100 overflow-hidden">
                                        <div class="h-full rounded-full" :class="item.color" :style="`width: ${item.percent}%`"></div>
                                    </div>
                                </div>
                            </template>
                            <div class="mt-6 rounded-[1.75rem] bg-emerald-50 p-4 text-sm text-slate-700">
                                <div class="mb-2 flex items-center gap-2 text-emerald-700 font-semibold">
                                    <span class="inline-flex h-2.5 w-2.5 rounded-full bg-emerald-700"></span>
                                    Catatan Amil Hari Ini
                                </div>
                                <p>Silakan lakukan validasi permohonan santunan di tab Mustahik untuk mencairkan bantuan pekan ini.</p>
                            </div>
                        </div>
                    </aside>
                </div>

                <div class="rounded-[2rem] border border-slate-200 bg-white p-6 shadow-sm">
                    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <p class="text-sm font-semibold text-slate-900">Mutasi Terbaru</p>
                            <p class="mt-1 text-xs text-slate-500">5 transaksi kas terakhir</p>
                        </div>
                        <button type="button" @@click="activeTab = 'transaksi'" class="text-sm font-semibold text-emerald-700 hover:text-emerald-800">Lihat Semua</button>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-sm text-slate-700">
                            <thead class="bg-slate-50 text-left text-xs uppercase tracking-[0.24em] text-slate-500">
                                <tr>
                                    <th class="px-4 py-3">Tanggal</th>
                                    <th class="px-4 py-3">Nama / Jenis</th>
                                    <th class="px-4 py-3">Metode</th>
                                    <th class="px-4 py-3">Petugas</th>
                                    <th class="px-4 py-3 text-right">Nominal</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white">
                                <template x-for="tx in transactions.slice(0,5)" :key="tx.id">
                                    <tr>
                                        <td class="px-4 py-4 text-slate-500" x-text="tx.tanggal"></td>
                                        <td class="px-4 py-4">
                                            <div class="font-semibold text-slate-900" x-text="tx.namaPihak"></div>
                                            <div class="text-xs text-slate-400" x-text="tx.jenis + ' • ' + (tx.tipe === 'penerimaan' ? 'Penerimaan' : 'Penyaluran')"></div>
                                        </td>
                                        <td class="px-4 py-4" x-text="tx.metode"></td>
                                        <td class="px-4 py-4" x-text="tx.amilPetugas"></td>
                                        <td class="px-4 py-4 text-right font-semibold" :class="tx.tipe === 'penerimaan' ? 'text-emerald-700' : 'text-amber-600'" x-text="(tx.tipe === 'penerimaan' ? '+Rp ' : '-Rp ') + tx.jumlah.toLocaleString('id-ID')"></td>
                                    </tr>
                                </template>
                                <tr x-show="transactions.length === 0">
                                    <td colspan="5" class="px-4 py-8 text-center text-sm text-slate-400">Belum ada transaksi.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div x-show="activeTab === 'muzakki'" x-cloak>
                <div class="rounded-[2rem] border border-slate-200 bg-white p-6 shadow-sm">
                    <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
                        <div>
                            <p class="text-sm font-semibold text-slate-900">Manajemen Muzakki</p>
                            <p class="mt-1 text-xs text-slate-500">Kelola data pembayar zakat dengan cepat.</p>
                        </div>
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                            <input type="search" x-model="muzakkiSearch" placeholder="Cari nama, NIK, alamat..." class="w-full rounded-full border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/10 sm:w-80" />
                            <button type="button" @@click="showMuzakkiModal = true" class="inline-flex items-center justify-center rounded-full bg-emerald-700 px-5 py-3 text-sm font-semibold text-white shadow-sm shadow-emerald-700/10 transition hover:bg-emerald-800">Tambah Muzakki</button>
                        </div>
                    </div>
                </div>

                <div class="rounded-[2rem] border border-slate-200 bg-white p-6 shadow-sm">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-sm text-slate-700">
                            <thead class="bg-slate-50 text-left text-xs uppercase tracking-[0.24em] text-slate-500">
                                <tr>
                                    <th class="px-4 py-3">Nama</th>
                                    <th class="px-4 py-3">NIK</th>
                                    <th class="px-4 py-3">Telepon</th>
                                    <th class="px-4 py-3">Alamat</th>
                                    <th class="px-4 py-3 text-right">Total Zakat</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white">
                                <template x-for="muzakki in filteredMuzakki" :key="muzakki.id">
                                    <tr class="hover:bg-slate-50">
                                        <td class="px-4 py-4 font-semibold text-slate-900" x-text="muzakki.nama"></td>
                                        <td class="px-4 py-4 text-slate-500" x-text="muzakki.nik"></td>
                                        <td class="px-4 py-4 text-slate-500" x-text="muzakki.telepon"></td>
                                        <td class="px-4 py-4 text-slate-500 truncate max-w-xs" x-text="muzakki.alamat"></td>
                                        <td class="px-4 py-4 text-right font-semibold text-emerald-700" x-text="formatCurrency(muzakki.totalZakat)"></td>
                                    </tr>
                                </template>
                                <tr x-show="filteredMuzakki.length === 0">
                                    <td colspan="5" class="px-4 py-8 text-center text-sm text-slate-400">Tidak ada muzakki yang cocok.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div x-show="activeTab === 'mustahik'" x-cloak x-data="{ mustahik: {} }" class="space-y-6">

                {{-- Action Header --}}
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-white p-6 rounded-2xl border border-slate-100 shadow-sm">
                    <div>
                        <h2 class="font-display font-bold text-xl text-slate-800 tracking-tight flex items-center gap-2">
                            <svg class="w-5 h-5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12z" />
                            </svg>
                            <span>Verifikasi &amp; Data Mustahik (Recipients)</span>
                        </h2>
                        <p class="text-slate-500 text-xs mt-1">Data 8 Asnaf yang berhak menerima penyaluran dana Zakat, Infaq, dan Sedekah Kota Kediri.</p>
                    </div>
                    <button @@click="openAddMustahikModal()"
                        class="px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-semibold flex items-center gap-2 shadow-md shadow-emerald-600/10 transition-all cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m6-6H6" />
                        </svg>
                        <span>Tambah Mustahik / Ajuan</span>
                    </button>
                </div>

                {{-- Filter & Search Panel --}}
                <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-sm space-y-4">
                    <div class="flex flex-col md:flex-row gap-4">
                        {{-- Search bar --}}
                        <div class="flex-1 bg-slate-50 px-4 py-2.5 rounded-xl border border-slate-200 flex items-center gap-3">
                            <svg class="w-[18px] h-[18px] text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                            </svg>
                            <input type="text" x-model="mustahikSearch"
                                placeholder="Cari berdasarkan nama Mustahik, NIK, atau kelurahan..."
                                class="w-full bg-transparent text-xs text-slate-800 outline-none border-none placeholder-slate-400 font-medium">
                        </div>

                        {{-- Asnaf selectors --}}
                        <div class="flex gap-1.5 overflow-x-auto pb-1 md:pb-0">
                            <button @@click="mustahikFilter = 'all'"
                                :class="mustahikFilter === 'all' ? 'bg-emerald-600 text-white border-emerald-600 shadow-xs' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50'"
                                class="px-3 py-2 rounded-xl text-xs font-bold whitespace-nowrap transition-all border cursor-pointer">
                                Semua Golongan
                            </button>
                            <template x-for="cat in ['Fakir','Miskin','Amil','Muallaf','Riqab','Gharim','Fisabilillah','Ibnu Sabil']">
                                <button @@click="mustahikFilter = cat"
                                    :class="mustahikFilter === cat ? 'bg-emerald-600 text-white border-emerald-600 shadow-xs' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50'"
                                    class="px-3 py-2 rounded-xl text-xs font-bold whitespace-nowrap transition-all border cursor-pointer">
                                    <span x-text="cat"></span>
                                </button>
                            </template>
                        </div>
                    </div>
                </div>

                {{-- Mustahik Cards Grid --}}
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-2">
                    <template x-if="filteredMustahik.length === 0">
                        <div class="col-span-full text-center py-16 bg-white rounded-2xl border border-slate-100 text-slate-400 text-xs">
                            Tidak ada Mustahik ditemukan yang memenuhi kriteria pencarian dan filter Anda.
                        </div>
                    </template>
                    <template x-for="mus in filteredMustahik" :key="mus.id">
                        <div class="bg-white rounded-2xl border border-slate-100 shadow-sm hover:shadow-md hover:border-slate-200 transition-all p-5 flex flex-col justify-between">
                            <div>
                                {{-- Top Badge asnaf and Status --}}
                                <div class="flex items-center justify-between gap-2 mb-4">
                                    <span class="px-2.5 py-0.5 text-[9px] font-bold uppercase tracking-wider rounded border"
                                        :class="asnafColor(mus.kategori)">
                                        Asnaf <span x-text="mus.kategori"></span>
                                    </span>
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 text-[10px] font-bold rounded-full"
                                        :class="mus.statusPersetujuan === 'Disetujui' ? 'bg-emerald-50 text-emerald-700' : (mus.statusPersetujuan === 'Ditolak' ? 'bg-red-50 text-red-700' : 'bg-amber-50 text-amber-700')">
                                        <template x-if="mus.statusPersetujuan === 'Disetujui'">
                                            <span class="flex items-center gap-1">
                                                <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                </svg>
                                                <span>Disetujui</span>
                                            </span>
                                        </template>
                                        <template x-if="mus.statusPersetujuan === 'Ditolak'">
                                            <span class="flex items-center gap-1">
                                                <svg class="w-3.5 h-3.5 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.75 9.75l4.5 4.5m0-4.5l-4.5 4.5M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                </svg>
                                                <span>Ditolak</span>
                                            </span>
                                        </template>
                                        <template x-if="mus.statusPersetujuan === 'Pending'">
                                            <span class="flex items-center gap-1">
                                                <svg class="w-3.5 h-3.5 text-amber-600 animate-pulse" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                </svg>
                                                <span>Verifikasi</span>
                                            </span>
                                        </template>
                                    </span>
                                </div>

                                {{-- Profile detail --}}
                                <div class="space-y-1">
                                    <h3 class="font-display font-bold text-slate-800 text-base" x-text="mus.nama"></h3>
                                    <p class="text-[10px] text-slate-400 font-medium font-mono" x-text="'NIK: ' + mus.nik"></p>
                                </div>

                                {{-- Contact & Alamat info --}}
                                <div class="mt-4 space-y-2 border-t border-b border-slate-50 py-3 text-xs text-slate-500">
                                    <div class="flex items-center gap-2">
                                        <svg class="w-4 h-4 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 002.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 01-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 00-1.091-.852H4.5A2.25 2.25 0 002.25 4.5v2.25z" />
                                        </svg>
                                        <span class="font-medium" x-text="mus.telepon"></span>
                                    </div>
                                    <div class="flex items-start gap-2">
                                        <svg class="w-4 h-4 text-slate-300 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z" />
                                        </svg>
                                        <span class="font-medium leading-relaxed" x-text="mus.alamat"></span>
                                    </div>
                                </div>

                                {{-- Keterangan --}}
                                <template x-if="mus.keterangan">
                                    <p class="mt-3 text-[11px] text-slate-500 bg-slate-50 p-2.5 rounded-lg border border-slate-100/50 leading-relaxed font-medium">
                                        <span class="font-bold text-slate-600">Alasan:</span> <span x-text="mus.keterangan"></span>
                                    </p>
                                </template>
                            </div>

                            {{-- Bottom actions --}}
                            <div class="mt-5 pt-4 border-t border-slate-50">
                                <template x-if="mus.statusPersetujuan === 'Pending'">
                                    <div class="flex items-center gap-2">
                                        <button @@click="openApprovalModal(mus.id)"
                                            class="flex-1 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold transition-all cursor-pointer flex items-center justify-center gap-1.5 shadow-sm">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                            </svg>
                                            Setujui &amp; Salurkan
                                        </button>
                                        <button @@click="rejectMustahik(mus.id)"
                                            class="py-2 px-3 bg-red-50 hover:bg-red-100 text-red-700 rounded-xl text-xs font-bold transition-all cursor-pointer"
                                            title="Tolak Pengajuan">Tolak</button>
                                    </div>
                                </template>
                                <template x-if="mus.statusPersetujuan !== 'Pending'">
                                    <div class="flex justify-between items-center text-xs">
                                        <div>
                                            <span class="text-slate-400 font-medium block">Total Bantuan</span>
                                            <span class="text-sm font-bold text-slate-800 font-mono mt-0.5 flex items-center gap-1">
                                                <svg class="w-3.5 h-3.5 text-gold-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                </svg>
                                                <span x-text="formatCurrency(mus.bantuanDiterima)"></span>
                                            </span>
                                        </div>
                                        <div class="flex gap-1.5">
                                            <button @@click="openEditMustahikModal(mus)"
                                                class="p-1.5 hover:bg-slate-50 text-slate-400 hover:text-slate-600 rounded-lg border border-slate-100/50 transition-all cursor-pointer"
                                                title="Ubah Profil">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10" />
                                                </svg>
                                            </button>
                                            <button @@click="deleteMustahik(mus.id)"
                                                class="p-1.5 hover:bg-red-50 text-slate-400 hover:text-red-600 rounded-lg border border-slate-100/50 transition-all cursor-pointer"
                                                title="Hapus">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                                                </svg>
                                            </button>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            <div x-show="activeTab === 'transaksi'" x-cloak>
                <div class="rounded-[2rem] border border-slate-200 bg-white p-6 shadow-sm">
                    <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
                        <div>
                            <p class="text-sm font-semibold text-slate-900">Transaksi & Buku Kas</p>
                            <p class="mt-1 text-xs text-slate-500">Riwayat kas masuk dan keluar lengkap.</p>
                        </div>
                        <button type="button" @@click="showTransactionPanel = true" class="inline-flex items-center justify-center rounded-full bg-emerald-700 px-5 py-3 text-sm font-semibold text-white shadow-sm shadow-emerald-700/10 transition hover:bg-emerald-800">Tambah Transaksi Baru</button>
                    </div>
                </div>

                <div class="rounded-[2rem] border border-slate-200 bg-white p-6 shadow-sm">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-sm text-slate-700">
                            <thead class="bg-slate-50 text-left text-xs uppercase tracking-[0.24em] text-slate-500">
                                <tr>
                                    <th class="px-4 py-3">Tanggal</th>
                                    <th class="px-4 py-3">ID Transaksi</th>
                                    <th class="px-4 py-3">Nama Pihak</th>
                                    <th class="px-4 py-3">Jenis</th>
                                    <th class="px-4 py-3">Metode</th>
                                    <th class="px-4 py-3">Petugas</th>
                                    <th class="px-4 py-3 text-right">Nominal</th>
                                    <th class="px-4 py-3">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white">
                                <template x-for="tx in transactions" :key="tx.id">
                                    <tr class="hover:bg-slate-50">
                                        <td class="px-4 py-4 text-slate-500" x-text="tx.tanggal"></td>
                                        <td class="px-4 py-4 font-medium text-slate-900" x-text="tx.id"></td>
                                        <td class="px-4 py-4 text-slate-700" x-text="tx.namaPihak"></td>
                                        <td class="px-4 py-4 text-slate-700" x-text="tx.jenis"></td>
                                        <td class="px-4 py-4 text-slate-700" x-text="tx.metode"></td>
                                        <td class="px-4 py-4 text-slate-700" x-text="tx.amilPetugas"></td>
                                        <td class="px-4 py-4 text-right font-semibold" :class="tx.tipe === 'penerimaan' ? 'text-emerald-700' : 'text-amber-600'" x-text="(tx.tipe === 'penerimaan' ? '+Rp ' : '-Rp ') + tx.jumlah.toLocaleString('id-ID')"></td>
                                        <td class="px-4 py-4 space-x-2">
                                            <button type="button" @@click="openReceipt(tx)" class="rounded-full bg-slate-100 px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-200">Kuitansi</button>
                                            <button type="button" @@click="deleteTransaction(tx.id)" class="rounded-full bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-700 transition hover:bg-rose-100">Hapus</button>
                                        </td>
                                    </tr>
                                </template>
                                <tr x-show="transactions.length === 0">
                                    <td colspan="8" class="px-4 py-8 text-center text-sm text-slate-400">Belum ada transaksi.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div x-show="activeTab === 'laporan'" x-cloak>
                <div class="rounded-[2rem] border border-slate-200 bg-white p-6 shadow-sm">
                    <div class="grid gap-6 lg:grid-cols-[1.3fr_0.9fr]">
                        <div>
                            <p class="text-sm font-semibold text-slate-900">Laporan & Audit</p>
                            <p class="mt-1 text-xs text-slate-500">Ringkasan laporan keuangan & export data.</p>
                        </div>
                        <div class="rounded-[1.75rem] bg-emerald-50 p-5 text-slate-700">
                            <p class="text-xs uppercase tracking-[0.24em] text-emerald-700">OPINI AUDIT</p>
                            <p class="mt-2 text-xl font-semibold text-slate-900">WTP - Wajar Tanpa Pengecualian</p>
                        </div>
                    </div>
                </div>

                <div class="rounded-[2rem] border border-slate-200 bg-white p-6 shadow-sm">
                    <div class="grid gap-4 md:grid-cols-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-500">Tahun Anggaran</label>
                            <select x-model="reportYear" class="mt-2 w-full rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/10">
                                <option value="2026">2026</option>
                                <option value="2025">2025</option>
                                <option value="2024">2024</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-500">Kuartal</label>
                            <select x-model="reportQuarter" class="mt-2 w-full rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/10">
                                <option value="all">Semua Kuartal</option>
                                <option value="I">Q1</option>
                                <option value="II">Q2</option>
                                <option value="III">Q3</option>
                                <option value="IV">Q4</option>
                            </select>
                        </div>
                        <div class="flex items-end">
                            <button type="button" @@click="generatePreview()" class="w-full rounded-full bg-emerald-700 px-5 py-3 text-sm font-semibold text-white shadow-sm shadow-emerald-700/10 transition hover:bg-emerald-800">Tampilkan Preview</button>
                        </div>
                    </div>
                </div>

                <div class="rounded-[2rem] border border-slate-200 bg-white p-6 shadow-sm">
                    <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <p class="text-sm font-semibold text-slate-900">Unduh Laporan</p>
                            <p class="mt-1 text-xs text-slate-500">Simulasikan unduhan file dengan progress bar.</p>
                        </div>
                        <div class="flex flex-wrap gap-3">
                            <button type="button" @@click="downloadReport('excel')" class="rounded-full border border-slate-200 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Excel (.xlsx)</button>
                            <button type="button" @@click="downloadReport('pdf')" class="rounded-full border border-slate-200 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">PDF (.pdf)</button>
                            <button type="button" @@click="downloadReport('csv')" class="rounded-full border border-slate-200 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">CSV (.csv)</button>
                        </div>
                    </div>
                    <div x-show="downloading" x-cloak class="rounded-[1.5rem] bg-slate-100 p-4">
                        <div class="flex items-center justify-between text-sm text-slate-600 mb-2"><span x-text="'Mengunduh ' + downloading"></span><span x-text="progress + '%'"></span></div>
                        <div class="h-3 rounded-full bg-slate-200 overflow-hidden">
                            <div class="h-full rounded-full bg-emerald-600 transition-all" :style="`width: ${progress}%`"></div>
                        </div>
                    </div>
                </div>

                <div class="rounded-[2rem] border border-slate-200 bg-white p-6 shadow-sm">
                    <div class="mb-5 flex items-center justify-between">
                        <div>
                            <p class="text-sm font-semibold text-slate-900">Neraca Rugi-Laba Bulanan</p>
                            <p class="mt-1 text-xs text-slate-500">Ringkasan kas masuk, keluar, dan sisa saldo per bulan.</p>
                        </div>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-sm text-slate-700">
                            <thead class="bg-slate-50 text-left text-xs uppercase tracking-[0.24em] text-slate-500">
                                <tr>
                                    <th class="px-4 py-3">Bulan</th>
                                    <th class="px-4 py-3">Kas Masuk</th>
                                    <th class="px-4 py-3">Kas Keluar</th>
                                    <th class="px-4 py-3">Sisa Saldo</th>
                                    <th class="px-4 py-3">Efektivitas</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white">
                                <template x-for="row in reportRows" :key="row.month">
                                    <tr>
                                        <td class="px-4 py-4" x-text="row.month"></td>
                                        <td class="px-4 py-4 text-slate-700" x-text="formatCurrency(row.income)"></td>
                                        <td class="px-4 py-4 text-slate-700" x-text="formatCurrency(row.expense)"></td>
                                        <td class="px-4 py-4 text-slate-900 font-semibold" x-text="formatCurrency(row.balance)"></td>
                                        <td class="px-4 py-4"><span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-700" x-text="row.efficiency + '%' "></span></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </section>

        <div x-show="showTransactionPanel" x-cloak class="fixed inset-0 z-50 flex items-end justify-center bg-black/30 p-4 sm:items-center sm:p-6">
            <div class="w-full max-w-2xl rounded-[2rem] bg-white p-6 shadow-2xl">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-lg font-semibold text-slate-900">Tambah Transaksi Baru</h2>
                        <p class="mt-1 text-sm text-slate-500">Pilih muzaki/mustahik atau masukkan nama manual.</p>
                    </div>
                    <button type="button" @@click="closeTransactionPanel()" class="rounded-full p-2 text-slate-500 hover:bg-slate-100 transition">×</button>
                </div>
                <form @@submit.prevent="addTransaction()" class="mt-6 grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-slate-500">Tipe Transaksi</label>
                        <select x-model="transactionForm.tipe" class="mt-2 w-full rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/10">
                            <option value="penerimaan">Penerimaan</option>
                            <option value="penyaluran">Penyaluran</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-500">Jenis</label>
                        <select x-model="transactionForm.jenis" class="mt-2 w-full rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/10">
                            <option>Zakat Maal</option>
                            <option>Zakat Fitrah</option>
                            <option>Infaq</option>
                            <option>Sedekah</option>
                            <option>Fidyah</option>
                        </select>
                    </div>
                    <div class="sm:col-span-2 grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="block text-xs font-semibold text-slate-500">Sumber Data</label>
                            <select x-model="transactionForm.pihakType" class="mt-2 w-full rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/10">
                                <option value="manual">Manual</option>
                                <option value="muzakki">Muzakki</option>
                                <option value="mustahik">Mustahik</option>
                            </select>
                        </div>
                        <div x-show="transactionForm.pihakType !== 'manual'" x-cloak>
                            <label class="block text-xs font-semibold text-slate-500">Pilih Pihak</label>
                            <select x-model="transactionForm.pihakId" @@change="syncPihakName()" class="mt-2 w-full rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/10">
                                <option value="">Pilih...</option>
                                <template x-for="item in transactionForm.pihakType === 'muzakki' ? muzakkiData : mustahikData" :key="item.id">
                                    <option :value="transactionForm.pihakType + '-' + item.id" x-text="item.nama + ' • ' + item.nik"></option>
                                </template>
                            </select>
                        </div>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-slate-500">Nama Pihak</label>
                        <input type="text" x-model="transactionForm.namaPihak" :readonly="transactionForm.pihakType !== 'manual'" placeholder="Masukkan nama pihak" class="mt-2 w-full rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/10" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-500">Jumlah</label>
                        <input type="number" x-model.number="transactionForm.jumlah" class="mt-2 w-full rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/10" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-500">Metode</label>
                        <select x-model="transactionForm.metode" class="mt-2 w-full rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/10">
                            <option>Transfer Bank</option>
                            <option>Tunai</option>
                            <option>QRIS</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-500">Amil Petugas</label>
                        <input type="text" x-model="transactionForm.amilPetugas" class="mt-2 w-full rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/10" />
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-slate-500">Keterangan</label>
                        <textarea x-model="transactionForm.keterangan" rows="3" class="mt-2 w-full rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/10"></textarea>
                    </div>
                    <div class="sm:col-span-2 flex flex-wrap gap-3 justify-end">
                        <button type="button" @@click="closeTransactionPanel()" class="rounded-full border border-slate-200 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Batal</button>
                        <button type="submit" class="rounded-full bg-emerald-700 px-5 py-3 text-sm font-semibold text-white transition hover:bg-emerald-800">Simpan Transaksi</button>
                    </div>
                </form>
            </div>
        </div>

        <div x-show="showReceiptModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/30 p-4">
            <div class="w-full max-w-2xl overflow-hidden rounded-[2rem] bg-white shadow-2xl">
                <div class="bg-emerald-900 px-6 py-5 text-white">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs uppercase tracking-[0.28em] text-emerald-200">Kuitansi Resmi</p>
                            <h2 class="mt-2 text-xl font-semibold">BAZNAS KOTA KEDIRI - LUNAS</h2>
                        </div>
                        <button type="button" @@click="showReceiptModal = false" class="rounded-full p-2 text-emerald-100 hover:bg-white/10 transition">×</button>
                    </div>
                </div>
                <div class="p-6">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <p class="text-xs text-slate-400">No. Invoice</p>
                            <p class="mt-2 text-sm font-semibold text-slate-900" x-text="receiptData.id || '-' "></p>
                        </div>
                        <div>
                            <p class="text-xs text-slate-400">Tanggal</p>
                            <p class="mt-2 text-sm font-semibold text-slate-900" x-text="receiptData.tanggal || '-' "></p>
                        </div>
                    </div>

                    <div class="mt-6 rounded-[1.5rem] border border-slate-200 bg-slate-50 p-6">
                        <p class="text-xs uppercase tracking-[0.24em] text-slate-500">Detail Transaksi</p>
                        <div class="mt-4 grid gap-3 sm:grid-cols-2">
                            <div>
                                <p class="text-xs text-slate-400">Pihak</p>
                                <p class="mt-2 font-semibold text-slate-900" x-text="receiptData.namaPihak || '-' "></p>
                            </div>
                            <div>
                                <p class="text-xs text-slate-400">Jenis</p>
                                <p class="mt-2 font-semibold text-slate-900" x-text="receiptData.jenis || '-' "></p>
                            </div>
                            <div>
                                <p class="text-xs text-slate-400">Metode Pembayaran</p>
                                <p class="mt-2 font-semibold text-slate-900" x-text="receiptData.metode || '-' "></p>
                            </div>
                            <div>
                                <p class="text-xs text-slate-400">Petugas Amil</p>
                                <p class="mt-2 font-semibold text-slate-900" x-text="receiptData.amilPetugas || '-' "></p>
                            </div>
                        </div>
                        <div class="mt-6 flex items-center justify-between rounded-2xl bg-white p-4 shadow-sm">
                            <div>
                                <p class="text-xs text-slate-400">Nominal</p>
                                <p class="mt-2 text-xl font-semibold text-slate-900" x-text="receiptData.tipe ? ((receiptData.tipe === 'penerimaan' ? '+Rp ' : '-Rp ') + (receiptData.jumlah || 0).toLocaleString('id-ID')) : '-' "></p>
                            </div>
                            <div class="text-right text-xs text-slate-500">e-SIGN VERIFIED</div>
                        </div>
                    </div>

                    <div class="mt-6 flex flex-wrap gap-3">
                        <button type="button" class="rounded-full bg-emerald-700 px-5 py-3 text-sm font-semibold text-white transition hover:bg-emerald-800">Cetak Kuitansi</button>
                        <button type="button" class="rounded-full border border-slate-200 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Kirim WhatsApp</button>
                        <button type="button" class="rounded-full border border-slate-200 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Kirim Email</button>
                    </div>
                </div>
            </div>
        </div>

        <div x-show="showMuzakkiModal" x-cloak class="fixed inset-0 z-50 flex items-end justify-center bg-black/40 p-4 sm:items-center">
            <div class="w-full max-w-2xl rounded-[2rem] bg-white p-6 shadow-2xl">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-lg font-semibold text-slate-900">Tambah Muzakki Baru</h2>
                        <p class="mt-1 text-sm text-slate-500">Masukkan data lengkap untuk pendataan muzakki.</p>
                    </div>
                    <button type="button" @@click="closeMuzakkiModal()" class="rounded-full p-2 text-slate-500 hover:bg-slate-100 transition">×</button>
                </div>
                <form @@submit.prevent="saveMuzakki()" class="mt-6 grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-slate-500">Nama Lengkap</label>
                        <input type="text" x-model="muzakkiForm.nama" required class="mt-2 w-full rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/10" />
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-slate-500">NIK (16 digit)</label>
                        <input type="text" x-model="muzakkiForm.nik" maxlength="16" required class="mt-2 w-full rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/10" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-500">Telepon</label>
                        <input type="text" x-model="muzakkiForm.telepon" required class="mt-2 w-full rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/10" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-500">Email (opsional)</label>
                        <input type="email" x-model="muzakkiForm.email" class="mt-2 w-full rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/10" />
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-slate-500">Alamat</label>
                        <textarea x-model="muzakkiForm.alamat" rows="3" required class="mt-2 w-full rounded-2xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/10"></textarea>
                    </div>
                    <div class="sm:col-span-2 flex flex-wrap gap-3 justify-end">
                        <button type="button" @@click="closeMuzakkiModal()" class="rounded-full border border-slate-200 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Batal</button>
                        <button type="submit" class="rounded-full bg-emerald-700 px-5 py-3 text-sm font-semibold text-white transition hover:bg-emerald-800">Simpan Muzakki</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Modal Form Tambah/Edit Mustahik --}}
        <div x-show="showMustahikFormModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-sm p-4">
            <div x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
                class="bg-white rounded-2xl border border-slate-100 shadow-2xl w-full max-w-md overflow-hidden">
                <div class="bg-emerald-800 text-white p-5 flex items-center justify-between">
                    <div>
                        <h3 class="font-display font-bold text-base" x-text="editingMustahik ? 'Ubah Ajuan Mustahik' : 'Pendaftaran Ajuan Mustahik'"></h3>
                        <p class="text-[10px] text-emerald-200 mt-0.5">FORMULIR ASNAF &bull; BAZNAS KOTA KEDIRI</p>
                    </div>
                    <button @@click="closeMustahikFormModal()" class="p-1.5 hover:bg-white/10 rounded-lg transition-all text-white/80 hover:text-white">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
                <form @@submit.prevent="submitMustahikForm()" class="p-6 space-y-4">
                    <template x-if="mustahikFormError">
                        <div class="p-3 bg-red-50 border border-red-100 rounded-xl flex items-start gap-2 text-red-700 text-xs font-semibold">
                            <svg class="w-4 h-4 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                            </svg>
                            <span x-text="mustahikFormError"></span>
                        </div>
                    </template>

                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1.5">Nama Lengkap Penerima *</label>
                        <input type="text" required x-model="mustahikForm.nama" placeholder="Contoh: Slamet Widoyo"
                            class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 focus:border-emerald-600 rounded-xl text-xs text-slate-800 outline-none focus:ring-4 focus:ring-emerald-100 font-medium">
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1.5">Nomor NIK KTP (16 Digit) *</label>
                            <input type="text" required maxlength="16" x-model="mustahikForm.nik"
                                @@input="mustahikForm.nik = mustahikForm.nik.replace(/\D/g, '')"
                                placeholder="3573xxxxxxxxxxxx"
                                class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 focus:border-emerald-600 rounded-xl text-xs text-slate-800 outline-none focus:ring-4 focus:ring-emerald-100 font-medium font-mono">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1.5">No. Handphone / WA *</label>
                            <input type="tel" required x-model="mustahikForm.telepon" placeholder="08xxxxxxxxxx"
                                class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 focus:border-emerald-600 rounded-xl text-xs text-slate-800 outline-none focus:ring-4 focus:ring-emerald-100 font-medium font-mono">
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1.5">Golongan Kategori Asnaf *</label>
                            <select x-model="mustahikForm.kategori" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 focus:border-emerald-600 rounded-xl text-xs text-slate-800 outline-none focus:ring-4 focus:ring-emerald-100 font-semibold">
                                <template x-for="cat in ['Fakir','Miskin','Amil','Muallaf','Riqab','Gharim','Fisabilillah','Ibnu Sabil']">
                                    <option :value="cat" x-text="'Asnaf ' + cat"></option>
                                </template>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1.5">Status Awal Ajuan *</label>
                            <select x-model="mustahikForm.statusPersetujuan" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 focus:border-emerald-600 rounded-xl text-xs text-slate-800 outline-none focus:ring-4 focus:ring-emerald-100 font-semibold">
                                <option value="Pending">Dalam Verifikasi</option>
                                <option value="Disetujui">Langsung Disetujui</option>
                                <option value="Ditolak">Ditolak</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1.5">Alamat Rumah Mustahik *</label>
                        <textarea required rows="2" x-model="mustahikForm.alamat" placeholder="Nama Jalan, RT/RW, Kelurahan, Kecamatan, Kota Kediri."
                            class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 focus:border-emerald-600 rounded-xl text-xs text-slate-800 outline-none focus:ring-4 focus:ring-emerald-100 font-medium resize-none"></textarea>
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1.5">Keterangan Tambahan / Alasan Kebutuhan</label>
                        <textarea rows="2" x-model="mustahikForm.keterangan" placeholder="Contoh: Membutuhkan modal usaha kecil rombong bakso"
                            class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 focus:border-emerald-600 rounded-xl text-xs text-slate-800 outline-none focus:ring-4 focus:ring-emerald-100 font-medium resize-none"></textarea>
                    </div>
                    <div class="pt-4 flex items-center justify-end gap-2.5">
                        <button type="button" @@click="closeMustahikFormModal()" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-xl transition-all cursor-pointer">Batal</button>
                        <button type="submit" class="px-5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded-xl shadow-md shadow-emerald-600/10 transition-all cursor-pointer">
                            <span x-text="editingMustahik ? 'Simpan Perubahan' : 'Daftarkan Mustahik'"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Modal Quick Approval Bantuan --}}
        <div x-show="showApprovalModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-sm p-4">
            <div x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
                class="bg-white rounded-2xl border border-slate-100 shadow-2xl w-full max-w-sm overflow-hidden">
                <div class="p-5 border-b border-slate-100">
                    <h3 class="font-display font-bold text-slate-800 text-base">Tentukan Nominal Bantuan</h3>
                    <p class="text-slate-400 text-[10px] mt-0.5">Tentukan dana santunan awal untuk Mustahik ini.</p>
                </div>
                <div class="p-5 space-y-4">
                    <div>
                        <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-2">Nominal Penyaluran Zakat (Rupiah) *</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none font-bold text-xs text-emerald-700">Rp</div>
                            <input type="number" x-model.number="approvalBantuanNominal" min="100000" step="100000" placeholder="1000000"
                                class="w-full pl-10 pr-4 py-2.5 bg-slate-50 border border-slate-200 focus:border-emerald-600 rounded-xl text-xs text-slate-800 outline-none font-bold font-mono">
                        </div>
                    </div>
                    <div class="pt-3 flex items-center justify-end gap-2.5">
                        <button type="button" @@click="closeApprovalModal()" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-xl transition-all cursor-pointer">Batal</button>
                        <button type="button" @@click="confirmApproval()" class="px-5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl transition-all cursor-pointer">
                            Setujui &amp; Salurkan <span x-text="formatCurrency(approvalBantuanNominal)"></span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function dashboardPage() {
            return {
                get activeTab() {
                    return Alpine.store('app') ? Alpine.store('app').activeTab : 'ringkasan';
                },
                set activeTab(val) {
                    if (Alpine.store('app')) Alpine.store('app').activeTab = val;
                },
                muzakkiSearch: '',
                mustahikFilter: 'all',
                mustahikSearch: '',
                showTransactionPanel: false,
                showReceiptModal: false,
                showMuzakkiModal: false,
                showMustahikFormModal: false,
                showApprovalModal: false,
                editingMustahik: null,
                mustahikFormError: '',
                mustahikForm: {
                    nama: '',
                    nik: '',
                    telepon: '',
                    alamat: '',
                    kategori: 'Miskin',
                    statusPersetujuan: 'Pending',
                    keterangan: ''
                },
                approvalMustahikId: null,
                approvalBantuanNominal: 1000000,
                downloading: null,
                progress: 0,
                reportYear: '2026',
                reportQuarter: 'all',
                receiptData: {},
                muzakkiForm: {
                    nama: '',
                    nik: '',
                    telepon: '',
                    email: '',
                    alamat: '',
                    totalZakat: 0
                },
                transactionForm: {
                    tipe: 'penerimaan',
                    jenis: 'Zakat Maal',
                    pihakType: 'manual',
                    pihakId: '',
                    namaPihak: '',
                    jumlah: 0,
                    metode: 'Transfer Bank',
                    amilPetugas: 'Test User',
                    keterangan: ''
                },
                muzakkiData: [{
                        id: 1,
                        nama: 'H. Ahmad Fauzi',
                        nik: '3578010101010001',
                        telepon: '081234567890',
                        alamat: 'Jl. Merdeka No. 10, Kediri',
                        email: 'ahmad@baznas.kediri',
                        totalZakat: 2500000
                    },
                    {
                        id: 2,
                        nama: 'Siti Nurhaliza',
                        nik: '3578010202020002',
                        telepon: '082345678901',
                        alamat: 'Perumahan Griya Asri Blok A5, Kediri',
                        email: 'siti@baznas.kediri',
                        totalZakat: 1800000
                    },
                    {
                        id: 3,
                        nama: 'Drs. H. Miftakhul Huda',
                        nik: '3578010303030003',
                        telepon: '083456789012',
                        alamat: 'Jl. Dhoho No. 45, Kediri',
                        email: 'miftakhul@baznas.kediri',
                        totalZakat: 3500000
                    },
                ],
                mustahikData: [{
                        id: 1,
                        nama: 'Sumiati',
                        nik: '3578010808080001',
                        telepon: '085123456789',
                        alamat: 'Kelurahan Mojoroto, Kec. Mojoroto, Kediri',
                        kategori: 'Fakir',
                        statusPersetujuan: 'Pending',
                        bantuanDiterima: 0,
                        keterangan: 'Lansia tidak mampu, tinggal seorang diri'
                    },
                    {
                        id: 2,
                        nama: 'Kholid Mawardi',
                        nik: '3578010909090002',
                        telepon: '085987654321',
                        alamat: 'Perum Pesona Indah Blok C8, Kediri',
                        kategori: 'Miskin',
                        statusPersetujuan: 'Disetujui',
                        bantuanDiterima: 500000,
                        keterangan: 'Kepala keluarga 5 jiwa, penghasilan tidak tetap'
                    },
                    {
                        id: 3,
                        nama: 'Aisyah Rahmawati',
                        nik: '3578011010100003',
                        telepon: '086123987654',
                        alamat: 'Jl. Brawijaya Gg. III No. 12, Kediri',
                        kategori: 'Fisabilillah',
                        statusPersetujuan: 'Pending',
                        bantuanDiterima: 0,
                        keterangan: 'Aktif sebagai pengajar TPA swasta'
                    },
                    {
                        id: 4,
                        nama: 'M. Syafii',
                        nik: '3578011111110004',
                        telepon: '087654321098',
                        alamat: 'Ds. Ngadirejo RT 03/01, Kediri',
                        kategori: 'Gharim',
                        statusPersetujuan: 'Pending',
                        bantuanDiterima: 0,
                        keterangan: 'Terlilit pinjaman biaya pengobatan'
                    },
                    {
                        id: 5,
                        nama: 'Fatimah Zahra',
                        nik: '3578011212120005',
                        telepon: '088123456789',
                        alamat: 'Perumahan Griya Asri Blok A5, Kediri',
                        kategori: 'Muallaf',
                        statusPersetujuan: 'Disetujui',
                        bantuanDiterima: 750000,
                        keterangan: 'Mualaf baru 6 bulan, perlu pembinaan'
                    },
                    {
                        id: 6,
                        nama: 'Rudi Hartono',
                        nik: '3578011313130006',
                        telepon: '089765432109',
                        alamat: 'Jl. Dhoho No. 45, Kediri',
                        kategori: 'Riqab',
                        statusPersetujuan: 'Disetujui',
                        bantuanDiterima: 1000000,
                        keterangan: 'Program pembebasan pekerja migran bermasalah'
                    },
                    {
                        id: 7,
                        nama: 'Siti Zulaikha',
                        nik: '3578011414140007',
                        telepon: '081234567890',
                        alamat: 'Kelurahan Banjaran, Kediri',
                        kategori: 'Fakir',
                        statusPersetujuan: 'Ditolak',
                        bantuanDiterima: 0,
                        keterangan: 'Tidak memenuhi kriteria verifikasi lapangan'
                    },
                    {
                        id: 8,
                        nama: 'Hasan Basri',
                        nik: '3578011515150008',
                        telepon: '082345678901',
                        alamat: 'Jl. Veteran No. 88, Kediri',
                        kategori: 'Ibnu Sabil',
                        statusPersetujuan: 'Disetujui',
                        bantuanDiterima: 350000,
                        keterangan: 'Musafir korban kebakaran yang kembali ke kampung'
                    },
                ],
                transactions: [{
                        id: 'TRX-2026-001',
                        tipe: 'penerimaan',
                        jenis: 'Zakat Maal',
                        namaPihak: 'H. Ahmad Fauzi',
                        pihakType: 'muzakki',
                        pihakId: 1,
                        metode: 'Transfer Bank',
                        amilPetugas: 'Test User',
                        jumlah: 2500000,
                        tanggal: '15 Jul 2026',
                        keterangan: 'Zakat Maal bulanan'
                    },
                    {
                        id: 'TRX-2026-002',
                        tipe: 'penyaluran',
                        jenis: 'Sedekah',
                        namaPihak: 'Sumiati',
                        pihakType: 'mustahik',
                        pihakId: 1,
                        metode: 'Tunai',
                        amilPetugas: 'Test User',
                        jumlah: 500000,
                        tanggal: '15 Jul 2026',
                        keterangan: 'Penyaluran bantuan Fakir'
                    },
                    {
                        id: 'TRX-2026-003',
                        tipe: 'penerimaan',
                        jenis: 'Infaq',
                        namaPihak: 'Siti Nurhaliza',
                        pihakType: 'muzakki',
                        pihakId: 2,
                        metode: 'QRIS',
                        amilPetugas: 'Test User',
                        jumlah: 1800000,
                        tanggal: '14 Jul 2026',
                        keterangan: 'Infaq pekanan'
                    },
                ],
                asnafDistribution: [{
                        label: 'Fakir & Miskin',
                        percent: 70,
                        amount: 4387500,
                        color: 'bg-emerald-700'
                    },
                    {
                        label: 'Fisabilillah',
                        percent: 15,
                        amount: 1012500,
                        color: 'bg-slate-900'
                    },
                    {
                        label: 'Gharim',
                        percent: 8,
                        amount: 540000,
                        color: 'bg-amber-500'
                    },
                    {
                        label: 'Ibnu Sabil & Muallaf',
                        percent: 7,
                        amount: 810000,
                        color: 'bg-slate-400'
                    },
                ],
                reportRows: [{
                        month: 'Jan',
                        income: 60000000,
                        expense: 43000000,
                        balance: 17000000,
                        efficiency: 72
                    },
                    {
                        month: 'Feb',
                        income: 72000000,
                        expense: 49500000,
                        balance: 22500000,
                        efficiency: 75
                    },
                    {
                        month: 'Mar',
                        income: 81000000,
                        expense: 60000000,
                        balance: 21000000,
                        efficiency: 74
                    },
                    {
                        month: 'Apr',
                        income: 94000000,
                        expense: 74000000,
                        balance: 20000000,
                        efficiency: 79
                    },
                    {
                        month: 'Mei',
                        income: 86000000,
                        expense: 64000000,
                        balance: 22000000,
                        efficiency: 76
                    },
                    {
                        month: 'Jun',
                        income: 98000000,
                        expense: 70000000,
                        balance: 28000000,
                        efficiency: 82
                    },
                ],
                statusBadge: {
                    Pending: 'bg-amber-100 text-amber-700',
                    Disetujui: 'bg-emerald-100 text-emerald-700',
                    Ditolak: 'bg-rose-100 text-rose-700',
                },
                get totalDonasi() {
                    return this.transactions.filter(tx => tx.tipe === 'penerimaan').reduce((sum, tx) => sum + tx.jumlah, 0);
                },
                get totalPenyaluran() {
                    return this.transactions.filter(tx => tx.tipe === 'penyaluran').reduce((sum, tx) => sum + tx.jumlah, 0);
                },
                get totalSaldo() {
                    return this.totalDonasi - this.totalPenyaluran;
                },
                get totalMuzakki() {
                    return this.muzakkiData.length;
                },
                get totalMustahik() {
                    return this.mustahikData.length;
                },
                get pendingMustahik() {
                    return this.mustahikData.filter(item => item.statusPersetujuan === 'Pending').length;
                },
                get filteredMuzakki() {
                    if (!this.muzakkiSearch) return this.muzakkiData;
                    return this.muzakkiData.filter(item => item.nama.toLowerCase().includes(this.muzakkiSearch.toLowerCase()) || item.nik.includes(this.muzakkiSearch) || item.alamat.toLowerCase().includes(this.muzakkiSearch.toLowerCase()));
                },
                get filteredMustahik() {
                    let result = this.mustahikFilter === 'all' ? this.mustahikData : this.mustahikData.filter(item => item.kategori === this.mustahikFilter);
                    if (this.mustahikSearch) {
                        const q = this.mustahikSearch.toLowerCase();
                        result = result.filter(m => m.nama.toLowerCase().includes(q) || m.nik.includes(q) || m.alamat.toLowerCase().includes(q));
                    }
                    return result;
                },
                init() {
                    try {
                        // Cek parameter query dari URL
                        const urlParams = new URLSearchParams(window.location.search);
                        const tabFromUrl = urlParams.get('tab');

                        const stored = JSON.parse(localStorage.getItem('dashboardState')) || {};

                        // Prioritas: URL params > localStorage > default
                        if (tabFromUrl) {
                            this.activeTab = tabFromUrl;
                        } else if (stored.activeTab) {
                            this.activeTab = stored.activeTab;
                        }

                        if (stored.muzakkiData) this.muzakkiData = stored.muzakkiData;
                        if (stored.mustahikData) this.mustahikData = stored.mustahikData;
                        if (stored.transactions) this.transactions = stored.transactions;
                        if (stored.reportYear) this.reportYear = stored.reportYear;
                        if (stored.reportQuarter) this.reportQuarter = stored.reportQuarter;
                    } catch (error) {
                        console.warn('Unable to load dashboard state', error);
                    }
                },
                persist() {
                    localStorage.setItem('dashboardState', JSON.stringify({
                        activeTab: this.activeTab,
                        muzakkiData: this.muzakkiData,
                        mustahikData: this.mustahikData,
                        transactions: this.transactions,
                        reportYear: this.reportYear,
                        reportQuarter: this.reportQuarter,
                    }));
                },
                formatCurrency(value) {
                    return 'Rp ' + Number(value || 0).toLocaleString('id-ID');
                },
                asnafColor(cat) {
                    const map = {
                        'Fakir': 'bg-red-50 text-red-700 border-red-100',
                        'Miskin': 'bg-orange-50 text-orange-700 border-orange-100',
                        'Amil': 'bg-emerald-50 text-emerald-700 border-emerald-100',
                        'Muallaf': 'bg-blue-50 text-blue-700 border-blue-100',
                        'Riqab': 'bg-indigo-50 text-indigo-700 border-indigo-100',
                        'Gharim': 'bg-amber-50 text-amber-700 border-amber-100',
                        'Fisabilillah': 'bg-emerald-50 text-emerald-700 border-emerald-100',
                        'Ibnu Sabil': 'bg-purple-50 text-purple-700 border-purple-100',
                    };
                    return map[cat] || 'bg-slate-50 text-slate-700 border-slate-100';
                },
                openAddMustahikModal() {
                    this.editingMustahik = null;
                    this.mustahikForm = {
                        nama: '',
                        nik: '',
                        telepon: '',
                        alamat: '',
                        kategori: 'Miskin',
                        statusPersetujuan: 'Pending',
                        keterangan: ''
                    };
                    this.mustahikFormError = '';
                    this.showMustahikFormModal = true;
                },
                openEditMustahikModal(mus) {
                    this.editingMustahik = mus;
                    this.mustahikForm = {
                        nama: mus.nama,
                        nik: mus.nik,
                        telepon: mus.telepon,
                        alamat: mus.alamat,
                        kategori: mus.kategori,
                        statusPersetujuan: mus.statusPersetujuan,
                        keterangan: mus.keterangan || ''
                    };
                    this.mustahikFormError = '';
                    this.showMustahikFormModal = true;
                },
                closeMustahikFormModal() {
                    this.showMustahikFormModal = false;
                    this.editingMustahik = null;
                },
                submitMustahikForm() {
                    this.mustahikFormError = '';
                    if (!this.mustahikForm.nama.trim() || !this.mustahikForm.nik.trim() || !this.mustahikForm.telepon.trim() || !this.mustahikForm.alamat.trim()) {
                        this.mustahikFormError = 'Harap lengkapi semua field bertanda bintang (*).';
                        return;
                    }
                    if (this.mustahikForm.nik.length !== 16) {
                        this.mustahikFormError = 'NIK harus berupa 16 digit angka valid.';
                        return;
                    }
                    if (this.editingMustahik) {
                        Object.assign(this.editingMustahik, this.mustahikForm);
                    } else {
                        const id = this.mustahikData.length ? Math.max(...this.mustahikData.map(m => m.id)) + 1 : 1;
                        this.mustahikData.push({
                            id,
                            ...this.mustahikForm,
                            bantuanDiterima: 0,
                        });
                    }
                    this.persist();
                    this.closeMustahikFormModal();
                },
                rejectMustahik(id) {
                    const item = this.mustahikData.find(v => v.id === id);
                    if (item) {
                        item.statusPersetujuan = 'Ditolak';
                        this.persist();
                    }
                },
                deleteMustahik(id) {
                    const item = this.mustahikData.find(v => v.id === id);
                    if (item && confirm('Hapus Mustahik "' + item.nama + '"?')) {
                        this.mustahikData = this.mustahikData.filter(v => v.id !== id);
                        this.persist();
                    }
                },
                openApprovalModal(id) {
                    this.approvalBantuanNominal = 1000000;
                    this.showApprovalModal = true;
                    this.approvalMustahikId = id;
                },
                closeApprovalModal() {
                    this.showApprovalModal = false;
                    this.approvalMustahikId = null;
                },
                confirmApproval() {
                    const mus = this.mustahikData.find(v => v.id === this.approvalMustahikId);
                    if (!mus) return;
                    mus.statusPersetujuan = 'Disetujui';
                    mus.bantuanDiterima = this.approvalBantuanNominal;
                    this.transactions.unshift({
                        id: 'TRX-' + Date.now(),
                        tipe: 'penyaluran',
                        jenis: 'Sedekah',
                        namaPihak: mus.nama,
                        pihakType: 'mustahik',
                        pihakId: mus.id,
                        jumlah: this.approvalBantuanNominal,
                        metode: 'Tunai',
                        amilPetugas: 'Test User',
                        tanggal: new Date().toLocaleDateString('id-ID', {
                            day: '2-digit',
                            month: 'short',
                            year: 'numeric'
                        }),
                        keterangan: 'Penyaluran bantuan mustahik'
                    });
                    this.persist();
                    this.closeApprovalModal();
                },
                openReceipt(tx) {
                    this.receiptData = {
                        ...tx
                    };
                    this.showReceiptModal = true;
                },
                closeTransactionPanel() {
                    this.showTransactionPanel = false;
                    this.transactionForm = {
                        tipe: 'penerimaan',
                        jenis: 'Zakat Maal',
                        pihakType: 'manual',
                        pihakId: '',
                        namaPihak: '',
                        jumlah: 0,
                        metode: 'Transfer Bank',
                        amilPetugas: 'Test User',
                        keterangan: ''
                    };
                },
                syncPihakName() {
                    if (!this.transactionForm.pihakId) return;
                    const [type, id] = this.transactionForm.pihakId.split('-');
                    const entity = type === 'muzakki' ?
                        this.muzakkiData.find(item => String(item.id) === id) :
                        this.mustahikData.find(item => String(item.id) === id);
                    if (entity) {
                        this.transactionForm.namaPihak = entity.nama;
                    }
                },
                addTransaction() {
                    if (!this.transactionForm.namaPihak || this.transactionForm.jumlah <= 0) {
                        alert('Mohon isi nama pihak dan jumlah transaksi dengan benar.');
                        return;
                    }
                    const newTx = {
                        ...this.transactionForm,
                        id: `TRX-${Date.now()}`,
                        tanggal: new Date().toLocaleDateString('id-ID', {
                            day: '2-digit',
                            month: 'short',
                            year: 'numeric'
                        }),
                    };
                    if (newTx.pihakType !== 'manual' && newTx.pihakId) {
                        const [type, id] = newTx.pihakId.split('-');
                        newTx.pihakType = type;
                        newTx.pihakId = Number(id);
                        const entity = type === 'muzakki' ?
                            this.muzakkiData.find(item => item.id === newTx.pihakId) :
                            this.mustahikData.find(item => item.id === newTx.pihakId);
                        if (entity && type === 'muzakki' && newTx.tipe === 'penerimaan') {
                            entity.totalZakat += newTx.jumlah;
                        }
                        if (entity && type === 'mustahik' && newTx.tipe === 'penyaluran') {
                            entity.bantuanDiterima += newTx.jumlah;
                            entity.statusPersetujuan = 'Disetujui';
                        }
                    } else {
                        newTx.pihakType = 'manual';
                        newTx.pihakId = null;
                    }
                    this.transactions.unshift(newTx);
                    this.persist();
                    this.closeTransactionPanel();
                },
                generatePreview() {
                    this.reportRows = this.reportRows.map(row => ({
                        ...row,
                        income: row.income + 1000000,
                        expense: row.expense + 800000,
                        balance: row.income - row.expense,
                        efficiency: Math.min(100, row.efficiency + 1),
                    }));
                    this.persist();
                },
                downloadReport(type) {
                    if (this.downloading) return;
                    this.downloading = type;
                    this.progress = 0;
                    const interval = setInterval(() => {
                        this.progress += Math.floor(Math.random() * 14) + 10;
                        if (this.progress >= 100) {
                            this.progress = 100;
                            clearInterval(interval);
                            setTimeout(() => {
                                this.downloading = null;
                                this.progress = 0;
                                alert(type.toUpperCase() + ' berhasil diunduh!');
                            }, 500);
                        }
                    }, 180);
                },
                saveMuzakki() {
                    if (!this.muzakkiForm.nama || !/^[0-9]{16}$/.test(this.muzakkiForm.nik) || !this.muzakkiForm.telepon || !this.muzakkiForm.alamat) {
                        alert('Mohon isi semua field wajib dan pastikan NIK berjumlah 16 digit.');
                        return;
                    }
                    const id = this.muzakkiData.length ? Math.max(...this.muzakkiData.map(item => item.id)) + 1 : 1;
                    this.muzakkiData.push({
                        id,
                        nama: this.muzakkiForm.nama,
                        nik: this.muzakkiForm.nik,
                        telepon: this.muzakkiForm.telepon,
                        alamat: this.muzakkiForm.alamat,
                        email: this.muzakkiForm.email,
                        totalZakat: 0,
                    });
                    this.persist();
                    this.closeMuzakkiModal();
                },
                closeMuzakkiModal() {
                    this.showMuzakkiModal = false;
                    this.muzakkiForm = {
                        nama: '',
                        nik: '',
                        telepon: '',
                        email: '',
                        alamat: '',
                        totalZakat: 0
                    };
                },

                deleteTransaction(id) {
                    const index = this.transactions.findIndex(tx => tx.id === id);
                    if (index === -1) return;
                    const tx = this.transactions[index];
                    if (tx.pihakType === 'muzakki' && tx.pihakId) {
                        const muzakki = this.muzakkiData.find(item => item.id === tx.pihakId);
                        if (muzakki) {
                            muzakki.totalZakat = Math.max(0, muzakki.totalZakat - tx.jumlah);
                        }
                    }
                    if (tx.pihakType === 'mustahik' && tx.pihakId) {
                        const mustahik = this.mustahikData.find(item => item.id === tx.pihakId);
                        if (mustahik) {
                            mustahik.bantuanDiterima = Math.max(0, mustahik.bantuanDiterima - tx.jumlah);
                        }
                    }
                    this.transactions.splice(index, 1);
                    this.persist();
                },
            };
        }
    </script>
</x-app-layout>