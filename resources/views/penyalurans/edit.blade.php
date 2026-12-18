<x-app-layout>
    <x-slot name="title">
        {{ __('Edit Penyaluran') }}
    </x-slot>

    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="p-6 text-gray-900">
            <div class="border-b border-gray-100 pb-4 mb-6">
                <h1 class="text-xl font-bold text-gray-900 font-display">Edit Penyaluran Dana Bantuan</h1>
                <p class="text-xs text-gray-500 mt-1">Perbarui data penerima manfaat mustahik atau rincian penyaluran bantuan.</p>
            </div>

            <form method="POST" action="{{ route('penyalurans.update', $penyaluran) }}" enctype="multipart/form-data" class="space-y-6">
                @csrf
                @method('PUT')

                @php
                    $initialMustahikId = old('mustahik_id', $penyaluran->mustahik_id);
                    $selectedMustahik = $mustahiks->firstWhere('id', (int) $initialMustahikId);
                    $initialKecamatan = old('filter_kecamatan', $selectedMustahik?->kecamatan ?? '');
                    $initialKelurahan = old('filter_kelurahan', $selectedMustahik?->kelurahan ?? '');

                    $mustahikPayload = $mustahiks->map(fn($m) => [
                        'id' => $m->id,
                        'nama' => $m->nama,
                        'nrm' => $m->nrm ?? '-',
                        'nik' => $m->nik ?? '-',
                        'kecamatan' => $m->kecamatan ?? '',
                        'kelurahan' => $m->kelurahan ?? '',
                        'rt' => $m->rt ?? '',
                        'rw' => $m->rw ?? '',
                        'alamat' => $m->alamat ?? '',
                        'alamat_lengkap' => $m->alamat_lengkap ?? ($m->alamat ?: '-'),
                        'kategori' => $m->kategori?->value ?? '',
                        'kategori_label' => $m->kategori?->label() ?? ucfirst($m->kategori?->value ?? '-'),
                        'desil' => $m->desil ? 'Desil ' . $m->desil : '-',
                        'no_hp' => $m->no_hp ?? '-',
                    ])->values();
                @endphp

                {{-- Filter & Pemilihan Mustahik --}}
                <div x-data="mustahikFilterPicker({
                    mustahiks: {{ Js::from($mustahikPayload) }},
                    wilayah: {{ Js::from($wilayahData) }},
                    initialKecamatan: '{{ $initialKecamatan }}',
                    initialKelurahan: '{{ $initialKelurahan }}',
                    selectedId: '{{ $initialMustahikId }}'
                })" class="p-5 bg-gradient-to-br from-emerald-50/70 to-blue-50/50 rounded-2xl border border-emerald-100 shadow-sm space-y-4">
                    <div class="flex items-center justify-between border-b border-emerald-200/60 pb-3">
                        <div class="flex items-center gap-2">
                            <span class="w-8 h-8 rounded-lg bg-emerald-600 text-white flex items-center justify-center font-bold text-sm shadow-sm">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            </span>
                            <div>
                                <h3 class="font-bold text-sm text-gray-900">Mustahik Penerima</h3>
                                <p class="text-xs text-gray-500">Filter berdasarkan Kecamatan dan Kelurahan di Kota Kediri</p>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Filter Kecamatan</label>
                            <select x-model="selectedKecamatan" @change="onKecamatanChange()" class="w-full text-xs rounded-lg border-gray-300 bg-white py-2 px-3 focus:border-emerald-500 focus:ring-emerald-500 shadow-sm">
                                <option value="">-- Semua Kecamatan --</option>
                                @foreach ($kecamatanList as $kec)
                                    <option value="{{ $kec }}">{{ $kec }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Filter Kelurahan</label>
                            <select x-model="selectedKelurahan" @change="onKelurahanChange()" class="w-full text-xs rounded-lg border-gray-300 bg-white py-2 px-3 focus:border-emerald-500 focus:ring-emerald-500 shadow-sm">
                                <option value="">-- Semua Kelurahan --</option>
                                <template x-for="kel in availableKelurahans" :key="kel">
                                    <option :value="kel" x-text="kel"></option>
                                </template>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Cari Mustahik</label>
                            <div class="relative">
                                <input type="text" x-model="searchKeyword" placeholder="Nama / NIK / NRM..." class="w-full text-xs rounded-lg border-gray-300 bg-white py-2 pl-3 pr-8 focus:border-emerald-500 focus:ring-emerald-500 shadow-sm">
                                <span x-show="searchKeyword" @click="searchKeyword = ''" class="absolute right-2 top-2 text-gray-400 hover:text-gray-600 cursor-pointer text-xs font-bold">×</span>
                            </div>
                        </div>
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label for="mustahik_id" class="text-xs font-bold text-gray-900 flex items-center gap-1">
                                Mustahik Terpilih <span class="text-red-500">*</span>
                            </label>
                            <span class="text-[11px] text-gray-500" x-text="'Tersedia: ' + filteredMustahiks.length + ' mustahik'"></span>
                        </div>

                        <select id="mustahik_id" name="mustahik_id" x-model="selectedId" @change="onMustahikChange()" required
                            class="w-full text-sm rounded-lg border-gray-300 focus:border-emerald-500 focus:ring-emerald-500 shadow-sm bg-white">
                            <option value="">-- Pilih Mustahik --</option>
                            <template x-for="m in filteredMustahiks" :key="m.id">
                                <option :value="m.id" x-text="m.nama + ' (' + (m.kelurahan || 'Tanpa Kelurahan') + ' - ' + m.nrm + ')'"></option>
                            </template>
                        </select>
                        <x-input-error :messages="$errors->get('mustahik_id')" class="mt-1" />
                    </div>

                    <div x-show="selectedMustahikDetail" x-cloak class="mt-3 p-4 bg-white rounded-xl border border-emerald-200 shadow-sm text-xs space-y-2">
                        <div class="flex items-start justify-between">
                            <div>
                                <h4 class="font-bold text-sm text-gray-900" x-text="selectedMustahikDetail?.nama"></h4>
                                <div class="flex items-center gap-2 mt-1 text-gray-500">
                                    <span class="font-mono bg-gray-100 px-2 py-0.5 rounded text-[11px]" x-text="'NRM: ' + selectedMustahikDetail?.nrm"></span>
                                    <span class="font-mono bg-gray-100 px-2 py-0.5 rounded text-[11px]" x-text="'NIK: ' + selectedMustahikDetail?.nik"></span>
                                </div>
                            </div>
                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800 uppercase"
                                x-text="selectedMustahikDetail?.kategori_label"></span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 pt-2 border-t border-gray-100 text-gray-600">
                            <div>
                                <span class="text-gray-400 block text-[11px]">Wilayah:</span>
                                <span class="font-semibold text-gray-800" x-text="(selectedMustahikDetail?.kelurahan || '-') + ', ' + (selectedMustahikDetail?.kecamatan || '-')"></span>
                            </div>
                            <div>
                                <span class="text-gray-400 block text-[11px]">Alamat Lengkap:</span>
                                <span class="text-gray-800" x-text="selectedMustahikDetail?.alamat_lengkap"></span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                    <div>
                        <x-input-label for="kategori_program" :value="__('Program BAZNAS')" />
                        <select id="kategori_program" name="kategori_program" class="border-gray-300 focus:border-emerald-500 focus:ring-emerald-500 rounded-md shadow-sm w-full" required>
                            <option value="">-- Pilih Program --</option>
                            @foreach ($programs as $program)
                                <option value="{{ $program->nama }}" {{ old('kategori_program', $penyaluran->kategori_program ?? $penyaluran->program?->nama) == $program->nama ? 'selected' : '' }}>{{ $program->nama }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('kategori_program')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="jenis_bantuan" :value="__('Jenis Bantuan')" />
                        <x-text-input id="jenis_bantuan" name="jenis_bantuan" type="text" class="w-full" :value="old('jenis_bantuan', $penyaluran->jenis_bantuan)" required />
                        <x-input-error :messages="$errors->get('jenis_bantuan')" class="mt-2" />
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                    <div>
                        <x-input-label for="jumlah" :value="__('Nominal Penyaluran (Rp)')" />
                        <x-text-input id="jumlah" name="jumlah" type="number" step="1000" min="1000" class="w-full font-bold text-gray-900" :value="old('jumlah', $penyaluran->jumlah)" required />
                        <x-input-error :messages="$errors->get('jumlah')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="tanggal" :value="__('Tanggal Penyaluran')" />
                        <x-text-input id="tanggal" name="tanggal" type="date" class="w-full" :value="old('tanggal', $penyaluran->tanggal?->format('Y-m-d'))" required />
                        <x-input-error :messages="$errors->get('tanggal')" class="mt-2" />
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                    <div>
                        <x-input-label for="sumber_dana" :value="__('Sumber Dana')" />
                        <select id="sumber_dana" name="sumber_dana" class="border-gray-300 focus:border-emerald-500 focus:ring-emerald-500 rounded-md shadow-sm w-full" required>
                            <option value="zakat" {{ old('sumber_dana', $penyaluran->sumber_dana) == 'zakat' ? 'selected' : '' }}>Zakat</option>
                            <option value="ist" {{ old('sumber_dana', $penyaluran->sumber_dana) == 'ist' ? 'selected' : '' }}>Infak Sedekah Terikat (IST)</option>
                            <option value="istt" {{ old('sumber_dana', $penyaluran->sumber_dana) == 'istt' ? 'selected' : '' }}>Infak Sedekah Tidak Terikat (ISTT)</option>
                            <option value="infaq" {{ old('sumber_dana', $penyaluran->sumber_dana) == 'infaq' ? 'selected' : '' }}>Infaq</option>
                            <option value="sedekah" {{ old('sumber_dana', $penyaluran->sumber_dana) == 'sedekah' ? 'selected' : '' }}>Sedekah</option>
                            <option value="lainnya" {{ old('sumber_dana', $penyaluran->sumber_dana) == 'lainnya' ? 'selected' : '' }}>Lainnya</option>
                        </select>
                        <x-input-error :messages="$errors->get('sumber_dana')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="asnaf" :value="__('Asnaf')" />
                        <select id="asnaf" name="asnaf" class="border-gray-300 focus:border-emerald-500 focus:ring-emerald-500 rounded-md shadow-sm w-full" required>
                            @foreach (['fakir', 'miskin', 'riqab', 'muallaf', 'gharim', 'ibnu_sabil', 'fisabilillah'] as $asnaf)
                                <option value="{{ $asnaf }}" {{ old('asnaf', $penyaluran->asnaf) == $asnaf ? 'selected' : '' }}>{{ ucfirst(str_replace('_', ' ', $asnaf)) }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('asnaf')" class="mt-2" />
                    </div>
                </div>

                <div>
                    <x-input-label for="keterangan" :value="__('Keterangan / Catatan')" />
                    <textarea id="keterangan" name="keterangan" rows="3" class="block w-full border-gray-300 focus:border-emerald-500 focus:ring-emerald-500 rounded-md shadow-sm">{{ old('keterangan', $penyaluran->keterangan) }}</textarea>
                    <x-input-error :messages="$errors->get('keterangan')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="bukti_file" :value="__('Bukti File (kosongkan jika tidak diubah)')" />
                    @if ($penyaluran->bukti_file)
                        <div class="mb-2">
                            <a href="{{ \Illuminate\Support\Facades\URL::temporarySignedRoute('file.download', now()->addMinutes(60), ['path' => $penyaluran->bukti_file]) }}" target="_blank" class="text-emerald-600 hover:text-emerald-900 underline text-xs font-semibold">Lihat bukti saat ini</a>
                        </div>
                    @endif
                    <input id="bukti_file" name="bukti_file" type="file" accept=".jpg,.jpeg,.png,.pdf" class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100" />
                    <x-input-error :messages="$errors->get('bukti_file')" class="mt-2" />
                </div>

                <div class="flex items-center gap-4 pt-4 border-t border-gray-100">
                    <x-primary-button>
                        <svg class="h-4 w-4 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"/></svg>
                        {{ __('Simpan Perubahan') }}
                    </x-primary-button>
                    <a href="{{ route('penyalurans.index') }}">
                        <x-secondary-button type="button">{{ __('Batal') }}</x-secondary-button>
                    </a>
                </div>
            </form>
        </div>
    </div>

    <script>
        function mustahikFilterPicker(config) {
            return {
                allMustahiks: config.mustahiks || [],
                wilayahMap: config.wilayah || {},
                selectedKecamatan: config.initialKecamatan || '',
                selectedKelurahan: config.initialKelurahan || '',
                searchKeyword: '',
                selectedId: config.selectedId || '',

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

                get filteredMustahiks() {
                    let list = this.allMustahiks;

                    if (this.selectedKecamatan) {
                        list = list.filter(m => m.kecamatan === this.selectedKecamatan);
                    }

                    if (this.selectedKelurahan) {
                        list = list.filter(m => m.kelurahan === this.selectedKelurahan);
                    }

                    if (this.searchKeyword.trim() !== '') {
                        const q = this.searchKeyword.toLowerCase().trim();
                        list = list.filter(m =>
                            (m.nama && m.nama.toLowerCase().includes(q)) ||
                            (m.nik && m.nik.includes(q)) ||
                            (m.nrm && m.nrm.toLowerCase().includes(q)) ||
                            (m.alamat && m.alamat.toLowerCase().includes(q))
                        );
                    }

                    return list;
                },

                get selectedMustahikDetail() {
                    if (!this.selectedId) return null;
                    return this.allMustahiks.find(m => String(m.id) === String(this.selectedId)) || null;
                },

                init() {
                    if (this.selectedId) {
                        const m = this.allMustahiks.find(x => String(x.id) === String(this.selectedId));
                        if (m) {
                            if (m.kecamatan && !this.selectedKecamatan) this.selectedKecamatan = m.kecamatan;
                            if (m.kelurahan && !this.selectedKelurahan) this.selectedKelurahan = m.kelurahan;
                        }
                    }
                },

                onKecamatanChange() {
                    if (this.selectedKecamatan && this.selectedKelurahan) {
                        const validKels = Object.keys(this.wilayahMap[this.selectedKecamatan] || {});
                        if (!validKels.includes(this.selectedKelurahan)) {
                            this.selectedKelurahan = '';
                        }
                    }
                },

                onKelurahanChange() {
                    if (this.selectedKelurahan) {
                        for (let kec in this.wilayahMap) {
                            if (this.wilayahMap[kec][this.selectedKelurahan]) {
                                this.selectedKecamatan = kec;
                                break;
                            }
                        }
                    }
                },

                onMustahikChange() {
                    if (this.selectedId) {
                        const m = this.allMustahiks.find(x => String(x.id) === String(this.selectedId));
                        if (m) {
                            if (m.kecamatan) this.selectedKecamatan = m.kecamatan;
                            if (m.kelurahan) this.selectedKelurahan = m.kelurahan;
                        }
                    }
                }
            };
        }
    </script>
</x-app-layout>
