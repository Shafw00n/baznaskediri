<x-app-layout>
    <x-slot name="title">
        {{ __('Data Donasi') }}
    </x-slot>

    @php
        $today = now()->toDateString();
        $monthStart = now()->startOfMonth()->toDateString();
        $lastMonthStart = now()->subMonthNoOverflow()->startOfMonth()->toDateString();
        $lastMonthEnd = now()->subMonthNoOverflow()->endOfMonth()->toDateString();

        $presetUrl = fn (string $from, string $to) => route('donasis.index', array_merge(
            request()->query(),
            ['dari' => $from, 'sampai' => $to, 'page' => null]
        ));

        $presetClass = fn (string $from, string $to) => $dari === $from && $sampai === $to
            ? 'border-emerald-600 bg-emerald-600 text-white'
            : 'border-gray-300 bg-white text-gray-600 hover:bg-gray-50';

        $sortHeader = function (string $column, string $label, string $align = '') use ($sort, $direction) {
            $active = $sort === $column;
            $nextDir = $active && $direction === 'asc' ? 'desc' : 'asc';
            $icon = ! $active ? 'ti-arrows-sort' : ($direction === 'asc' ? 'ti-chevron-up' : 'ti-chevron-down');
            $title = $active
                ? 'Diurutkan '.($direction === 'asc' ? 'menaik' : 'menurun').' — klik untuk '.($nextDir === 'asc' ? 'menaik' : 'menurun')
                : 'Klik untuk mengurutkan '.$label;
            $url = route('donasis.index', array_merge(request()->query(), [
                'sort' => $column, 'dir' => $nextDir, 'page' => null,
            ]));

            return '<a href="'.e($url).'" title="'.e($title).'" '
                .'class="inline-flex items-center gap-1 hover:text-emerald-600 '.$align.' '.($active ? 'text-emerald-700' : '').'">'
                .e($label)
                .' <i class="ti '.$icon.' text-[10px] '.($active ? 'text-emerald-600' : 'text-gray-400').'"></i>'
                .'</a>';
        };
    @endphp

    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="p-6">

            {{-- Toolbar Judul & Aksi Utama --}}
            <div class="flex flex-wrap items-center justify-between gap-3 mb-5 pb-4 border-b border-gray-100">
                <div>
                    <h2 class="text-base font-bold text-gray-900">Daftar Transaksi Kas Masuk</h2>
                    <p class="text-xs text-gray-500">Pantau penerimaan zakat, infak, sedekah, serta hasil import Excel.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('donasis.export', array_merge(request()->query(), ['format' => 'simba'])) }}"
                        class="inline-flex items-center px-3.5 py-2 bg-green-700 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-green-800 transition">
                        <i class="ti ti-file-spreadsheet mr-2"></i> Export SIMBA (.xlsx)
                    </a>
                    <a href="{{ route('donasis.export', array_merge(request()->query(), ['format' => 'csv'])) }}"
                        class="inline-flex items-center px-3 py-2 bg-green-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-green-700 transition">
                        <i class="ti ti-download mr-1.5"></i> CSV
                    </a>
                    @can('create', \App\Models\Donasi::class)
                        <a href="{{ route('donasis.import') }}"
                            class="inline-flex items-center px-3.5 py-2 bg-sky-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-sky-700 transition">
                            <i class="ti ti-file-upload mr-2"></i>{{ __('Import Excel') }}
                        </a>
                        <a href="{{ route('donasis.create') }}"
                            class="inline-flex items-center px-4 py-2 bg-emerald-700 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-emerald-800 transition">
                            <i class="ti ti-plus mr-2"></i>{{ __('Tambah Donasi') }}
                        </a>
                    @endcan
                </div>
            </div>

            {{-- Filter --}}
            <form method="GET" action="{{ route('donasis.index') }}" class="space-y-3 mb-5">
                <div class="flex flex-wrap items-center gap-2">
                    <input type="text" name="search" value="{{ $search }}"
                        placeholder="Cari nama / NPWZ / NIK / HP / Order ID / nominal"
                        class="w-full sm:w-72 rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 text-xs">
                    <select name="status" class="rounded-md border-gray-300 shadow-sm text-xs focus:border-emerald-500 focus:ring-emerald-500">
                        <option value="">Semua Status</option>
                        @foreach (\App\Enums\DonationStatusEnum::options() as $value => $label)
                            <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <select name="jenis_dana" class="rounded-md border-gray-300 shadow-sm text-xs focus:border-emerald-500 focus:ring-emerald-500">
                        <option value="">Semua Jenis Dana</option>
                        @foreach ($jenisOptions as $value => $label)
                            <option value="{{ $value }}" @selected($jenis === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <select name="metode" class="rounded-md border-gray-300 shadow-sm text-xs focus:border-emerald-500 focus:ring-emerald-500">
                        <option value="">Semua Metode</option>
                        @foreach ($metodeOptions as $value => $label)
                            <option value="{{ $value }}" @selected($metode === $value)>{{ $label }}</option>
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
                        class="rounded-md border-gray-300 shadow-sm text-xs focus:border-emerald-500 focus:ring-emerald-500">
                    <input type="date" name="sampai" value="{{ $sampai }}"
                        class="rounded-md border-gray-300 shadow-sm text-xs focus:border-emerald-500 focus:ring-emerald-500">
                    <select name="sort" class="rounded-md border-gray-300 shadow-sm text-xs focus:border-emerald-500 focus:ring-emerald-500">
                        <option value="created_at" @selected($sort === 'created_at')>Terbaru</option>
                        <option value="tanggal" @selected($sort === 'tanggal')>Tanggal</option>
                        <option value="jumlah" @selected($sort === 'jumlah')>Jumlah</option>
                        <option value="status" @selected($sort === 'status')>Status</option>
                        <option value="jenis_dana" @selected($sort === 'jenis_dana')>Jenis Dana</option>
                        <option value="metode" @selected($sort === 'metode')>Metode</option>
                    </select>
                    <select name="dir" class="rounded-md border-gray-300 shadow-sm text-xs focus:border-emerald-500 focus:ring-emerald-500" title="Urutan">
                        <option value="desc" @selected($direction === 'desc')>Menurun</option>
                        <option value="asc" @selected($direction === 'asc')>Menaik</option>
                    </select>
                    <select name="per_page" class="rounded-md border-gray-300 shadow-sm text-xs focus:border-emerald-500 focus:ring-emerald-500">
                        @foreach ([10, 25, 50, 100] as $n)
                            <option value="{{ $n }}" @selected($perPage === $n)>{{ $n }}/hal</option>
                        @endforeach
                    </select>
                    <button type="submit"
                        class="inline-flex items-center px-3 py-2 bg-emerald-700 rounded-md text-xs font-semibold text-white hover:bg-emerald-800">
                        <i class="ti ti-search mr-1.5"></i> Terapkan
                    </button>
                    @if ($hasFilter)
                        <a href="{{ route('donasis.index') }}" class="text-xs text-gray-500 hover:text-emerald-600 underline">Reset</a>
                    @endif
                </div>
            </form>

            {{-- Ringkasan hasil filter --}}
            <div class="mb-4 grid grid-cols-1 gap-2 sm:grid-cols-3">
                <div class="rounded-lg border border-gray-200 bg-gray-50 px-4 py-2">
                    <div class="text-[10px] uppercase tracking-wide text-gray-500">Jumlah Transaksi</div>
                    <div class="text-base font-bold text-gray-800">{{ number_format((int) ($summary->transaksi ?? 0), 0, ',', '.') }}</div>
                </div>
                <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-2">
                    <div class="text-[10px] uppercase tracking-wide text-emerald-600">Total Nominal</div>
                    <div class="text-base font-bold text-emerald-800">Rp {{ number_format((float) ($summary->total ?? 0), 0, ',', '.') }}</div>
                </div>
                <div class="rounded-lg border border-blue-200 bg-blue-50 px-4 py-2">
                    <div class="text-[10px] uppercase tracking-wide text-blue-600">Disetujui</div>
                    <div class="text-base font-bold text-blue-800">Rp {{ number_format((float) ($summary->total_approved ?? 0), 0, ',', '.') }}</div>
                </div>
            </div>

            {{-- Rincian per jenis dana --}}
            @if (! empty($jenisSummary))
                <div class="mb-4 flex flex-wrap gap-2">
                    @foreach ($jenisSummary as $value => $row)
                        <a href="{{ route('donasis.index', array_merge(request()->query(), ['jenis_dana' => $value, 'page' => null])) }}"
                            title="Filter jenis dana ini"
                            class="inline-flex items-center gap-2 rounded-full border px-3 py-1 transition {{ $jenis === $value ? 'border-emerald-500 bg-emerald-50' : 'border-gray-200 bg-white hover:border-emerald-300 hover:bg-emerald-50/50' }}">
                            <span class="text-[11px] text-gray-600">{{ $jenisOptions[$value] ?? ucfirst(str_replace('_', ' ', $value)) }}</span>
                            <span class="text-xs font-bold text-gray-800">Rp {{ number_format($row['total'], 0, ',', '.') }}</span>
                            <span class="rounded-full bg-gray-100 px-1.5 text-[10px] font-semibold text-gray-600">{{ $row['transaksi'] }}</span>
                        </a>
                    @endforeach
                </div>
            @endif

            {{-- Tabel --}}
            <div class="overflow-x-auto border border-gray-200 rounded">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">No</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">{!! $sortHeader('tanggal', 'Tanggal & No. Setor') !!}</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Muzaki</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">{!! $sortHeader('jenis_dana', 'Jenis Dana') !!}</th>
                            <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">{!! $sortHeader('jumlah', 'Jumlah', 'justify-end') !!}</th>
                            <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">{!! $sortHeader('status', 'Status', 'justify-center') !!}</th>
                            <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">{!! $sortHeader('metode', 'Metode / Bukti', 'justify-center') !!}</th>
                            <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse ($donasis as $donasi)
                            <tr class="hover:bg-emerald-50/40">
                                <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-500">
                                    {{ $donasis->firstItem() + $loop->index }}
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <span class="text-sm text-gray-700">{{ optional($donasi->tanggal)->format('d/m/Y') }}</span>
                                    <span class="block text-[10px] font-mono text-emerald-700 font-semibold">
                                        {{ optional($donasi->tanggal)->format('d/m/y') }}/km/1/{{ str_pad($donasi->id, 7, '0', STR_PAD_LEFT) }}
                                    </span>
                                    @if ($donasi->midtrans_order_id)
                                        <span class="block text-[10px] text-gray-400 font-mono">{{ $donasi->midtrans_order_id }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-sm">
                                    <a href="{{ route('muzakis.show', $donasi->muzaki) }}" class="font-semibold text-emerald-700 hover:underline">
                                        {{ $donasi->muzaki->nama }}
                                    </a>
                                    <span class="block text-[10px] text-gray-400">{{ $donasi->muzaki->npwz ?? '-' }}</span>
                                </td>
                                <td class="px-4 py-3 text-xs text-gray-700 max-w-[200px]">
                                    {{ $donasi->jenis_dana?->label() ?? '-' }}
                                    @if ($donasi->periode)
                                        <span class="block text-[10px] text-gray-400">Periode: {{ $donasi->periode }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-right text-sm font-black text-gray-900">
                                    Rp {{ number_format((float) $donasi->jumlah, 0, ',', '.') }}
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-center">
                                    @php
                                        $badge = match ($donasi->status) {
                                            \App\Enums\DonationStatusEnum::PENDING => 'bg-yellow-100 text-yellow-800',
                                            \App\Enums\DonationStatusEnum::APPROVED => 'bg-emerald-100 text-emerald-800',
                                            default => 'bg-red-100 text-red-800',
                                        };
                                    @endphp
                                    <span class="px-2 py-1 text-xs font-semibold rounded {{ $badge }}">{{ $donasi->status?->label() }}</span>
                                    @if ($donasi->verified_at)
                                        <span class="block text-[10px] text-gray-400 mt-1">{{ optional($donasi->verified_at)->format('d/m/y H:i') }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-center">
                                    <span class="text-xs text-gray-600 uppercase font-mono">{{ $donasi->metode ?? '-' }}</span>
                                    @if ($donasi->bukti_file)
                                        <a href="{{ \Illuminate\Support\Facades\URL::temporarySignedRoute('file.download', now()->addMinutes(60), ['path' => $donasi->bukti_file]) }}"
                                            target="_blank" class="block text-[10px] text-emerald-600 hover:underline">Lihat bukti</a>
                                    @else
                                        <span class="block text-[10px] text-gray-400">Tanpa bukti</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-right">
                                    <div class="inline-flex items-center gap-1">
                                        <a href="{{ route('donasis.show', $donasi) }}" title="Detail donasi"
                                            class="p-1.5 rounded-md border border-gray-300 text-gray-600 hover:bg-gray-50">
                                            <i class="ti ti-eye"></i>
                                        </a>
                                        <a href="{{ route('donasis.edit', $donasi) }}" title="Edit donasi"
                                            class="p-1.5 rounded-md border border-gray-300 text-gray-600 hover:bg-gray-50">
                                            <i class="ti ti-pencil"></i>
                                        </a>
                                        @can('verify', $donasi)
                                            @if ($donasi->status === \App\Enums\DonationStatusEnum::PENDING)
                                                <form method="POST" action="{{ route('donasis.verify', $donasi) }}" class="inline">
                                                    @csrf
                                                    <input type="hidden" name="decision" value="{{ \App\Models\Donasi::STATUS_APPROVED }}">
                                                    <button type="submit" title="Setujui donasi"
                                                        class="p-1.5 rounded-md border border-emerald-300 text-emerald-700 hover:bg-emerald-50">
                                                        <i class="ti ti-check"></i>
                                                    </button>
                                                </form>
                                                <button type="button" title="Tolak donasi"
                                                    onclick="document.getElementById('reject-{{ $donasi->id }}').classList.toggle('hidden')"
                                                    class="p-1.5 rounded-md border border-amber-300 text-amber-700 hover:bg-amber-50">
                                                    <i class="ti ti-x"></i>
                                                </button>
                                            @endif
                                        @endcan
                                        @can('delete', $donasi)
                                            <form method="POST" action="{{ route('donasis.destroy', $donasi) }}" class="inline"
                                                onsubmit="confirmDelete(this, 'Yakin ingin menghapus donasi #{{ $donasi->id }}?'); return false;">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" title="Hapus donasi"
                                                    class="p-1.5 rounded-md border border-red-300 text-red-700 hover:bg-red-50">
                                                    <i class="ti ti-trash"></i>
                                                </button>
                                            </form>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                            @can('verify', $donasi)
                                @if ($donasi->status === \App\Enums\DonationStatusEnum::PENDING)
                                    <tr id="reject-{{ $donasi->id }}" class="hidden bg-red-50">
                                        <td colspan="8" class="px-4 py-3">
                                            <form method="POST" action="{{ route('donasis.verify', $donasi) }}" class="flex flex-wrap items-start gap-2">
                                                @csrf
                                                <input type="hidden" name="decision" value="{{ \App\Models\Donasi::STATUS_REJECTED }}">
                                                <label class="text-xs font-semibold text-red-800 pt-2">Alasan tolak #{{ $donasi->id }}:</label>
                                                <textarea name="rejection_reason" required rows="2" maxlength="1000"
                                                    placeholder="Tuliskan alasan penolakan…"
                                                    class="w-72 rounded-md border border-red-200 px-2 py-1 text-xs"></textarea>
                                                <button type="submit" class="px-3 py-1.5 rounded-md bg-red-600 text-white text-xs font-semibold hover:bg-red-700">
                                                    Tolak Donasi
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @endif
                            @endcan
                        @empty
                            <tr>
                                <td colspan="8" class="px-6 py-8 text-center text-sm text-gray-400 italic">Tidak ada data donasi pada filter ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 text-xs text-gray-500">
                <div>Menampilkan {{ $donasis->firstItem() ?? 0 }}–{{ $donasis->lastItem() ?? 0 }} dari {{ $donasis->total() }} data</div>
                <div>{{ $donasis->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>
