<x-app-layout>
    <x-slot name="title">
        {{ __('Edit Mustahik') }}
    </x-slot>

    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="p-6 text-gray-900">
            <div class="border-b border-gray-100 pb-4 mb-6">
                <h1 class="text-xl font-bold text-gray-900 font-display">Edit Data Mustahik</h1>
                <p class="text-xs text-gray-500 mt-1">Perbarui data identitas, demografi, dan wilayah domisili kelurahan Kota Kediri.</p>
            </div>

            <form method="POST" action="{{ route('mustahiks.update', $mustahik) }}" class="space-y-6">
                @csrf
                @method('PUT')

                {{-- ── 1. Data Identitas ──────────────────────────────────────── --}}
                <div class="bg-gray-50 p-4 rounded-xl border border-gray-200 space-y-4">
                    <h3 class="text-xs font-bold text-gray-700 uppercase tracking-wider flex items-center gap-1.5">
                        <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                        Identitas Diri
                    </h3>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <x-input-label for="nama" :value="__('Nama Lengkap (Sesuai KTP)')" />
                            <x-text-input id="nama" class="block mt-1 w-full" type="text" name="nama" :value="old('nama', $mustahik->nama)" required autofocus />
                            <x-input-error :messages="$errors->get('nama')" class="mt-1" />
                        </div>

                        <div>
                            <x-input-label for="nik" :value="__('NIK (16 Digit)')" />
                            <x-text-input id="nik" class="block mt-1 w-full" type="text" name="nik" :value="old('nik', $mustahik->nik)" inputmode="numeric" maxlength="16" />
                            <x-input-error :messages="$errors->get('nik')" class="mt-1" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <x-input-label for="jenis_kelamin" :value="__('Jenis Kelamin')" />
                            <select id="jenis_kelamin" name="jenis_kelamin" class="border-gray-300 focus:border-emerald-500 focus:ring-emerald-500 rounded-md shadow-sm w-full mt-1 text-sm bg-white">
                                <option value="">-- Pilih Jenis Kelamin --</option>
                                <option value="LAKI-LAKI" @selected(old('jenis_kelamin', $mustahik->jenis_kelamin) === 'LAKI-LAKI' || old('jenis_kelamin', $mustahik->jenis_kelamin) === 'L')>Laki-laki</option>
                                <option value="PEREMPUAN" @selected(old('jenis_kelamin', $mustahik->jenis_kelamin) === 'PEREMPUAN' || old('jenis_kelamin', $mustahik->jenis_kelamin) === 'P')>Perempuan</option>
                            </select>
                            <x-input-error :messages="$errors->get('jenis_kelamin')" class="mt-1" />
                        </div>

                        <div>
                            <x-input-label for="tempat_lahir" :value="__('Tempat Lahir')" />
                            <x-text-input id="tempat_lahir" class="block mt-1 w-full" type="text" name="tempat_lahir" :value="old('tempat_lahir', $mustahik->tempat_lahir)" />
                            <x-input-error :messages="$errors->get('tempat_lahir')" class="mt-1" />
                        </div>

                        <div>
                            <x-input-label for="tanggal_lahir" :value="__('Tanggal Lahir')" />
                            <x-text-input id="tanggal_lahir" class="block mt-1 w-full" type="date" name="tanggal_lahir" :value="old('tanggal_lahir', $mustahik->tanggal_lahir?->format('Y-m-d'))" />
                            <x-input-error :messages="$errors->get('tanggal_lahir')" class="mt-1" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <x-input-label for="pekerjaan" :value="__('Pekerjaan')" />
                            <x-text-input id="pekerjaan" class="block mt-1 w-full" type="text" name="pekerjaan" :value="old('pekerjaan', $mustahik->pekerjaan)" />
                            <x-input-error :messages="$errors->get('pekerjaan')" class="mt-1" />
                        </div>

                        <div>
                            <x-input-label for="penanggung_jawab" :value="__('Penanggung Jawab / Ahli Waris')" />
                            <x-text-input id="penanggung_jawab" class="block mt-1 w-full" type="text" name="penanggung_jawab" :value="old('penanggung_jawab', $mustahik->penanggung_jawab)" />
                            <x-input-error :messages="$errors->get('penanggung_jawab')" class="mt-1" />
                        </div>
                    </div>
                </div>

                {{-- ── 2. Wilayah Domisili Kota Kediri ────────────────────────── --}}
                <div x-data="wilayahKediriPicker({
                    wilayah: {{ Js::from($wilayahData) }},
                    initialKec: '{{ old('kecamatan', $mustahik->kecamatan ?? '') }}',
                    initialKel: '{{ old('kelurahan', $mustahik->kelurahan ?? '') }}',
                    initialKodePos: '{{ old('kode_pos', $mustahik->kode_pos ?? '') }}'
                })" class="bg-emerald-50/60 p-4 rounded-xl border border-emerald-200 space-y-4">
                    <h3 class="text-xs font-bold text-emerald-900 uppercase tracking-wider flex items-center gap-1.5">
                        <svg class="w-4 h-4 text-emerald-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        Wilayah Domisili Kota Kediri
                    </h3>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <x-input-label for="kecamatan" :value="__('Kecamatan')" />
                            <select id="kecamatan" name="kecamatan" x-model="selectedKecamatan" @change="onKecamatanChange()"
                                class="border-gray-300 focus:border-emerald-500 focus:ring-emerald-500 rounded-md shadow-sm w-full mt-1 text-sm bg-white">
                                <option value="">-- Pilih Kecamatan --</option>
                                @foreach ($kecamatanList as $kec)
                                    <option value="{{ $kec }}">{{ $kec }}</option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('kecamatan')" class="mt-1" />
                        </div>

                        <div>
                            <x-input-label for="kelurahan" :value="__('Kelurahan (46 Kelurahan)')" />
                            <select id="kelurahan" name="kelurahan" x-model="selectedKelurahan" @change="onKelurahanChange()"
                                class="border-gray-300 focus:border-emerald-500 focus:ring-emerald-500 rounded-md shadow-sm w-full mt-1 text-sm bg-white">
                                <option value="">-- Pilih Kelurahan --</option>
                                <template x-for="kel in availableKelurahans" :key="kel">
                                    <option :value="kel" x-text="kel"></option>
                                </template>
                            </select>
                            <x-input-error :messages="$errors->get('kelurahan')" class="mt-1" />
                        </div>

                        <div>
                            <x-input-label for="kode_pos" :value="__('Kode Pos')" />
                            <x-text-input id="kode_pos" class="block mt-1 w-full bg-white font-mono" type="text" name="kode_pos" x-model="kodePos" placeholder="641xx" />
                            <x-input-error :messages="$errors->get('kode_pos')" class="mt-1" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
                        <div class="sm:col-span-1">
                            <x-input-label for="rt" :value="__('RT')" />
                            <x-text-input id="rt" class="block mt-1 w-full" type="text" name="rt" :value="old('rt', $mustahik->rt)" placeholder="01" maxlength="5" />
                            <x-input-error :messages="$errors->get('rt')" class="mt-1" />
                        </div>

                        <div class="sm:col-span-1">
                            <x-input-label for="rw" :value="__('RW')" />
                            <x-text-input id="rw" class="block mt-1 w-full" type="text" name="rw" :value="old('rw', $mustahik->rw)" placeholder="02" maxlength="5" />
                            <x-input-error :messages="$errors->get('rw')" class="mt-1" />
                        </div>

                        <div class="sm:col-span-2">
                            <x-input-label for="alamat" :value="__('Alamat Jalan / Gang / No. Rumah')" />
                            <x-text-input id="alamat" class="block mt-1 w-full" type="text" name="alamat" :value="old('alamat', $mustahik->alamat)" />
                            <x-input-error :messages="$errors->get('alamat')" class="mt-1" />
                        </div>
                    </div>
                </div>

                {{-- ── 3. Kontak & Klasifikasi Asnaf ───────────────────────────── --}}
                <div class="bg-gray-50 p-4 rounded-xl border border-gray-200 space-y-4">
                    <h3 class="text-xs font-bold text-gray-700 uppercase tracking-wider flex items-center gap-1.5">
                        <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        Kontak & Klasifikasi Asnaf
                    </h3>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <x-input-label for="no_hp" :value="__('No. HP / WhatsApp')" />
                            <x-text-input id="no_hp" class="block mt-1 w-full" type="text" name="no_hp" :value="old('no_hp', $mustahik->no_hp)" maxlength="15" />
                            <x-input-error :messages="$errors->get('no_hp')" class="mt-1" />
                        </div>

                        <div>
                            <x-input-label for="email" :value="__('Email (opsional)')" />
                            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email', $mustahik->email)" />
                            <x-input-error :messages="$errors->get('email')" class="mt-1" />
                        </div>

                        <div>
                            <x-input-label for="kontak" :value="__('Kontak Alternatif / PIC')" />
                            <x-text-input id="kontak" class="block mt-1 w-full" type="text" name="kontak" :value="old('kontak', $mustahik->kontak)" />
                            <x-input-error :messages="$errors->get('kontak')" class="mt-1" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <x-input-label for="kategori" :value="__('Kategori Asnaf')" />
                            <select id="kategori" name="kategori" required
                                class="border-gray-300 focus:border-emerald-500 focus:ring-emerald-500 rounded-md shadow-sm w-full mt-1 text-sm bg-white">
                                @foreach (\App\Enums\KategoriMustahikEnum::options() as $value => $label)
                                    <option value="{{ $value }}" @selected(old('kategori', $mustahik->kategori?->value) === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('kategori')" class="mt-1" />
                        </div>

                        <div>
                            <x-input-label for="status" :value="__('Status Mustahik')" />
                            <select id="status" name="status" required
                                class="border-gray-300 focus:border-emerald-500 focus:ring-emerald-500 rounded-md shadow-sm w-full mt-1 text-sm bg-white">
                                @foreach (\App\Enums\StatusMustahikEnum::options() as $value => $label)
                                    <option value="{{ $value }}" @selected(old('status', $mustahik->status?->value) === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('status')" class="mt-1" />
                        </div>

                        <div>
                            <x-input-label for="desil" :value="__('Tingkat Desil (1-10)')" />
                            <x-text-input id="desil" class="block mt-1 w-full" type="number" min="1" max="10" name="desil" :value="old('desil', $mustahik->desil)" />
                            <x-input-error :messages="$errors->get('desil')" class="mt-1" />
                        </div>
                    </div>

                    <div>
                        <x-input-label for="keterangan" :value="__('Keterangan / Catatan')" />
                        <textarea id="keterangan" name="keterangan" rows="2"
                            class="border-gray-300 focus:border-emerald-500 focus:ring-emerald-500 rounded-md shadow-sm w-full mt-1 text-sm">{{ old('keterangan', $mustahik->keterangan) }}</textarea>
                        <x-input-error :messages="$errors->get('keterangan')" class="mt-1" />
                    </div>
                </div>

                <div class="flex items-center gap-3 pt-4 border-t border-gray-100">
                    <x-primary-button>
                        <svg class="h-4 w-4 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"/></svg>
                        {{ __('Simpan Perubahan') }}
                    </x-primary-button>
                    <a href="{{ route('mustahiks.index') }}">
                        <x-secondary-button type="button">{{ __('Batal') }}</x-secondary-button>
                    </a>
                </div>
            </form>
        </div>
    </div>

    <script>
        function wilayahKediriPicker(config) {
            return {
                wilayahMap: config.wilayah || {},
                selectedKecamatan: config.initialKec || '',
                selectedKelurahan: config.initialKel || '',
                kodePos: config.initialKodePos || '',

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

                onKecamatanChange() {
                    if (this.selectedKecamatan && this.selectedKelurahan) {
                        const validKels = Object.keys(this.wilayahMap[this.selectedKecamatan] || {});
                        if (!validKels.includes(this.selectedKelurahan)) {
                            this.selectedKelurahan = '';
                            this.kodePos = '';
                        }
                    }
                },

                onKelurahanChange() {
                    if (this.selectedKelurahan) {
                        for (let kec in this.wilayahMap) {
                            if (this.wilayahMap[kec][this.selectedKelurahan]) {
                                this.selectedKecamatan = kec;
                                this.kodePos = this.wilayahMap[kec][this.selectedKelurahan];
                                break;
                            }
                        }
                    }
                }
            };
        }
    </script>
</x-app-layout>
