<x-app-layout>
    <x-slot name="title">
        {{ __('Daftar Muzaki') }}
    </x-slot>

    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        {{-- Header: Judul & Tombol Export / Registrasi --}}
        <div class="p-6 pb-4 border-b border-slate-100">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <h1 class="text-xl sm:text-2xl font-bold text-slate-900 font-display">
                    Daftar Muzaki
                </h1>
                <div class="flex flex-wrap items-center gap-2">
                    @if (Auth::user()?->hasPermission(\App\Enums\PermissionEnum::EXPORT_DATA))
                        <a href="{{ route('muzakis.export', request()->query()) }}"
                            class="inline-flex items-center px-3.5 py-2 border border-emerald-200 bg-emerald-50 hover:bg-emerald-100 text-emerald-800 text-xs font-semibold rounded-xl transition-colors">
                            Export to Excel
                        </a>
                        <a href="{{ route('muzakis.export', array_merge(request()->query(), ['format' => 'pdf'])) }}"
                            class="inline-flex items-center px-3.5 py-2 border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-semibold rounded-xl transition-colors">
                            PDF
                        </a>
                    @endif
                    @can('create', \App\Models\Muzaki::class)
                        <a href="{{ route('muzakis.create') }}"
                            class="inline-flex items-center px-4 py-2 bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-semibold rounded-xl shadow-sm transition-colors">
                            + Registrasi
                        </a>
                    @endcan
                </div>
            </div>
        </div>

        <div class="p-6 pt-4">
            {{-- Tabs: Muzaki Perorangan vs Muzaki Lembaga --}}
            @php
                $tab = request('tab', 'perorangan');
            @endphp
            <div class="flex border-b border-gray-300 mb-4">
                <a href="{{ route('muzakis.index', array_merge(request()->query(), ['tab' => 'perorangan', 'page' => null])) }}"
                    class="px-8 py-2.5 text-xs font-bold border-t border-l border-r rounded-t-md transition-colors {{ $tab === 'perorangan' ? 'bg-white text-gray-900 border-gray-300 -mb-px font-bold shadow-[0_-2px_4px_rgba(0,0,0,0.02)]' : 'bg-gray-100 text-gray-500 hover:text-gray-700 hover:bg-gray-50 border-transparent' }}">
                    Muzaki Perorangan
                </a>
                <a href="{{ route('muzakis.index', array_merge(request()->query(), ['tab' => 'lembaga', 'page' => null])) }}"
                    class="px-8 py-2.5 text-xs font-medium border-t border-l border-r rounded-t-md transition-colors ml-1 {{ $tab === 'lembaga' ? 'bg-white text-gray-900 border-gray-300 -mb-px font-bold shadow-[0_-2px_4px_rgba(0,0,0,0.02)]' : 'bg-gray-100 text-gray-500 hover:text-gray-700 hover:bg-gray-50 border-transparent' }}">
                    Muzaki Lembaga
                </a>
            </div>

            {{-- Filter & Action Bar --}}
            <form method="GET" action="{{ route('muzakis.index') }}" class="mb-4">
                <input type="hidden" name="tab" value="{{ $activeTab }}">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-2 flex-1">
                        {{-- Dropdown Action --}}
                        @can('create', \App\Models\Muzaki::class)
                            <div class="relative w-40 shrink-0">
                                <select id="actionSelect" onchange="handleAction(this.value)"
                                    class="w-full text-xs rounded-xl border-slate-300 bg-white py-1.5 pl-3 pr-8 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 text-slate-700 shadow-sm">
                                    <option value="">Action</option>
                                    <option value="import_excel">Import Excel</option>
                                    <option value="import">Import CSV</option>
                                </select>
                            </div>
                        @endcan

                        {{-- Input Keyword --}}
                        <div class="relative flex-1">
                            <input type="text" name="keyword" value="{{ request('keyword', request('search')) }}"
                                placeholder="INPUT KEYWORD"
                                class="w-full text-xs rounded-xl border-slate-300 py-1.5 px-3 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 placeholder-slate-400 text-slate-800 shadow-sm">
                        </div>

                        {{-- Dropdown Instansi (searchable combobox) --}}
                        <div class="relative w-64 shrink-0" x-data="instansiPicker(@js($instansiList), @js(request('instansi')))"
                            @click.outside="open = false">
                            <input type="hidden" name="instansi" :value="selected">
                            <input type="text" x-model="search" @focus="open = true; $event.target.select()"
                                @keydown.enter.prevent="enterPressed()" @keydown.escape="open = false"
                                placeholder="Semua Instansi" autocomplete="off"
                                class="w-full text-xs rounded-xl border-slate-300 py-1.5 pl-3 pr-7 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 placeholder-slate-400 text-slate-800 shadow-sm">
                            <button type="button" x-show="selected" x-cloak @click="pilih('')" title="Hapus filter instansi"
                                class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-700 leading-none text-sm">&times;</button>
                            <div x-show="open" x-cloak
                                class="absolute z-30 mt-1 w-full max-h-64 overflow-y-auto bg-white border border-slate-200 rounded-xl shadow-lg">
                                <button type="button" @click="pilih('')"
                                    class="block w-full text-left px-3 py-1.5 text-xs text-slate-500 italic hover:bg-emerald-50">
                                    Semua Instansi
                                </button>
                                <template x-for="item in filtered" :key="item">
                                    <button type="button" @click="pilih(item)" x-text="item"
                                        :class="item === selected ? 'bg-emerald-50 text-emerald-700 font-semibold' : 'text-slate-700'"
                                        class="block w-full text-left px-3 py-1.5 text-xs hover:bg-emerald-50"></button>
                                </template>
                                <div x-show="filtered.length === 0" class="px-3 py-2 text-xs text-slate-400 italic">
                                    Tidak ada instansi cocok
                                </div>
                            </div>
                        </div>

                        {{-- Filter Status --}}
                        <select name="status"
                            class="w-36 text-xs rounded-xl border-slate-300 bg-white py-1.5 pl-3 pr-8 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 text-slate-700 shadow-sm">
                            <option value="">Semua Status</option>
                            <option value="aktif" @selected($selectedStatus === 'aktif')>Aktif</option>
                            <option value="nonaktif" @selected($selectedStatus === 'nonaktif')>Nonaktif</option>
                        </select>

                        {{-- Baris per halaman --}}
                        <select name="per_page"
                            class="w-24 text-xs rounded-xl border-slate-300 bg-white py-1.5 pl-3 pr-8 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 text-slate-700 shadow-sm">
                            @foreach ([15, 25, 50, 100] as $n)
                                <option value="{{ $n }}" @selected($perPage === $n)>{{ $n }}/hal</option>
                            @endforeach
                        </select>

                        {{-- Tombol Cari --}}
                        <button type="submit"
                            class="px-5 py-1.5 bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-semibold rounded-xl shadow-sm transition-colors">
                            Cari
                        </button>
                        @if ($hasFilter)
                            <a href="{{ route('muzakis.index', ['tab' => $activeTab]) }}"
                                class="text-xs text-slate-500 hover:text-emerald-700 underline whitespace-nowrap">Reset</a>
                        @endif
                    </div>

                    {{-- Quick Pagination Info --}}
                    <div class="flex items-center gap-2 text-xs text-gray-600 justify-end">
                        <span class="inline-flex items-center justify-center h-7 w-7 border border-gray-300 bg-white rounded font-bold text-gray-700">
                            {{ $muzakis->currentPage() }}
                        </span>
                        <span>of {{ max(1, $muzakis->lastPage()) }}</span>
                        @if($muzakis->hasMorePages())
                            <a href="{{ $muzakis->nextPageUrl() }}" class="inline-flex items-center justify-center h-7 w-7 border border-gray-300 bg-white hover:bg-gray-50 rounded text-gray-700 font-bold" title="Halaman Berikutnya">&raquo;</a>
                        @else
                            <span class="inline-flex items-center justify-center h-7 w-7 border border-gray-200 bg-gray-50 rounded text-gray-300 font-bold">&raquo;</span>
                        @endif
                    </div>
                </div>
            </form>

            {{-- Tabel Data Muzaki --}}
            @php
                $sortHeader = function (string $column, string $label) use ($sort, $direction) {
                    $active = $sort === $column;
                    $nextDir = $active && $direction === 'asc' ? 'desc' : 'asc';
                    $icon = ! $active ? 'ti-arrows-sort'
                        : ($direction === 'asc' ? 'ti-chevron-up' : 'ti-chevron-down');
                    $title = $active
                        ? 'Diurutkan '.($direction === 'asc' ? 'menaik' : 'menurun').' — klik untuk '.($nextDir === 'asc' ? 'menaik' : 'menurun')
                        : 'Klik untuk mengurutkan '.$label;
                    $url = route('muzakis.index', array_merge(request()->query(), [
                        'sort' => $column,
                        'dir' => $nextDir,
                        'page' => null,
                    ]));

                    return '<a href="'.e($url).'" title="'.e($title).'" '
                        .'class="inline-flex items-center gap-1 hover:text-emerald-700 '.($active ? 'text-emerald-700' : '').'">'
                        .e($label)
                        .' <i class="ti '.$icon.' text-[10px] '.($active ? 'text-emerald-700' : 'text-slate-400').'"></i>'
                        .'</a>';
                };
            @endphp
            <div class="overflow-x-auto border border-slate-200 rounded-xl">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-700 font-bold tracking-wider">
                        <tr>
                            <th class="w-10 px-3 py-2.5 text-center border-r border-gray-200">NO</th>
                            <th class="px-4 py-2.5 text-left border-r border-gray-200">{!! $sortHeader('nama', 'NAMA MUZAKI') !!}</th>
                            <th class="px-4 py-2.5 text-left border-r border-gray-200">NPWZ / NO. REGISTRASI</th>
                            <th class="px-4 py-2.5 text-left border-r border-gray-200">KONTAK &amp; IDENTITAS</th>
                            <th class="px-4 py-2.5 text-left border-r border-gray-200">{!! $sortHeader('total_zis', 'TOTAL ZIS APPROVED') !!}</th>
                            <th class="px-4 py-2.5 text-center border-r border-gray-200">{!! $sortHeader('is_active', 'STATUS') !!}</th>
                            <th class="px-4 py-2.5 text-center border-r border-gray-200">{!! $sortHeader('created_at', 'TGL REGISTRASI') !!}</th>
                            <th class="w-28 px-4 py-2.5 text-center">AKSI</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse ($muzakis as $muzaki)
                            <tr class="hover:bg-emerald-50/40 transition-colors">
                                <td class="px-3 py-2.5 text-center font-medium text-gray-600 border-r border-gray-100">
                                    {{ ($muzakis->currentPage() - 1) * $muzakis->perPage() + $loop->iteration }}
                                </td>
                                <td class="px-4 py-2.5 border-r border-gray-100">
                                    <a href="{{ route('muzakis.show', $muzaki) }}"
                                       class="text-emerald-700 hover:text-emerald-800 hover:underline font-semibold"
                                       title="Lihat detail & profil">
                                        {{ $muzaki->nama }}
                                    </a>
                                    @if($muzaki->lembaga_instansi)
                                        <span class="mt-0.5 block text-[10px] text-gray-400">{{ $muzaki->lembaga_instansi }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-2.5 font-mono text-gray-700 border-r border-gray-100">
                                    <span class="font-semibold">{{ $muzaki->npwz ?? '—' }}</span>
                                    <span class="mt-0.5 block text-[10px] text-gray-400 font-sans">
                                        {{ $muzaki->no_registrasi ?? ('R3571300' . str_pad($muzaki->id, 6, '0', STR_PAD_LEFT)) }}
                                    </span>
                                </td>
                                <td class="px-4 py-2.5 text-gray-600 border-r border-gray-100">
                                    <span class="block text-[11px]">
                                        <i class="ti ti-phone"></i> {{ $muzaki->no_hp ?: '—' }}
                                        @if($muzaki->nik)
                                            &middot; NIK {{ $muzaki->nik }}
                                        @endif
                                    </span>
                                    <span class="block text-[10px] text-gray-400 truncate max-w-[240px]" title="{{ $muzaki->email }}">
                                        {{ $muzaki->email ?: 'Email belum diisi' }}
                                    </span>
                                </td>
                                <td class="px-4 py-2.5 text-right font-semibold text-emerald-700 border-r border-gray-100 whitespace-nowrap">
                                    Rp {{ number_format((float) ($muzaki->total_zis ?? 0), 0, ',', '.') }}
                                </td>
                                <td class="px-4 py-2.5 text-center border-r border-gray-100">
                                    @if($muzaki->is_active)
                                        <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2 py-1 text-[10px] font-semibold text-emerald-700">
                                            <i class="ti ti-circle-check"></i> Aktif
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 rounded-full bg-red-50 px-2 py-1 text-[10px] font-semibold text-red-700">
                                            <i class="ti ti-circle-x"></i> Nonaktif
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-2.5 text-center text-gray-600 border-r border-gray-100 whitespace-nowrap">
                                    {{ optional($muzaki->created_at)->format('d/m/Y') }}
                                </td>
                                <td class="px-4 py-2.5 text-center whitespace-nowrap">
                                    @can('create', \App\Models\Donasi::class)
                                        <a href="{{ route('donasis.create', ['muzaki_id' => $muzaki->id]) }}"
                                            class="inline-block px-3 py-1.5 bg-emerald-700 hover:bg-emerald-800 text-white text-[11px] font-semibold rounded-lg shadow-sm transition-colors"
                                            title="Catat pembayaran ZIS atas nama muzaki ini">
                                            Catat ZIS
                                        </a>
                                    @else
                                        <a href="{{ route('muzakis.show', $muzaki) }}" class="text-[11px] font-semibold text-emerald-700 hover:underline">Detail</a>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-6 py-8 text-center text-gray-400 italic">
                                    Tidak ada data muzaki pada filter ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Pagination footer --}}
            <div class="mt-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 text-xs text-gray-500">
                <div>
                    Menampilkan {{ $muzakis->firstItem() ?? 0 }} - {{ $muzakis->lastItem() ?? 0 }} dari {{ $muzakis->total() }} data
                </div>
                <div>
                    {{ $muzakis->links() }}
                </div>
            </div>
        </div>
    </div>

    <script>
        function instansiPicker(list, current) {
            return {
                open: false,
                list: list || [],
                selected: current || '',
                search: current || '',
                get filtered() {
                    const q = this.search.toLowerCase().trim();
                    if (!q || q === (this.selected || '').toLowerCase()) {
                        return this.list;
                    }
                    return this.list.filter(i => i.toLowerCase().includes(q));
                },
                pilih(item) {
                    this.selected = item;
                    this.search = item;
                    this.open = false;
                    this.$el.closest('form').submit();
                },
                enterPressed() {
                    const q = this.search.toLowerCase().trim();
                    if (q !== '' && q !== (this.selected || '').toLowerCase() && this.filtered.length > 0) {
                        this.pilih(this.filtered[0]);
                    } else {
                        this.$el.closest('form').submit();
                    }
                },
            };
        }

        function handleAction(val) {
            if (val === 'import_excel') {
                window.location.href = "{{ route('muzakis.import') }}";
            } else if (val === 'import') {
                window.location.href = "{{ route('muzakis.migrate') }}";
            }
        }
    </script>
</x-app-layout>
