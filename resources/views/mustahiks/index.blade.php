<x-app-layout>
    <x-slot name="title">
        {{ __('Daftar Mustahik') }}
    </x-slot>

    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        {{-- Header: Judul & Tombol Export / Registrasi --}}
        <div class="p-6 pb-4 border-b border-slate-100">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <h1 class="text-xl sm:text-2xl font-bold text-slate-900 font-display">
                    Daftar Mustahik
                </h1>
                <div class="flex flex-wrap items-center gap-2">
                    @if (Auth::user()?->hasPermission(\App\Enums\PermissionEnum::EXPORT_DATA))
                        <a href="{{ route('mustahiks.export', array_merge(request()->query(), ['format' => 'simba'])) }}"
                            class="inline-flex items-center px-3.5 py-2 border border-emerald-200 bg-emerald-50 hover:bg-emerald-100 text-emerald-800 text-xs font-semibold rounded-xl transition-colors">
                            Export SIMBA (.xlsx)
                        </a>
                        <a href="{{ route('mustahiks.export', array_merge(request()->query(), ['format' => 'xlsx_lengkap'])) }}"
                            class="inline-flex items-center px-3.5 py-2 border border-teal-200 bg-teal-50 hover:bg-teal-100 text-teal-800 text-xs font-semibold rounded-xl transition-colors"
                            title="Format 22 kolom lengkap termasuk NRM, Wilayah terpisah, Asnaf & Desil">
                            Excel Lengkap
                        </a>
                    @endif
                    @can('create', \App\Models\Mustahik::class)
                        <a href="{{ route('mustahiks.migrate') }}"
                            class="inline-flex items-center px-3.5 py-2 border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold rounded-xl shadow-sm transition-colors">
                            Import Excel
                        </a>
                        <a href="{{ route('mustahiks.create') }}"
                            class="inline-flex items-center px-4 py-2 bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-semibold rounded-xl shadow-sm transition-colors">
                            + Registrasi
                        </a>
                    @endcan
                </div>
            </div>
        </div>

        <div class="p-6 pt-4">
            {{-- Tabs: filter kategori asnaf --}}
            @php
                $tab = $activeTab;
                $tabs = ['semua' => 'Semua', 'fakir' => 'Fakir', 'miskin' => 'Miskin', 'lainnya' => 'Lainnya'];
            @endphp
            <div class="flex border-b border-gray-300 mb-4">
                @foreach ($tabs as $value => $label)
                    <a href="{{ route('mustahiks.index', array_merge(request()->query(), ['tab' => $value])) }}"
                        class="px-8 py-2.5 text-xs border-t border-l border-r rounded-t-md transition-colors {{ $loop->first ? '' : 'ml-1' }} {{ $tab === $value ? 'bg-white text-gray-900 border-gray-300 -mb-px font-bold shadow-[0_-2px_4px_rgba(0,0,0,0.02)]' : 'bg-gray-100 text-gray-500 hover:text-gray-700 hover:bg-gray-50 border-transparent font-medium' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>

            {{-- Filter & Action Bar --}}
            <form method="GET" action="{{ route('mustahiks.index') }}" class="mb-4" x-data="{
                wilayahMap: {{ Js::from($wilayahData) }},
                selectedKecamatan: '{{ request('kecamatan', '') }}',
                selectedKelurahan: '{{ request('kelurahan', '') }}',
                get availableKelurahans() {
                    if (this.selectedKecamatan && this.wilayahMap[this.selectedKecamatan]) {
                        return Object.keys(this.wilayahMap[this.selectedKecamatan]);
                    }
                    let all = [];
                    for (let kec in this.wilayahMap) {
                        all = all.concat(Object.keys(this.wilayahMap[kec]));
                    }
                    return all.sort();
                },
                onKecChange() {
                    if (this.selectedKecamatan && this.selectedKelurahan) {
                        const valid = Object.keys(this.wilayahMap[this.selectedKecamatan] || {});
                        if (!valid.includes(this.selectedKelurahan)) {
                            this.selectedKelurahan = '';
                        }
                    }
                },
                onKelChange() {
                    if (this.selectedKelurahan) {
                        for (let k in this.wilayahMap) {
                            if (this.wilayahMap[k][this.selectedKelurahan]) {
                                this.selectedKecamatan = k;
                                break;
                            }
                        }
                    }
                }
            }">
                <input type="hidden" name="tab" value="{{ $tab }}">
                <div class="grid grid-cols-1 sm:grid-cols-12 gap-2 mb-2 items-center">
                    {{-- Filter Kecamatan --}}
                    <div class="sm:col-span-3">
                        <select name="kecamatan" x-model="selectedKecamatan" @change="onKecChange()"
                            class="w-full text-xs rounded-xl border-slate-300 bg-white py-1.5 px-2.5 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 text-slate-700 shadow-sm">
                            <option value="">-- Kecamatan --</option>
                            @foreach ($kecamatanList as $kec)
                                <option value="{{ $kec }}" @selected(request('kecamatan') === $kec)>{{ $kec }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Filter Kelurahan --}}
                    <div class="sm:col-span-3">
                        <select name="kelurahan" x-model="selectedKelurahan" @change="onKelChange()"
                            class="w-full text-xs rounded-xl border-slate-300 bg-white py-1.5 px-2.5 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 text-slate-700 shadow-sm">
                            <option value="">-- Kelurahan (46 Kota Kediri) --</option>
                            <template x-for="kel in availableKelurahans" :key="kel">
                                <option :value="kel" x-text="kel" :selected="selectedKelurahan === kel"></option>
                            </template>
                        </select>
                    </div>

                    {{-- Input Keyword --}}
                    <div class="sm:col-span-4">
                        <input type="text" name="keyword" value="{{ request('keyword', request('search')) }}"
                            placeholder="Cari nama, NIK, NRM..."
                            class="w-full text-xs rounded-xl border-slate-300 py-1.5 px-3 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 placeholder-slate-400 text-slate-800 shadow-sm">
                    </div>

                    {{-- Tombol Filter --}}
                    <div class="sm:col-span-2 flex items-center gap-1.5">
                        <button type="submit"
                            class="flex-1 py-1.5 bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-semibold rounded-xl shadow-sm transition-colors text-center">
                            Filter
                        </button>
                        @if(request('kecamatan') || request('kelurahan') || request('keyword'))
                            <a href="{{ route('mustahiks.index', ['tab' => $tab]) }}" title="Reset Filter"
                                class="px-2.5 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-xl transition-colors">
                                Reset
                            </a>
                        @endif
                    </div>
                </div>

                @if(request('kecamatan') || request('kelurahan') || request('keyword'))
                    <div class="flex items-center gap-2 text-xs text-gray-600 mb-2">
                        <span class="font-semibold text-gray-700">Filter Aktif:</span>
                        @if(request('kecamatan'))
                            <span class="bg-emerald-50 text-emerald-800 border border-emerald-200 px-2 py-0.5 rounded text-[11px] font-medium">{{ request('kecamatan') }}</span>
                        @endif
                        @if(request('kelurahan'))
                            <span class="bg-blue-50 text-blue-800 border border-blue-200 px-2 py-0.5 rounded text-[11px] font-medium">{{ request('kelurahan') }}</span>
                        @endif
                        @if(request('keyword'))
                            <span class="bg-gray-100 text-gray-800 border border-gray-200 px-2 py-0.5 rounded text-[11px] font-medium">"{{ request('keyword') }}"</span>
                        @endif
                    </div>
                @endif
            </form>

            {{-- Tabel SIMBA Data Mustahik --}}
            <div class="overflow-x-auto border border-slate-200 rounded-xl">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="bg-slate-50 border-b border-slate-200 text-slate-700 font-bold tracking-wider">
                        <tr>
                            <th class="w-12 px-3 py-2.5 text-center border-r border-gray-200">NO</th>
                            <th class="px-4 py-2.5 text-left border-r border-gray-200">NRM / NIK</th>
                            <th class="px-4 py-2.5 text-left border-r border-gray-200">TGL REGISTRASI</th>
                            <th class="px-4 py-2.5 text-left border-r border-gray-200">NAMA MUSTAHIK</th>
                            <th class="px-4 py-2.5 text-left border-r border-gray-200">WILAYAH (KELURAHAN/KEC)</th>
                            <th class="w-48 px-4 py-2.5 text-center">TRANSAKSI</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse ($mustahiks as $mustahik)
                            <tr class="hover:bg-emerald-50/40 transition-colors">
                                <td class="px-3 py-2.5 text-center font-medium text-gray-600 border-r border-gray-100">
                                    {{ ($mustahiks->currentPage() - 1) * $mustahiks->perPage() + $loop->iteration }}
                                </td>
                                <td class="px-4 py-2.5 border-r border-gray-100">
                                    <div class="font-mono text-gray-900 font-bold">{{ $mustahik->nrm ?? '-' }}</div>
                                    <div class="font-mono text-[11px] text-gray-500">{{ $mustahik->nik ?? '-' }}</div>
                                </td>
                                <td class="px-4 py-2.5 text-gray-600 border-r border-gray-100">
                                    {{ \Carbon\Carbon::parse($mustahik->created_at)->format('d/m/Y') }}
                                </td>
                                <td class="px-4 py-2.5 border-r border-gray-100">
                                    <a href="{{ route('mustahiks.show', $mustahik) }}"
                                       class="text-emerald-700 hover:text-emerald-800 hover:underline font-semibold"
                                       title="Klik untuk melihat detail & profil">
                                        {{ $mustahik->nama }}
                                    </a>
                                    <div class="text-[11px] text-gray-500">
                                        <span class="inline-block bg-gray-100 text-gray-700 px-1.5 py-0.2 rounded text-[10px] uppercase font-semibold">{{ $mustahik->kategori?->value ?? '-' }}</span>
                                        @if($mustahik->desil)
                                            <span class="text-gray-400">| Desil {{ $mustahik->desil }}</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-2.5 border-r border-gray-100">
                                    <div class="font-semibold text-gray-900 flex items-center gap-1">
                                        <svg class="w-3.5 h-3.5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/></svg>
                                        {{ $mustahik->kelurahan ?? '-' }}
                                    </div>
                                    <div class="text-[11px] text-gray-500 ml-4.5">
                                        {{ $mustahik->kecamatan ?? 'Kota Kediri' }}
                                        @if($mustahik->rt || $mustahik->rw)
                                            (RT {{ $mustahik->rt ?? '00' }}/RW {{ $mustahik->rw ?? '00' }})
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-2.5 text-center space-x-1.5 whitespace-nowrap">
                                    @can('create', \App\Models\Penyaluran::class)
                                        <a href="{{ route('penyalurans.create', ['mustahik_id' => $mustahik->id]) }}"
                                            class="inline-block px-2.5 py-1.5 bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-semibold rounded-lg shadow-sm transition-colors"
                                            title="Input Bantuan / Penyaluran Dana">
                                            Terima Dana
                                        </a>
                                        <a href="{{ route('penyalurans.create', ['mustahik_id' => $mustahik->id, 'sumber' => 'mpzis']) }}"
                                            class="inline-block px-2.5 py-1.5 bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold rounded-lg shadow-sm transition-colors"
                                            title="Transaksi MPZIS">
                                            MPZIS
                                        </a>
                                    @else
                                        <a href="{{ route('mustahiks.show', $mustahik) }}"
                                            class="text-xs font-semibold text-emerald-700 hover:underline">
                                            Detail
                                        </a>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-8 text-center text-gray-400 italic">
                                    Tidak ada data mustahik yang cocok dengan kriteria filter.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Pagination footer --}}
            <div class="mt-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 text-xs text-gray-500">
                <div>
                    Menampilkan {{ $mustahiks->firstItem() ?? 0 }} - {{ $mustahiks->lastItem() ?? 0 }} dari {{ $mustahiks->total() }} data
                </div>
                <div>
                    {{ $mustahiks->links() }}
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
