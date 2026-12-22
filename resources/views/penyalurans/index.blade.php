<x-app-layout>
    <x-slot name="title">
        {{ __('Data Penyaluran') }}
    </x-slot>

    @php
        $user = Auth::user();
        $canExport = $user?->hasPermission(\App\Enums\PermissionEnum::EXPORT_DATA) ?? false;
        $canViewMustahiks = $user?->hasPermission(\App\Enums\PermissionEnum::VIEW_MUSTAHIKS) ?? false;

        $today = now()->toDateString();
        $monthStart = now()->startOfMonth()->toDateString();
        $lastMonthStart = now()->subMonthNoOverflow()->startOfMonth()->toDateString();
        $lastMonthEnd = now()->subMonthNoOverflow()->endOfMonth()->toDateString();

        $presetUrl = fn (string $from, string $to) => route('penyalurans.index', array_merge(
            request()->query(),
            ['dari' => $from, 'sampai' => $to, 'page' => null]
        ));

        $presetClass = fn (string $from, string $to) => $dari === $from && $sampai === $to
            ? 'border-emerald-600 bg-emerald-600 text-white'
            : 'border-gray-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-gray-600 dark:text-neutral-300 hover:bg-gray-50 dark:hover:bg-neutral-700';

        $sortHeader = function (string $column, string $label, string $align = '') use ($sort, $direction) {
            $active = $sort === $column;
            $nextDir = $active && $direction === 'asc' ? 'desc' : 'asc';
            $icon = ! $active ? 'ti-arrows-sort' : ($direction === 'asc' ? 'ti-chevron-up' : 'ti-chevron-down');
            $title = $active
                ? 'Diurutkan '.($direction === 'asc' ? 'menaik' : 'menurun').', klik untuk urut '.($nextDir === 'asc' ? 'menaik' : 'menurun')
                : 'Klik untuk mengurutkan '.$label;
            $url = route('penyalurans.index', array_merge(request()->query(), [
                'sort' => $column, 'dir' => $nextDir, 'page' => null,
            ]));

            return '<a href="'.e($url).'" title="'.e($title).'" '
                .'class="inline-flex items-center gap-1 hover:text-emerald-600 '.$align.' '.($active ? 'text-emerald-700 dark:text-emerald-400' : '').'">'
                .e($label)
                .' <i class="ti '.$icon.' text-[10px] '.($active ? 'text-emerald-600 dark:text-emerald-400' : 'text-gray-400').'"></i>'
                .'</a>';
        };
    @endphp

    <div class="bg-white dark:bg-neutral-900 rounded-xl shadow-sm border border-gray-200 dark:border-neutral-800 overflow-hidden">
        <div class="p-6 text-gray-900 dark:text-neutral-100">

            {{-- Toolbar Judul & Aksi Utama --}}
            <div class="flex flex-wrap items-center justify-between gap-3 mb-5 pb-4 border-b border-gray-100 dark:border-neutral-800">
                <div>
                    <h2 class="text-base font-bold text-gray-900 dark:text-neutral-100">Daftar Transaksi Kas Keluar</h2>
                    <p class="text-xs text-gray-500 dark:text-neutral-400">Pantau penyaluran dana kepada mustahik per program, asnaf, sumber dana, serta kelengkapan bukti dan SPJ.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    @if ($canExport)
                        <a href="{{ route('penyalurans.export', array_merge(request()->query(), ['format' => 'simba'])) }}"
                            class="inline-flex items-center px-3.5 py-2 bg-green-700 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-green-800 transition">
                            <i class="ti ti-file-spreadsheet mr-2"></i> Export SIMBA (.xlsx)
                        </a>
                        <a href="{{ route('penyalurans.export', array_merge(request()->query(), ['format' => 'csv'])) }}"
                            class="inline-flex items-center px-3 py-2 bg-green-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-green-700 transition">
                            <i class="ti ti-download mr-1.5"></i> CSV
                        </a>
                    @endif
                    @can('create', \App\Models\Penyaluran::class)
                        <a href="{{ route('penyalurans.migrate') }}"
                            class="inline-flex items-center px-3.5 py-2 bg-sky-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-sky-700 transition">
                            <i class="ti ti-file-upload mr-2"></i>{{ __('Import Excel') }}
                        </a>
                        <a href="{{ route('penyalurans.create') }}"
                            class="inline-flex items-center px-4 py-2 bg-emerald-700 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-emerald-800 transition">
                            <i class="ti ti-plus mr-2"></i>{{ __('Tambah Penyaluran') }}
                        </a>
                    @endcan
                </div>
            </div>

            {{-- Filter Bar (Selaras dengan Kas Masuk) --}}
            <form method="GET" action="{{ route('penyalurans.index') }}" class="space-y-3 mb-5">
                <div class="flex flex-wrap items-center gap-2">
                    <input type="text" name="search" value="{{ $search }}"
                        placeholder="Cari nama mustahik, NRM, NIK, no. transaksi, atau nominal"
                        class="w-full sm:w-80 rounded-md border-gray-300 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 text-xs">

                    <select name="status" class="rounded-md border-gray-300 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100 shadow-sm text-xs focus:border-emerald-500 focus:ring-emerald-500">
                        <option value="">Semua Status</option>
                        @foreach (\App\Enums\DonationStatusEnum::options() as $value => $label)
                            <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                        @endforeach
                    </select>

                    <select name="sumber_dana" class="rounded-md border-gray-300 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100 shadow-sm text-xs focus:border-emerald-500 focus:ring-emerald-500">
                        <option value="">Semua Sumber Dana</option>
                        @foreach ($sumberOptions as $value => $label)
                            <option value="{{ $value }}" @selected($sumberDana === $value)>{{ $label }}</option>
                        @endforeach
                    </select>

                    <select name="asnaf" class="rounded-md border-gray-300 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100 shadow-sm text-xs focus:border-emerald-500 focus:ring-emerald-500">
                        <option value="">Semua Asnaf</option>
                        @foreach ($asnafOptions as $value => $label)
                            <option value="{{ $value }}" @selected($asnaf === $value)>{{ $label }}</option>
                        @endforeach
                    </select>

                    <select name="kategori_program" class="rounded-md border-gray-300 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100 shadow-sm text-xs focus:border-emerald-500 focus:ring-emerald-500">
                        <option value="">Semua Program</option>
                        @foreach ($programOptions as $progName)
                            <option value="{{ $progName }}" @selected($kategoriProgram === $progName)>{{ $progName }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <div class="inline-flex items-center gap-1">
                        <a href="{{ $presetUrl($today, $today) }}" class="rounded-md border px-2.5 py-1.5 text-xs {{ $presetClass($today, $today) }}">Hari ini</a>
                        <a href="{{ $presetUrl($monthStart, $today) }}" class="rounded-md border px-2.5 py-1.5 text-xs {{ $presetClass($monthStart, $today) }}">Bulan ini</a>
                        <a href="{{ $presetUrl($lastMonthStart, $lastMonthEnd) }}" class="rounded-md border px-2.5 py-1.5 text-xs {{ $presetClass($lastMonthStart, $lastMonthEnd) }}">Bulan lalu</a>
                    </div>
                    <input type="date" name="dari" value="{{ $dari }}"
                        class="rounded-md border-gray-300 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100 shadow-sm text-xs focus:border-emerald-500 focus:ring-emerald-500">
                    <input type="date" name="sampai" value="{{ $sampai }}"
                        class="rounded-md border-gray-300 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100 shadow-sm text-xs focus:border-emerald-500 focus:ring-emerald-500">
                    <select name="sort" class="rounded-md border-gray-300 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100 shadow-sm text-xs focus:border-emerald-500 focus:ring-emerald-500">
                        <option value="created_at" @selected($sort === 'created_at')>Terbaru</option>
                        <option value="tanggal" @selected($sort === 'tanggal')>Tanggal</option>
                        <option value="jumlah" @selected($sort === 'jumlah')>Jumlah</option>
                        <option value="kategori_program" @selected($sort === 'kategori_program')>Program</option>
                        <option value="sumber_dana" @selected($sort === 'sumber_dana')>Sumber Dana</option>
                        <option value="asnaf" @selected($sort === 'asnaf')>Asnaf</option>
                        <option value="status" @selected($sort === 'status')>Status</option>
                    </select>
                    <select name="dir" class="rounded-md border-gray-300 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100 shadow-sm text-xs focus:border-emerald-500 focus:ring-emerald-500" title="Urutan">
                        <option value="desc" @selected($direction === 'desc')>Menurun</option>
                        <option value="asc" @selected($direction === 'asc')>Menaik</option>
                    </select>
                    <select name="per_page" class="rounded-md border-gray-300 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100 shadow-sm text-xs focus:border-emerald-500 focus:ring-emerald-500">
                        @foreach ([10, 25, 50, 100] as $n)
                            <option value="{{ $n }}" @selected($perPage === $n)>{{ $n }}/hal</option>
                        @endforeach
                    </select>
                    <button type="submit"
                        class="inline-flex items-center px-3 py-2 bg-emerald-700 rounded-md text-xs font-semibold text-white hover:bg-emerald-800">
                        <i class="ti ti-search mr-1.5"></i> Terapkan
                    </button>
                    @if ($hasFilter)
                        <a href="{{ route('penyalurans.index') }}" class="text-xs text-gray-500 hover:text-emerald-600 underline">Reset</a>
                    @endif
                </div>
            </form>

            {{-- Ringkasan Hasil Filter --}}
            <div class="mb-4 grid grid-cols-1 gap-2 sm:grid-cols-3">
                <div class="rounded-lg border border-gray-200 dark:border-neutral-700 bg-gray-50 dark:bg-neutral-800 px-4 py-2">
                    <div class="text-[10px] uppercase tracking-wide text-gray-500 dark:text-neutral-400">Jumlah Transaksi</div>
                    <div class="text-base font-bold text-gray-800 dark:text-neutral-100">{{ number_format((int) ($summary->transaksi ?? 0), 0, ',', '.') }}</div>
                </div>
                <div class="rounded-lg border border-emerald-200 dark:border-emerald-800 bg-emerald-50 dark:bg-emerald-950/40 px-4 py-2">
                    <div class="text-[10px] uppercase tracking-wide text-emerald-600 dark:text-emerald-400">Total Penyaluran</div>
                    <div class="text-base font-bold text-emerald-800 dark:text-emerald-200">Rp {{ number_format((float) ($summary->total ?? 0), 0, ',', '.') }}</div>
                </div>
                <div class="rounded-lg border border-blue-200 dark:border-blue-800 bg-blue-50 dark:bg-blue-950/40 px-4 py-2">
                    <div class="text-[10px] uppercase tracking-wide text-blue-600 dark:text-blue-400">Disetujui</div>
                    <div class="text-base font-bold text-blue-800 dark:text-blue-200">Rp {{ number_format((float) ($summary->total_approved ?? 0), 0, ',', '.') }}</div>
                </div>
            </div>

            {{-- Rincian per Sumber Dana --}}
            @if (! empty($sumberSummary))
                <div class="mb-4 flex flex-wrap gap-2">
                    @if ($sumberDana !== '')
                        <a href="{{ route('penyalurans.index', array_merge(request()->query(), ['sumber_dana' => null, 'page' => null])) }}"
                            class="inline-flex items-center gap-1.5 rounded-full border border-gray-300 dark:border-neutral-700 bg-gray-100 dark:bg-neutral-800 px-3 py-1 text-[11px] font-semibold text-gray-700 dark:text-neutral-200 hover:bg-gray-200 transition">
                            Semua Sumber Dana
                        </a>
                    @endif
                    @foreach ($sumberSummary as $value => $row)
                        <a href="{{ route('penyalurans.index', array_merge(request()->query(), ['sumber_dana' => $sumberDana === $value ? null : $value, 'page' => null])) }}"
                            title="Filter sumber dana ini"
                            class="inline-flex items-center gap-2 rounded-full border px-3 py-1 transition {{ $sumberDana === $value ? 'border-emerald-500 bg-emerald-50 dark:bg-emerald-950/50' : 'border-gray-200 dark:border-neutral-700 bg-white dark:bg-neutral-800 hover:border-emerald-300 hover:bg-emerald-50/50' }}">
                            <span class="text-[11px] text-gray-600 dark:text-neutral-300">{{ $sumberOptions[$value] ?? ucfirst(str_replace('_', ' ', $value)) }}</span>
                            <span class="text-xs font-bold text-gray-800 dark:text-neutral-100">Rp {{ number_format($row['total'], 0, ',', '.') }}</span>
                            <span class="rounded-full bg-gray-100 dark:bg-neutral-700 px-1.5 text-[10px] font-semibold text-gray-600 dark:text-neutral-200">{{ $row['transaksi'] }}</span>
                        </a>
                    @endforeach
                </div>
            @endif

            {{-- Tabel Kas Keluar --}}
            <div class="overflow-x-auto border border-gray-200 dark:border-neutral-700 rounded-lg">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-neutral-700">
                    <thead class="bg-gray-50 dark:bg-neutral-800">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-neutral-400 uppercase tracking-wider">No</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-neutral-400 uppercase tracking-wider">{!! $sortHeader('tanggal', 'Tanggal & No. Transaksi') !!}</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-neutral-400 uppercase tracking-wider">Mustahik</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-neutral-400 uppercase tracking-wider">{!! $sortHeader('kategori_program', 'Program & Sumber Dana') !!}</th>
                            <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 dark:text-neutral-400 uppercase tracking-wider">{!! $sortHeader('jumlah', 'Jumlah', 'justify-end') !!}</th>
                            <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 dark:text-neutral-400 uppercase tracking-wider">{!! $sortHeader('status', 'Status', 'justify-center') !!}</th>
                            <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 dark:text-neutral-400 uppercase tracking-wider">Bukti &amp; SPJ</th>
                            <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 dark:text-neutral-400 uppercase tracking-wider">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white dark:bg-neutral-900 divide-y divide-gray-200 dark:divide-neutral-800">
                        @forelse ($penyalurans as $penyaluran)
                            @php
                                $sumberKey = $penyaluran->sumber_dana ?: 'zakat';
                                $sumberLabel = $sumberOptions[$sumberKey] ?? strtoupper((string) $sumberKey);
                                $asnafLabel = $penyaluran->asnaf?->label();
                                $kelText = ! empty($penyaluran->mustahik?->kelurahan) && ! ctype_digit((string) $penyaluran->mustahik->kelurahan)
                                    ? $penyaluran->mustahik->kelurahan
                                    : null;
                                $wilayahLine = collect([$kelText, $penyaluran->mustahik?->kecamatan])->filter()->implode(', ');
                            @endphp
                            <tr class="hover:bg-emerald-50/40 dark:hover:bg-neutral-800/40 transition-colors">
                                <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-500 dark:text-neutral-400">
                                    {{ $penyalurans->firstItem() + $loop->index }}
                                </td>

                                <td class="px-4 py-3 whitespace-nowrap">
                                    <span class="text-sm text-gray-700 dark:text-neutral-200">{{ optional($penyaluran->tanggal)->format('d/m/Y') }}</span>
                                    <span class="block text-[10px] font-mono text-emerald-700 dark:text-emerald-400 font-semibold">
                                        {{ optional($penyaluran->tanggal)->format('d/m/y') }}/kk/1/{{ str_pad($penyaluran->id, 7, '0', STR_PAD_LEFT) }}
                                    </span>
                                </td>

                                <td class="px-4 py-3 text-sm">
                                    @if ($penyaluran->mustahik && $canViewMustahiks)
                                        <a href="{{ route('mustahiks.show', $penyaluran->mustahik) }}" class="font-semibold text-emerald-700 dark:text-emerald-400 hover:underline">
                                            {{ $penyaluran->mustahik->nama }}
                                        </a>
                                    @else
                                        <span class="font-semibold text-gray-900 dark:text-neutral-100">{{ $penyaluran->mustahik?->nama ?? '-' }}</span>
                                    @endif
                                    <span class="block text-[10px] font-mono text-gray-500 dark:text-neutral-400">{{ $penyaluran->mustahik?->nrm ?? '-' }}</span>
                                    @if ($wilayahLine !== '')
                                        <span class="block text-[10px] text-gray-400 dark:text-neutral-500">{{ $wilayahLine }}</span>
                                    @endif
                                </td>

                                <td class="px-4 py-3 text-xs text-gray-700 dark:text-neutral-200 max-w-[230px]">
                                    <div class="font-semibold text-gray-800 dark:text-neutral-100">
                                        {{ $penyaluran->program?->nama ?? $penyaluran->kategori_program ?? $penyaluran->jenis_bantuan }}
                                    </div>
                                    <div class="mt-0.5 text-[11px] text-gray-500 dark:text-neutral-400">
                                        {{ collect([$asnafLabel ? 'Asnaf ' . $asnafLabel : null, $sumberLabel])->filter()->implode(', ') }}
                                    </div>
                                </td>

                                <td class="px-4 py-3 whitespace-nowrap text-right text-sm font-black text-gray-900 dark:text-neutral-100 tabular-nums">
                                    Rp {{ number_format((float) $penyaluran->jumlah, 0, ',', '.') }}
                                </td>

                                <td class="px-4 py-3 whitespace-nowrap text-center">
                                    @php
                                        $badge = match ($penyaluran->status) {
                                            \App\Enums\DonationStatusEnum::PENDING => 'bg-yellow-100 text-yellow-800 dark:bg-yellow-950/60 dark:text-yellow-300',
                                            \App\Enums\DonationStatusEnum::APPROVED => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300',
                                            default => 'bg-red-100 text-red-800 dark:bg-red-950/60 dark:text-red-300',
                                        };
                                    @endphp
                                    <span class="px-2 py-1 text-xs font-semibold rounded {{ $badge }}">
                                        {{ $penyaluran->status?->label() ?? '-' }}
                                    </span>
                                    @if ($penyaluran->verified_at)
                                        <span class="block text-[10px] text-gray-400 mt-1">{{ optional($penyaluran->verified_at)->format('d/m/y H:i') }}</span>
                                    @endif
                                </td>

                                <td class="px-4 py-3 whitespace-nowrap text-center">
                                    @if ($penyaluran->bukti_file)
                                        <a href="{{ \Illuminate\Support\Facades\URL::temporarySignedRoute('file.download', now()->addMinutes(60), ['path' => $penyaluran->bukti_file]) }}"
                                            target="_blank" class="block text-[11px] font-medium text-emerald-600 dark:text-emerald-400 hover:underline">Lihat bukti</a>
                                    @else
                                        <span class="block text-[10px] text-gray-400">Tanpa bukti</span>
                                    @endif
                                    @if ($penyaluran->status === \App\Enums\DonationStatusEnum::APPROVED)
                                        <div class="mt-1 inline-flex items-center gap-1.5 text-[10px]">
                                            <a href="{{ route('transaksi.kas-keluar.spj', $penyaluran) }}" target="_blank"
                                                class="text-blue-600 dark:text-blue-400 hover:underline font-semibold">SPJ</a>
                                            <span class="text-gray-300">|</span>
                                            <a href="{{ route('transaksi.kas-keluar.kwitansi', $penyaluran) }}" target="_blank"
                                                class="text-gray-600 dark:text-neutral-300 hover:underline font-semibold">Kwitansi</a>
                                        </div>
                                    @endif
                                </td>

                                <td class="px-4 py-3 whitespace-nowrap text-right">
                                    <div class="inline-flex items-center gap-1">
                                        <a href="{{ route('penyalurans.show', $penyaluran) }}" title="Detail penyaluran"
                                            class="p-1.5 rounded-md border border-gray-300 dark:border-neutral-700 text-gray-600 dark:text-neutral-300 hover:bg-gray-50 dark:hover:bg-neutral-800">
                                            <i class="ti ti-eye"></i>
                                        </a>
                                        @can('update', $penyaluran)
                                            <a href="{{ route('penyalurans.edit', $penyaluran) }}" title="Edit penyaluran"
                                                class="p-1.5 rounded-md border border-gray-300 dark:border-neutral-700 text-gray-600 dark:text-neutral-300 hover:bg-gray-50 dark:hover:bg-neutral-800">
                                                <i class="ti ti-pencil"></i>
                                            </a>
                                        @endcan
                                        @can('verify', $penyaluran)
                                            @if ($penyaluran->status === \App\Enums\DonationStatusEnum::PENDING)
                                                <form method="POST" action="{{ route('transaksi.kas-keluar.verify', $penyaluran) }}" class="inline">
                                                    @csrf
                                                    <input type="hidden" name="decision" value="{{ \App\Enums\DonationStatusEnum::APPROVED->value }}">
                                                    <button type="submit" title="Setujui penyaluran"
                                                        class="p-1.5 rounded-md border border-emerald-300 text-emerald-700 hover:bg-emerald-50">
                                                        <i class="ti ti-check"></i>
                                                    </button>
                                                </form>
                                                <button type="button" title="Tolak penyaluran"
                                                    onclick="document.getElementById('reject-penyaluran-{{ $penyaluran->id }}').classList.toggle('hidden')"
                                                    class="p-1.5 rounded-md border border-amber-300 text-amber-700 hover:bg-amber-50">
                                                    <i class="ti ti-x"></i>
                                                </button>
                                            @endif
                                        @endcan
                                        @can('delete', $penyaluran)
                                            <form method="POST" action="{{ route('penyalurans.destroy', $penyaluran) }}" class="inline"
                                                onsubmit="confirmDelete(this, 'Yakin ingin menghapus penyaluran #{{ $penyaluran->id }}?'); return false;">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" title="Hapus penyaluran"
                                                    class="p-1.5 rounded-md border border-red-300 text-red-700 hover:bg-red-50">
                                                    <i class="ti ti-trash"></i>
                                                </button>
                                            </form>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                            @can('verify', $penyaluran)
                                @if ($penyaluran->status === \App\Enums\DonationStatusEnum::PENDING)
                                    <tr id="reject-penyaluran-{{ $penyaluran->id }}" class="hidden bg-red-50 dark:bg-red-950/20">
                                        <td colspan="8" class="px-4 py-3">
                                            <form method="POST" action="{{ route('transaksi.kas-keluar.verify', $penyaluran) }}" class="flex flex-wrap items-start gap-2">
                                                @csrf
                                                <input type="hidden" name="decision" value="{{ \App\Enums\DonationStatusEnum::REJECTED->value }}">
                                                <label class="text-xs font-semibold text-red-800 dark:text-red-300 pt-2">Alasan tolak #{{ $penyaluran->id }}:</label>
                                                <textarea name="rejection_reason" required rows="2" maxlength="500"
                                                    placeholder="Tuliskan alasan penolakan"
                                                    class="w-72 rounded-md border border-red-200 px-2 py-1 text-xs dark:bg-neutral-800 dark:border-neutral-700 dark:text-neutral-100"></textarea>
                                                <button type="submit" class="px-3 py-1.5 rounded-md bg-red-600 text-white text-xs font-semibold hover:bg-red-700">
                                                    Tolak Penyaluran
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @endif
                            @endcan
                        @empty
                            <tr>
                                <td colspan="8" class="px-6 py-8 text-center text-sm text-gray-400 italic">Tidak ada data penyaluran pada filter ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 text-xs text-gray-500 dark:text-neutral-400">
                <div>Menampilkan {{ $penyalurans->firstItem() ?? 0 }} sampai {{ $penyalurans->lastItem() ?? 0 }} dari {{ $penyalurans->total() }} data</div>
                <div>{{ $penyalurans->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>
