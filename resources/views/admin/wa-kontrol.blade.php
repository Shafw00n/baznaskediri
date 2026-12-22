<x-app-layout>
    <x-slot name="title">Kontrol WA Terima Kasih</x-slot>

    @php
        $baseParams = array_filter([
            'q' => $q,
            'jenis_dana' => $selectedJenis,
            'metode' => $selectedMetode,
            'wa_status' => $selectedWa,
            'dari' => $dari,
            'sampai' => $sampai,
        ], fn ($v) => $v !== '');
        $gatewayReady = $waEnabled && $waHasCredentials;
    @endphp

    <div class="space-y-4">
        @if (session('warning'))
            <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-medium text-amber-800">
                {{ session('warning') }}
            </div>
        @endif

        {{-- Header & Status Gateway Card --}}
        <div class="bg-white rounded-2xl border border-gray-200 p-5 shadow-sm">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                <div class="flex items-start gap-3">
                    <div class="w-10 h-10 rounded-xl bg-emerald-50 border border-emerald-200 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5 text-emerald-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/>
                        </svg>
                    </div>
                    <div>
                        <h1 class="text-base font-bold text-gray-900">Kontrol WA Terima Kasih</h1>
                        <p class="text-xs text-gray-600 mt-1">
                            Daftar donasi <strong>terverifikasi (approved)</strong> yang memiliki nomor HP. Transaksi milik donatur yang sama digabung otomatis per donatur agar tidak mengirim pesan ganda. Total saat ini: <strong>{{ number_format($preview['total_donasi']) }}</strong> transaksi dari <strong>{{ number_format($preview['total_donatur']) }}</strong> donatur.
                        </p>

                        @if ($gatewayReady)
                            <p class="text-xs text-emerald-700 mt-1.5 font-medium">
                                Gateway aktif ({{ strtoupper($waDriverName) }}). Kuota hari ini: {{ $sentTodayCount }}/{{ $maxPerDay }} donatur (sisa {{ $remainingTodayQuota }}), maksimal {{ $maxPerClick }} donatur per klik, jeda {{ $delaySeconds }} detik, cooldown {{ $cooldownDays }} hari.
                            </p>
                        @else
                            <p class="text-xs text-amber-700 mt-1.5 font-medium">
                                Gateway {{ strtoupper($waDriverName) }} sedang nonaktif atau kredensialnya belum diatur. Gunakan tombol <strong>WA Web</strong> lalu klik <strong>Tandai Terkirim</strong> agar pengiriman manual tetap tercatat rapi tanpa kuota berbayar.
                            </p>
                        @endif
                    </div>
                </div>

                {{-- Mode Switcher --}}
                <div class="inline-flex rounded-xl border border-gray-200 bg-gray-50 p-1 shrink-0 self-start">
                    <a href="{{ route('admin.wa-kontrol', array_merge($baseParams, ['mode' => 'donatur'])) }}"
                       class="px-3.5 py-2 rounded-lg text-xs font-semibold transition {{ $mode === 'donatur' ? 'bg-emerald-600 text-white shadow-sm' : 'text-gray-600 hover:text-gray-900' }}">
                        Rekap Per Donatur
                    </a>
                    <a href="{{ route('admin.wa-kontrol', array_merge($baseParams, ['mode' => 'transaksi'])) }}"
                       class="px-3.5 py-2 rounded-lg text-xs font-semibold transition {{ $mode === 'transaksi' ? 'bg-emerald-600 text-white shadow-sm' : 'text-gray-600 hover:text-gray-900' }}">
                        Rincian Per Transaksi
                    </a>
                </div>
            </div>

            {{-- Status Quick Filter Pills --}}
            <div class="mt-4 pt-3 border-t border-gray-100 flex flex-wrap items-center gap-2">
                @php
                    $statusTabs = [
                        '' => ['label' => 'Semua', 'count' => $statusCounts['semua'], 'active' => 'bg-slate-800 text-white border-slate-800', 'idle' => 'bg-gray-50 text-gray-700 border-gray-200 hover:bg-gray-100'],
                        'belum' => ['label' => 'Belum Dikirim', 'count' => $statusCounts['belum'], 'active' => 'bg-amber-600 text-white border-amber-600', 'idle' => 'bg-amber-50 text-amber-800 border-amber-200 hover:bg-amber-100'],
                        'terkirim' => ['label' => 'Terkirim', 'count' => $statusCounts['terkirim'], 'active' => 'bg-emerald-600 text-white border-emerald-600', 'idle' => 'bg-emerald-50 text-emerald-800 border-emerald-200 hover:bg-emerald-100'],
                        'gagal' => ['label' => 'Gagal', 'count' => $statusCounts['gagal'], 'active' => 'bg-red-600 text-white border-red-600', 'idle' => 'bg-red-50 text-red-700 border-red-200 hover:bg-red-100'],
                    ];
                @endphp
                @foreach ($statusTabs as $statusValue => $tab)
                    @php
                        $tabParams = array_filter(array_merge($baseParams, ['mode' => $mode, 'wa_status' => $statusValue]), fn ($v) => $v !== '');
                        $isCurrent = $selectedWa === $statusValue;
                    @endphp
                    <a href="{{ route('admin.wa-kontrol', $tabParams) }}"
                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border text-xs font-semibold transition {{ $isCurrent ? $tab['active'] : $tab['idle'] }}">
                        <span>{{ $tab['label'] }}</span>
                        <span class="px-1.5 py-0.5 rounded-full text-[11px] {{ $isCurrent ? 'bg-white/20 text-white' : 'bg-white text-gray-700 border border-gray-200' }}">
                            {{ number_format($tab['count']) }}
                        </span>
                    </a>
                @endforeach
            </div>
        </div>

        {{-- Filter Card --}}
        <form method="GET" action="{{ route('admin.wa-kontrol') }}" class="bg-white rounded-2xl border border-gray-200 p-4 shadow-sm">
            <input type="hidden" name="mode" value="{{ $mode }}">
            <div class="grid grid-cols-1 md:grid-cols-6 gap-3 items-end">
                <div class="md:col-span-2">
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Cari</label>
                    <input type="text" name="q" value="{{ $q }}" placeholder="Nama / NPWZ / NIK / No. HP / Order ID"
                           class="w-full rounded-xl border border-gray-300 px-3 py-2 text-xs focus:ring-emerald-500 focus:border-emerald-500">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Jenis Dana</label>
                    <select name="jenis_dana" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-xs">
                        <option value="">Semua</option>
                        @foreach ($jenisDanaList as $jd)
                            <option value="{{ $jd->value }}" @selected($selectedJenis === $jd->value)>{{ $jd->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Metode</label>
                    <select name="metode" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-xs">
                        <option value="">Semua</option>
                        @foreach ($metodeList as $mt)
                            <option value="{{ $mt->value }}" @selected($selectedMetode === $mt->value)>{{ $mt->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Status WA</label>
                    <select name="wa_status" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-xs">
                        <option value="">Semua</option>
                        <option value="belum" @selected($selectedWa === 'belum')>Belum Dikirim</option>
                        <option value="terkirim" @selected($selectedWa === 'terkirim')>Terkirim</option>
                        <option value="gagal" @selected($selectedWa === 'gagal')>Gagal</option>
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Dari</label>
                        <input type="date" name="dari" value="{{ $dari }}" class="w-full rounded-xl border border-gray-300 px-2.5 py-2 text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Sampai</label>
                        <input type="date" name="sampai" value="{{ $sampai }}" class="w-full rounded-xl border border-gray-300 px-2.5 py-2 text-xs">
                    </div>
                </div>
            </div>

            <div class="mt-3 flex flex-wrap items-center gap-2.5">
                <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl bg-slate-800 hover:bg-slate-900 px-4 py-2 text-xs font-semibold text-white">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/></svg>
                    Terapkan Filter
                </button>
                @if (count($baseParams) > 0)
                    <a href="{{ route('admin.wa-kontrol', ['mode' => $mode]) }}" class="rounded-xl border border-gray-200 hover:bg-gray-50 px-3 py-2 text-xs font-semibold text-gray-600">
                        Reset
                    </a>
                @endif
                <span class="text-xs text-gray-500">
                    Preview hasil filter: <strong>{{ number_format($preview['total_donasi']) }}</strong> transaksi,
                    <strong>{{ number_format($preview['total_donatur']) }}</strong> donatur,
                    total <strong class="text-emerald-700">Rp {{ number_format($preview['total_nominal'], 0, ',', '.') }}</strong>.
                    @if ($mode === 'donatur')
                        Pesan dikirim 1x per donatur dengan total gabungan transaksi.
                    @endif
                </span>
            </div>
        </form>

        {{-- Bulk Action Bar --}}
        @php
            $hasRows = $mode === 'donatur'
                ? ($donorGroups && $donorGroups->count() > 0)
                : ($donasis && $donasis->count() > 0);
        @endphp

        @if ($hasRows)
            <div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
                @can('verify', \App\Models\Donasi::class)
                    <div class="px-4 py-3 border-b border-gray-200 bg-gray-50 flex flex-wrap items-center justify-between gap-3">
                        <label class="inline-flex items-center gap-2 text-xs font-semibold text-gray-700 cursor-pointer">
                            <input type="checkbox" id="wa-select-all" class="rounded border-gray-300 text-emerald-600 focus:ring-emerald-500">
                            <span>Pilih semua di halaman ini</span>
                            <span id="wa-selected-badge" class="hidden px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[11px] font-bold">0 dipilih</span>
                        </label>

                        <div class="flex flex-wrap items-center gap-2">
                            <form id="wa-bulk-mark-form" method="POST" action="{{ route('admin.wa-kontrol.tandai', '__IDS__') }}"
                                  data-base-action="{{ route('admin.wa-kontrol.tandai', '__IDS__') }}"
                                  onsubmit="return submitWaBulkForm(this, 'mark')">
                                @csrf
                                <button type="submit"
                                        class="inline-flex items-center gap-1.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 px-3.5 py-2 text-xs font-semibold text-slate-700 transition">
                                    <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                    Tandai Terkirim Terpilih
                                </button>
                            </form>

                            <form id="wa-bulk-form" method="POST" action="{{ route('admin.wa-kontrol.kirim', '__IDS__') }}"
                                  data-base-action="{{ route('admin.wa-kontrol.kirim', '__IDS__') }}"
                                  onsubmit="return submitWaBulkForm(this, 'send')">
                                @csrf
                                <button type="submit"
                                        class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 px-4 py-2 text-xs font-semibold text-white transition">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
                                    Kirim WA Terpilih
                                </button>
                            </form>
                        </div>
                    </div>
                @endcan

                <div class="overflow-x-auto">
                    @if ($mode === 'donatur')
                        <table class="min-w-full divide-y divide-gray-200 text-xs">
                            <thead class="bg-gray-50 text-gray-600 uppercase tracking-wider text-[11px]">
                                <tr>
                                    @can('verify', \App\Models\Donasi::class)
                                        <th class="px-4 py-3 text-left w-10">Pilih</th>
                                    @endcan
                                    <th class="px-4 py-3 text-left">No</th>
                                    <th class="px-4 py-3 text-left">Muzaki</th>
                                    <th class="px-4 py-3 text-left">Rincian ZIS</th>
                                    <th class="px-4 py-3 text-left">Total Nominal</th>
                                    <th class="px-4 py-3 text-left">Metode &amp; Tanggal</th>
                                    <th class="px-4 py-3 text-left">Status WA</th>
                                    <th class="px-4 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 bg-white">
                                @foreach ($donorGroups as $index => $group)
                                    @php
                                        $muzaki = $group->muzaki;
                                        $no = $donorGroups->firstItem() + $index;
                                        $dateRange = $group->first_date && $group->last_date && $group->first_date->ne($group->last_date)
                                            ? $group->first_date->translatedFormat('d M Y') . ' s/d ' . $group->last_date->translatedFormat('d M Y')
                                            : ($group->last_date?->translatedFormat('d M Y') ?? '-');
                                    @endphp
                                    <tr class="hover:bg-emerald-50/30 transition">
                                        @can('verify', \App\Models\Donasi::class)
                                            <td class="px-4 py-3">
                                                <input type="checkbox" class="wa-row-check rounded border-gray-300 text-emerald-600 focus:ring-emerald-500"
                                                       value="{{ $group->donasi_ids }}">
                                            </td>
                                        @endcan
                                        <td class="px-4 py-3 text-gray-500">{{ $no }}</td>
                                        <td class="px-4 py-3">
                                            <div class="font-semibold text-gray-900">{{ $muzaki->nama ?? 'Donatur' }}</div>
                                            <div class="text-[11px] text-gray-500 mt-0.5">
                                                NPWZ: {{ $muzaki->npwz ?? '-' }} | {{ ucfirst($muzaki->jenis?->value ?? $muzaki->jenis ?? '-') }} | HP: {{ $muzaki->no_hp ?? '-' }}
                                            </div>
                                        </td>
                                        <td class="px-4 py-3">
                                            <div class="font-medium text-gray-800">{{ $group->jenis_summary }}</div>
                                            <span class="inline-flex items-center mt-1 px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 text-[11px] font-semibold">
                                                {{ $group->tx_count }} transaksi tergabung
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 font-bold text-emerald-700 whitespace-nowrap">
                                            Rp {{ number_format($group->total_nominal, 0, ',', '.') }}
                                        </td>
                                        <td class="px-4 py-3 text-gray-600">
                                            <div class="font-medium text-gray-800">{{ $group->methods_summary }}</div>
                                            <div class="text-[11px] text-gray-500 mt-0.5">{{ $dateRange }}</div>
                                        </td>
                                        <td class="px-4 py-3">
                                            @if ($group->wa_group_status === 'terkirim')
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-100 text-emerald-800">
                                                    Terkirim
                                                </span>
                                                @if ($group->last_wa_sent_at)
                                                    <div class="text-[10px] text-gray-400 mt-0.5">{{ $group->last_wa_sent_at->format('d/m/Y H:i') }}</div>
                                                @endif
                                            @elseif ($group->wa_group_status === 'sebagian')
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-blue-100 text-blue-800">
                                                    Sebagian ({{ $group->sent_count }}/{{ $group->tx_count }})
                                                </span>
                                            @elseif ($group->wa_group_status === 'gagal')
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-red-100 text-red-700"
                                                      title="{{ $group->last_wa_error ?? '' }}">
                                                    Gagal
                                                </span>
                                                @if ($group->last_wa_error)
                                                    <div class="text-[10px] text-red-500 mt-0.5 max-w-[180px] truncate" title="{{ $group->last_wa_error }}">{{ $group->last_wa_error }}</div>
                                                @endif
                                            @else
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-gray-100 text-gray-600">
                                                    Belum
                                                </span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 text-right">
                                            <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                                <button type="button"
                                                        onclick='openWaPreviewModal(@json($muzaki->nama ?? "Donatur"), @json($group->preview_message), @json($group->wa_web_url))'
                                                        class="inline-flex items-center gap-1 rounded-lg border border-gray-300 bg-white hover:bg-gray-50 px-2.5 py-1.5 text-[11px] font-semibold text-gray-700">
                                                    Preview
                                                </button>
                                                @if ($group->wa_web_url)
                                                    <a href="{{ $group->wa_web_url }}" target="_blank" rel="noopener noreferrer"
                                                       class="inline-flex items-center gap-1 rounded-lg border border-emerald-200 bg-emerald-50 hover:bg-emerald-100 px-2.5 py-1.5 text-[11px] font-semibold text-emerald-700">
                                                        WA Web
                                                    </a>
                                                @endif
                                                @can('verify', \App\Models\Donasi::class)
                                                    <form method="POST" action="{{ route('admin.wa-kontrol.kirim', $group->donasi_ids) }}" class="inline">
                                                        @csrf
                                                        <button type="submit"
                                                                class="inline-flex items-center gap-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 px-2.5 py-1.5 text-[11px] font-semibold text-white">
                                                            Kirim WA
                                                        </button>
                                                    </form>
                                                    @if ($group->wa_group_status !== 'terkirim')
                                                        <form method="POST" action="{{ route('admin.wa-kontrol.tandai', $group->donasi_ids) }}" class="inline">
                                                            @csrf
                                                            <button type="submit"
                                                                    class="inline-flex items-center gap-1 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 px-2.5 py-1.5 text-[11px] font-semibold text-slate-700">
                                                                Tandai Terkirim
                                                            </button>
                                                        </form>
                                                    @endif
                                                @endcan
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @else
                        <table class="min-w-full divide-y divide-gray-200 text-xs">
                            <thead class="bg-gray-50 text-gray-600 uppercase tracking-wider text-[11px]">
                                <tr>
                                    @can('verify', \App\Models\Donasi::class)
                                        <th class="px-4 py-3 text-left w-10">Pilih</th>
                                    @endcan
                                    <th class="px-4 py-3 text-left">No</th>
                                    <th class="px-4 py-3 text-left">Muzaki</th>
                                    <th class="px-4 py-3 text-left">Jenis Dana</th>
                                    <th class="px-4 py-3 text-left">Nominal</th>
                                    <th class="px-4 py-3 text-left">Metode</th>
                                    <th class="px-4 py-3 text-left">Tanggal</th>
                                    <th class="px-4 py-3 text-left">Status WA</th>
                                    <th class="px-4 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 bg-white">
                                @foreach ($donasis as $index => $donasi)
                                    @php
                                        $muzaki = $donasi->muzaki;
                                        $no = $donasis->firstItem() + $index;
                                    @endphp
                                    <tr class="hover:bg-emerald-50/30 transition">
                                        @can('verify', \App\Models\Donasi::class)
                                            <td class="px-4 py-3">
                                                <input type="checkbox" class="wa-row-check rounded border-gray-300 text-emerald-600 focus:ring-emerald-500"
                                                       value="{{ $donasi->id }}">
                                            </td>
                                        @endcan
                                        <td class="px-4 py-3 text-gray-500">{{ $no }}</td>
                                        <td class="px-4 py-3">
                                            <div class="font-semibold text-gray-900">{{ $muzaki->nama ?? '-' }}</div>
                                            <div class="text-[11px] text-gray-500 mt-0.5">
                                                NPWZ: {{ $muzaki->npwz ?? '-' }} | {{ ucfirst($muzaki->jenis?->value ?? $muzaki->jenis ?? '-') }} | HP: {{ $muzaki->no_hp ?? '-' }}
                                            </div>
                                        </td>
                                        <td class="px-4 py-3 text-gray-700">{{ $donasi->jenis_label }}</td>
                                        <td class="px-4 py-3 font-semibold text-emerald-700 whitespace-nowrap">
                                            Rp {{ number_format((float) $donasi->jumlah, 0, ',', '.') }}
                                        </td>
                                        <td class="px-4 py-3 text-gray-600">
                                            {{ $donasi->metode?->label() ?? ucfirst((string) $donasi->metode) }}
                                        </td>
                                        <td class="px-4 py-3 text-gray-600 whitespace-nowrap">
                                            {{ $donasi->tanggal?->translatedFormat('d M Y') ?? '-' }}
                                        </td>
                                        <td class="px-4 py-3">
                                            @if ($donasi->wa_status === 'terkirim')
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-100 text-emerald-800">
                                                    Terkirim
                                                </span>
                                                @if ($donasi->wa_sent_at)
                                                    <div class="text-[10px] text-gray-400 mt-0.5">{{ $donasi->wa_sent_at->format('d/m/Y H:i') }}</div>
                                                @endif
                                            @elseif ($donasi->wa_status === 'gagal')
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-red-100 text-red-700"
                                                      title="{{ $donasi->wa_error ?? '' }}">
                                                    Gagal
                                                </span>
                                            @else
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-gray-100 text-gray-600">
                                                    Belum
                                                </span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 text-right">
                                            <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                                <button type="button"
                                                        onclick='openWaPreviewModal(@json($muzaki->nama ?? "Donatur"), @json($donasi->preview_message), @json($donasi->wa_web_url))'
                                                        class="inline-flex items-center gap-1 rounded-lg border border-gray-300 bg-white hover:bg-gray-50 px-2.5 py-1.5 text-[11px] font-semibold text-gray-700">
                                                    Preview
                                                </button>
                                                @if ($donasi->wa_web_url)
                                                    <a href="{{ $donasi->wa_web_url }}" target="_blank" rel="noopener noreferrer"
                                                       class="inline-flex items-center gap-1 rounded-lg border border-emerald-200 bg-emerald-50 hover:bg-emerald-100 px-2.5 py-1.5 text-[11px] font-semibold text-emerald-700">
                                                        WA Web
                                                    </a>
                                                @endif
                                                @can('verify', \App\Models\Donasi::class)
                                                    <form method="POST" action="{{ route('admin.wa-kontrol.kirim', $donasi->id) }}" class="inline">
                                                        @csrf
                                                        <button type="submit"
                                                                class="inline-flex items-center gap-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 px-2.5 py-1.5 text-[11px] font-semibold text-white">
                                                            Kirim WA
                                                        </button>
                                                    </form>
                                                    @if ($donasi->wa_status !== 'terkirim')
                                                        <form method="POST" action="{{ route('admin.wa-kontrol.tandai', $donasi->id) }}" class="inline">
                                                            @csrf
                                                            <button type="submit"
                                                                    class="inline-flex items-center gap-1 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 px-2.5 py-1.5 text-[11px] font-semibold text-slate-700">
                                                                Tandai Terkirim
                                                            </button>
                                                        </form>
                                                    @endif
                                                @endcan
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </div>

                @php
                    $activePaginator = $mode === 'donatur' ? $donorGroups : $donasis;
                @endphp
                @if ($activePaginator && $activePaginator->hasPages())
                    <div class="px-4 py-3 border-t border-gray-200 bg-gray-50">
                        {{ $activePaginator->links() }}
                    </div>
                @endif
            </div>
        @else
            <div class="bg-white rounded-2xl border border-gray-200 p-10 text-center text-sm text-gray-500 shadow-sm">
                Tidak ada donasi terverifikasi dengan nomor HP yang sesuai dengan filter.
            </div>
        @endif
    </div>

    {{-- Modal Preview Pesan WA --}}
    <div id="wa-preview-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4" role="dialog" aria-modal="true">
        <div class="w-full max-w-lg rounded-2xl bg-white border border-gray-200 shadow-xl overflow-hidden">
            <div class="px-5 py-3.5 border-b border-gray-200 flex items-center justify-between bg-gray-50">
                <div>
                    <h2 class="text-sm font-bold text-gray-900">Preview Pesan WA</h2>
                    <p id="wa-modal-recipient" class="text-xs text-gray-500 mt-0.5"></p>
                </div>
                <button type="button" onclick="closeWaPreviewModal()" class="text-gray-400 hover:text-gray-700 text-lg leading-none px-1">&times;</button>
            </div>
            <div class="p-5">
                <textarea id="wa-modal-message" readonly rows="11"
                          class="w-full rounded-xl border border-gray-300 bg-gray-50 p-3 text-xs text-gray-800 leading-relaxed focus:outline-none"></textarea>
                <div class="mt-3 flex flex-wrap items-center justify-between gap-2">
                    <span id="wa-copy-status" class="text-xs font-medium text-emerald-700 hidden">Teks berhasil disalin ke clipboard.</span>
                    <div class="flex flex-wrap items-center gap-2 ml-auto">
                        <button type="button" onclick="copyWaPreviewMessage()"
                                class="rounded-xl border border-gray-300 bg-white hover:bg-gray-50 px-3.5 py-2 text-xs font-semibold text-gray-700">
                            Salin Teks
                        </button>
                        <a id="wa-modal-open-link" href="#" target="_blank" rel="noopener noreferrer"
                           class="hidden rounded-xl bg-emerald-600 hover:bg-emerald-700 px-3.5 py-2 text-xs font-semibold text-white">
                            Buka di WA Web
                        </a>
                        <button type="button" onclick="closeWaPreviewModal()"
                                class="rounded-xl bg-slate-800 hover:bg-slate-900 px-3.5 py-2 text-xs font-semibold text-white">
                            Tutup
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        (function () {
            const selectAll = document.getElementById('wa-select-all');
            const badge = document.getElementById('wa-selected-badge');

            function updateSelectedBadge() {
                if (!badge) return;
                const count = document.querySelectorAll('.wa-row-check:checked').length;
                if (count > 0) {
                    badge.textContent = count + ' dipilih';
                    badge.classList.remove('hidden');
                } else {
                    badge.classList.add('hidden');
                }
            }

            if (selectAll) {
                selectAll.addEventListener('change', function () {
                    document.querySelectorAll('.wa-row-check').forEach((cb) => {
                        cb.checked = selectAll.checked;
                    });
                    updateSelectedBadge();
                });
            }

            document.querySelectorAll('.wa-row-check').forEach((cb) => {
                cb.addEventListener('change', function () {
                    if (selectAll && !cb.checked) {
                        selectAll.checked = false;
                    }
                    updateSelectedBadge();
                });
            });

            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') {
                    closeWaPreviewModal();
                }
            });
        })();

        function collectSelectedDonationIds() {
            const rawIds = Array.from(document.querySelectorAll('.wa-row-check:checked'))
                .flatMap((cb) => String(cb.value || '').split(','))
                .map((id) => id.trim())
                .filter((id) => id !== '');

            return Array.from(new Set(rawIds));
        }

        function submitWaBulkForm(form, actionType) {
            const ids = collectSelectedDonationIds();
            if (ids.length === 0) {
                alert('Pilih minimal 1 donatur atau transaksi terlebih dahulu.');
                return false;
            }

            const selectedRowCount = document.querySelectorAll('.wa-row-check:checked').length;
            const confirmMsg = actionType === 'mark'
                ? 'Tandai ' + selectedRowCount + ' item terpilih (' + ids.length + ' transaksi) sebagai sudah terkirim?'
                : 'Kirim WA terima kasih ke ' + selectedRowCount + ' item terpilih (' + ids.length + ' transaksi)?';

            if (!confirm(confirmMsg)) {
                return false;
            }

            const template = form.getAttribute('data-base-action') || form.action;
            form.action = template.replace('__IDS__', ids.join(','));
            return true;
        }

        function openWaPreviewModal(recipientName, message, waWebUrl) {
            const modal = document.getElementById('wa-preview-modal');
            const recipientEl = document.getElementById('wa-modal-recipient');
            const messageEl = document.getElementById('wa-modal-message');
            const linkEl = document.getElementById('wa-modal-open-link');
            const copyStatus = document.getElementById('wa-copy-status');

            if (!modal || !messageEl) return;

            recipientEl.textContent = 'Penerima: ' + (recipientName || 'Donatur');
            messageEl.value = message || '';
            copyStatus.classList.add('hidden');

            if (waWebUrl) {
                linkEl.href = waWebUrl;
                linkEl.classList.remove('hidden');
            } else {
                linkEl.href = '#';
                linkEl.classList.add('hidden');
            }

            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeWaPreviewModal() {
            const modal = document.getElementById('wa-preview-modal');
            if (!modal) return;
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        function copyWaPreviewMessage() {
            const messageEl = document.getElementById('wa-modal-message');
            const copyStatus = document.getElementById('wa-copy-status');
            if (!messageEl) return;

            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(messageEl.value).then(() => {
                    copyStatus.classList.remove('hidden');
                });
            } else {
                messageEl.select();
                document.execCommand('copy');
                copyStatus.classList.remove('hidden');
            }
        }
    </script>
    @endpush
</x-app-layout>
