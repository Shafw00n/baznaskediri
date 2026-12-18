<x-app-layout>
    <x-slot name="title">{{ __('Dashboard') }}</x-slot>

    <div class="space-y-6 p-6 lg:p-8">
        @php
            $t = $dashboard['totals'];
        @endphp

        {{-- KPI Cards --}}
        <div class="grid gap-6 lg:grid-cols-[1.35fr_0.85fr]">
            <div class="space-y-6">
                <div class="grid gap-2 md:grid-cols-2 xl:grid-cols-4">
                    <div class="rounded-[1.75rem] border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="mb-4 flex items-center justify-between">
                            <span class="text-xs font-semibold uppercase tracking-[0.24em] text-emerald-700">Zakat &amp; Infak Terkumpul</span>
                            <span class="rounded-full bg-emerald-50 px-3 py-1 text-[11px] font-semibold text-emerald-700">Total Masuk</span>
                        </div>
                        <p class="text-2xl font-semibold text-slate-900">Rp {{ number_format($t['totalDonasi'], 0, ',', '.') }}</p>
                        <div class="mt-3 space-y-2 text-xs text-slate-500">
                            <div class="flex items-center justify-between"><span>Zakat</span><span class="font-semibold text-slate-900">Rp {{ number_format($t['donasiByJenis']['Zakat'], 0, ',', '.') }}</span></div>
                            <div class="flex items-center justify-between"><span>Infaq &amp; Sedekah</span><span class="font-semibold text-slate-900">Rp {{ number_format($t['donasiByJenis']['Infaq'] + $t['donasiByJenis']['Sedekah'], 0, ',', '.') }}</span></div>
                        </div>
                        @if ($t['pendingDonasi'] > 0)
                            <p class="mt-3 flex items-center gap-1.5 text-[11px] font-semibold text-amber-600">
                                <i class="ti ti-clock-exclamation text-xs"></i> {{ $t['pendingDonasi'] }} transaksi menunggu verifikasi
                            </p>
                        @endif
                    </div>
                    <div class="rounded-[1.75rem] border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="mb-4 flex items-center justify-between">
                            <span class="text-xs font-semibold uppercase tracking-[0.24em] text-amber-700">Dana Disalurkan</span>
                            <span class="rounded-full bg-amber-50 px-3 py-1 text-[11px] font-semibold text-amber-700">Asnaf</span>
                        </div>
                        <p class="text-2xl font-semibold text-slate-900">Rp {{ number_format($t['totalPenyaluran'], 0, ',', '.') }}</p>
                        <p class="mt-3 text-xs text-slate-500">{{ $t['totalMustahik'] }} Mustahik terbantu &bull; Penyaluran tepat sasaran</p>
                        @if ($t['pendingPenyaluran'] > 0)
                            <p class="mt-3 flex items-center gap-1.5 text-[11px] font-semibold text-amber-600">
                                <i class="ti ti-clock-exclamation text-xs"></i> {{ $t['pendingPenyaluran'] }} penyaluran menunggu verifikasi
                            </p>
                        @endif
                    </div>
                    <div class="rounded-[1.75rem] border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="mb-4 flex items-center justify-between">
                            <span class="text-xs font-semibold uppercase tracking-[0.24em] text-sky-700">Sisa Kas Penyaluran</span>
                            <span class="rounded-full bg-slate-100 px-3 py-1 text-[11px] font-semibold text-slate-700">Efisiensi</span>
                        </div>
                        <p class="text-2xl font-semibold text-slate-900">Rp {{ number_format($t['totalSaldo'], 0, ',', '.') }}</p>
                        <p class="mt-3 text-xs text-slate-500">Efisiensi kas: <span class="font-semibold text-slate-900">{{ $t['totalDonasi'] > 0 ? round($t['totalPenyaluran'] / $t['totalDonasi'] * 100) : 0 }}%</span></p>
                    </div>
                    <div class="rounded-[1.75rem] border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="mb-4 flex items-center justify-between">
                            <span class="text-xs font-semibold uppercase tracking-[0.24em] text-emerald-700">Muzakki / Mustahik</span>
                            <span class="rounded-full bg-emerald-50 px-3 py-1 text-[11px] font-semibold text-emerald-700">Terverifikasi</span>
                        </div>
                        <p class="text-2xl font-semibold text-slate-900">{{ $t['totalMuzakki'] + $t['totalMustahik'] }} Jiwa</p>
                        <p class="mt-3 text-xs text-slate-500">{{ $t['pendingMustahik'] }} Permohonan &bull; Butuh Verifikasi &bull; {{ $t['totalConverted'] }} Terdaftar</p>
                    </div>
                </div>

                {{-- Grafik 6 Bulan --}}
                <div class="rounded-[2rem] border border-slate-200 bg-white p-6 shadow-sm">
                    <div class="mb-5 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <p class="text-sm font-semibold text-slate-900">Tren Pengumpulan &amp; Penyaluran</p>
                            <p class="mt-1 text-xs text-slate-500">Diagram batang 6 bulan terakhir</p>
                        </div>
                        <div class="flex items-center gap-3 text-xs text-slate-500">
                            <span class="inline-flex items-center gap-2"><span class="h-2 w-2 rounded-full bg-emerald-700"></span> Pengumpulan</span>
                            <span class="inline-flex items-center gap-2"><span class="h-2 w-2 rounded-full bg-amber-500"></span> Penyaluran</span>
                        </div>
                        @if (auth()->user()?->hasPermission(\App\Enums\PermissionEnum::VIEW_DONASI))
                            <a href="{{ route('donasis.index') }}" class="text-sm font-semibold text-emerald-700 hover:text-emerald-800">Lihat Detail</a>
                        @endif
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
                                <g class="trend-grid" stroke="#e2e8f0" stroke-width="1">
                                    @for ($i = 0; $i <= 4; $i++)
                                        <line x1="0" x2="500" y1="{{ 45 * $i }}" y2="{{ 45 * $i }}" />
                                    @endfor
                                </g>
                                @php
                                    $grafik = $dashboard['grafik'];
                                    $months = $grafik['labels'];
                                    $penerimaan = $grafik['penerimaan'];
                                    $penyaluran = $grafik['penyaluran'];
                                    $maxVal = max(1, max(max($penerimaan), max($penyaluran)));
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
                                    <text class="trend-month" x="{{ $x + 18 }}" y="250" text-anchor="middle" font-size="11" fill="#64748b">{{ $month }}</text>
                                @endforeach
                            </g>
                        </svg>
                    </div>
                </div>
            </div>

            {{-- Distribusi Asnaf --}}
            <aside class="space-y-6">
                <div class="rounded-[2rem] border border-slate-200 bg-white p-6 shadow-sm">
                    <div class="mb-5">
                        <p class="text-xs font-semibold uppercase tracking-[0.24em] text-slate-400">Penyebaran Zakat per Asnaf</p>
                        <h2 class="mt-3 text-lg font-semibold text-slate-900">Distribusi berdasarkan kategori mustahik</h2>
                    </div>
                    @forelse ($dashboard['asnafDistribution'] as $item)
                        <div class="space-y-2">
                            <div class="flex items-center justify-between text-sm text-slate-600">
                                <span>{{ $item['label'] }}</span>
                                <span class="font-semibold text-slate-900">{{ $item['percent'] }}% (Rp {{ number_format($item['amount'], 0, ',', '.') }})</span>
                            </div>
                            <div class="h-3 overflow-hidden rounded-full bg-slate-100">
                                <div class="h-full rounded-full {{ $item['color'] }}" style="width: {{ max(1, $item['percent']) }}%"></div>
                            </div>
                        </div>
                    @empty
                        <p class="py-6 text-center text-xs text-slate-400">Belum ada data penyaluran.</p>
                    @endforelse
                    <div class="mt-6 overflow-hidden rounded-[1.75rem] border border-slate-200 bg-white shadow-sm">
                        <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-600">
                                <i class="ti ti-clipboard-list text-lg"></i>
                            </div>
                            <div class="flex-1">
                                <p class="text-[10px] font-bold uppercase tracking-[0.22em] text-slate-400">Verifikasi Menunggu</p>
                                <p class="text-lg font-bold leading-tight text-slate-900">
                                    {{ $t['pendingMustahik'] + $t['pendingDonasi'] + $t['pendingPenyaluran'] }} Antrian
                                </p>
                            </div>
                            @if ($t['pendingMustahik'] + $t['pendingDonasi'] + $t['pendingPenyaluran'] > 0)
                                <span class="inline-flex h-2.5 w-2.5 animate-pulse rounded-full bg-amber-500"></span>
                            @endif
                        </div>
                        @php
                            $dashUser = auth()->user();
                            $dashCanPermohonan = $dashUser?->hasPermission(\App\Enums\PermissionEnum::VIEW_PERMOHONANS) ?? false;
                            $dashCanDonasi = $dashUser?->hasPermission(\App\Enums\PermissionEnum::VIEW_DONASI) ?? false;
                            $dashCanPenyaluran = $dashUser?->hasPermission(\App\Enums\PermissionEnum::VIEW_PENYALURAN) ?? false;
                            $dashQueueUrl = $dashCanPermohonan
                                ? route('permohonans.index')
                                : ($dashCanDonasi
                                    ? route('donasis.index', ['status' => 'pending'])
                                    : ($dashCanPenyaluran ? route('penyalurans.index', ['status' => 'pending']) : null));
                        @endphp
                        <div class="divide-y divide-slate-100">
                            @if ($dashCanPermohonan)
                                <a href="{{ route('permohonans.index') }}" class="flex items-center gap-3 px-5 py-3.5 transition-colors hover:bg-slate-50">
                                    <i class="ti ti-user-check text-base text-emerald-600"></i>
                                    <span class="flex-1 text-sm font-medium text-slate-700">Permohonan santunan</span>
                                    <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-bold text-emerald-700">{{ $t['pendingMustahik'] }}</span>
                                    <i class="ti ti-chevron-right text-sm text-slate-300"></i>
                                </a>
                            @endif
                            @if ($dashCanDonasi)
                                <a href="{{ route('donasis.index', ['status' => 'pending']) }}" class="flex items-center gap-3 px-5 py-3.5 transition-colors hover:bg-slate-50">
                                    <i class="ti ti-arrow-up-circle text-base text-emerald-600"></i>
                                    <span class="flex-1 text-sm font-medium text-slate-700">Penerimaan dana</span>
                                    <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-bold text-emerald-700">{{ $t['pendingDonasi'] }}</span>
                                    <i class="ti ti-chevron-right text-sm text-slate-300"></i>
                                </a>
                            @endif
                            @if ($dashCanPenyaluran)
                                <a href="{{ route('penyalurans.index', ['status' => 'pending']) }}" class="flex items-center gap-3 px-5 py-3.5 transition-colors hover:bg-slate-50">
                                    <i class="ti ti-arrow-down-circle text-base text-amber-600"></i>
                                    <span class="flex-1 text-sm font-medium text-slate-700">Penyaluran dana</span>
                                    <span class="rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-bold text-amber-700">{{ $t['pendingPenyaluran'] }}</span>
                                    <i class="ti ti-chevron-right text-sm text-slate-300"></i>
                                </a>
                            @endif
                        </div>
                        @if ($dashQueueUrl)
                            <a href="{{ $dashQueueUrl }}"
                               class="block bg-emerald-700 px-5 py-3 text-center text-sm font-semibold text-white transition-colors hover:bg-emerald-800">
                                Buka Antrian Verifikasi
                            </a>
                        @endif
                    </div>
                </div>
            </aside>
        </div>

        {{-- Mutasi Terbaru --}}
        <div class="rounded-[2rem] border border-slate-200 bg-white p-6 shadow-sm">
            <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="text-sm font-semibold text-slate-900">Mutasi Terbaru</p>
                    <p class="mt-1 text-xs text-slate-500">5 transaksi kas terakhir</p>
                </div>
                <div class="flex gap-3">
                    @can('create', \App\Models\Donasi::class)
                        <a href="{{ route('donasis.create') }}" class="rounded-full bg-emerald-700 px-5 py-3 text-sm font-semibold text-white shadow-sm shadow-emerald-700/10 transition hover:bg-emerald-800">Tambah Penerimaan</a>
                    @endcan
                    @can('create', \App\Models\Penyaluran::class)
                        <a href="{{ route('penyalurans.create') }}" class="rounded-full bg-amber-600 px-5 py-3 text-sm font-semibold text-white shadow-sm shadow-amber-600/10 transition hover:bg-amber-700">Tambah Penyaluran</a>
                    @endcan
                </div>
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
                        @forelse (collect($dashboard['transactions'])->take(5) as $tx)
                            <tr>
                                <td class="px-4 py-4 text-slate-500">{{ $tx['tanggal'] }}</td>
                                <td class="px-4 py-4">
                                    <div class="font-semibold text-slate-900">{{ $tx['namaPihak'] }}</div>
                                    <div class="text-xs text-slate-400">{{ $tx['jenis'] }} &bull; {{ $tx['tipe'] === 'penerimaan' ? 'Penerimaan' : 'Penyaluran' }}</div>
                                </td>
                                <td class="px-4 py-4">{{ $tx['metode'] }}</td>
                                <td class="px-4 py-4">{{ $tx['amilPetugas'] }}</td>
                                <td class="px-4 py-4 text-right font-semibold {{ $tx['tipe'] === 'penerimaan' ? 'text-emerald-700' : 'text-amber-600' }}">
                                    {{ $tx['tipe'] === 'penerimaan' ? '+Rp ' : '-Rp ' }}{{ number_format($tx['jumlah'], 0, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center text-sm text-slate-400">Belum ada transaksi. Tambahkan penerimaan atau penyaluran pertama Anda.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>