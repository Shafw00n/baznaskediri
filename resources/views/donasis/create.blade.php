<x-app-layout>
    <x-slot name="title">
        {{ __('Tambah Donasi') }}
    </x-slot>

    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="p-6">
            <form method="POST" action="{{ route('donasis.store') }}" enctype="multipart/form-data" x-data="donasiForm()">
                @csrf

                @php
                    $muzakiOptions = $muzakis->map(fn ($m) => [
                        'id' => (string) $m->id,
                        'label' => $m->nama.' ('.($m->npwz ?? 'Tanpa NPWZ').')',
                    ])->values()->all();
                    $selectedMuzaki = (string) old('muzaki_id', request('muzaki_id', ''));
                @endphp

                <div x-data="muzakiPicker(@js($muzakiOptions), @js($selectedMuzaki))" @click.outside="open = false">
                    <x-input-label for="muzaki_search" :value="__('Muzaki')" />
                    <input type="hidden" name="muzaki_id" :value="selected">
                    <input id="muzaki_search" type="text" x-model="search" @focus="open = true; $event.target.select()"
                        @keydown.escape="open = false" placeholder="Ketik nama atau NPWZ muzaki…" autocomplete="off"
                        class="block mt-1 w-full border-gray-300 focus:border-emerald-500 focus:ring-emerald-500 rounded-md shadow-sm">
                    <div x-show="open" x-cloak class="relative z-30 mt-1 max-h-60 overflow-y-auto rounded-md border border-gray-200 bg-white shadow-lg">
                        <template x-for="item in filtered" :key="item.id">
                            <button type="button" @click="pilih(item)"
                                class="block w-full px-3 py-2 text-left text-sm hover:bg-emerald-50"
                                :class="item.id === selected ? 'bg-emerald-50 font-semibold text-emerald-700' : 'text-gray-700'"
                                x-text="item.label"></button>
                        </template>
                        <div x-show="filtered.length === 0" class="px-3 py-2 text-sm text-gray-400">Muzaki tidak ditemukan.</div>
                    </div>
                    <x-input-error :messages="$errors->get('muzaki_id')" class="mt-2" />
                </div>

                <div class="mt-4">
                    <x-input-label for="jumlah" :value="__('Jumlah (Rp)')" />
                    <x-text-input id="jumlah" class="block mt-1 w-full" type="number" name="jumlah" step="1000" :value="old('jumlah')" required />
                    <x-input-error :messages="$errors->get('jumlah')" class="mt-2" />
                </div>

                <div class="mt-4">
                    <x-input-label for="jenis_dana" :value="__('Tipe Transaksi (Jenis Dana)')" />
                    <select id="jenis_dana" name="jenis_dana" class="block mt-1 w-full border-gray-300 focus:border-emerald-500 focus:ring-emerald-500 rounded-md shadow-sm" required>
                        <option value="">Pilih Tipe Transaksi</option>
                        @foreach (\App\Enums\JenisDanaEnum::options() as $val => $lbl)
                            <option value="{{ $val }}" {{ old('jenis_dana', request('jenis_dana')) == $val ? 'selected' : '' }}>{{ $lbl }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('jenis_dana')" class="mt-2" />
                </div>

                <div class="mt-4">
                    <x-input-label for="tanggal" :value="__('Tanggal')" />
                    <x-text-input id="tanggal" class="block mt-1 w-full" type="date" name="tanggal" :value="old('tanggal', date('Y-m-d'))" required />
                    <x-input-error :messages="$errors->get('tanggal')" class="mt-2" />
                </div>

                <div class="mt-4">
                    <x-input-label for="metode" :value="__('Metode Pembayaran')" />
                    <select id="metode" name="metode" x-model="metode" class="block mt-1 w-full border-gray-300 focus:border-emerald-500 focus:ring-emerald-500 rounded-md shadow-sm">
                        <option value="transfer" {{ old('metode', 'transfer') === 'transfer' ? 'selected' : '' }}>Transfer Bank</option>
                        <option value="qris" {{ old('metode') === 'qris' ? 'selected' : '' }}>QRIS</option>
                        <option value="tunai" {{ old('metode') === 'tunai' ? 'selected' : '' }}>Tunai / Kas</option>
                    </select>
                    <p class="mt-1 text-[11px] text-slate-500">Untuk pembayaran online Midtrans, gunakan portal <strong>Muzaki UPZ → Bayar ZIS</strong>.</p>
                    <x-input-error :messages="$errors->get('metode')" class="mt-2" />
                </div>

                <div class="mt-4">
                    <x-input-label for="bukti_file" :value="__('Bukti Pembayaran')" />
                    <input id="bukti_file" class="block mt-1 w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100"
                        type="file" name="bukti_file" accept="image/jpeg,image/png,application/pdf" required>
                    <p class="mt-1 text-[11px] text-slate-500">Wajib untuk transfer/QRIS/tunai. JPG, PNG, atau PDF maks 2 MB.</p>
                    <x-input-error :messages="$errors->get('bukti_file')" class="mt-2" />
                </div>

                <div class="mt-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-800">
                    <i class="ti ti-info-circle mr-1"></i>
                    Donasi tersimpan sebagai <strong>pending</strong>. WA ucapan terima kasih hanya dikirim setelah donasi <strong>diverifikasi</strong>, lewat menu <strong>Kontrol WA</strong>.
                </div>

                <div class="flex items-center gap-4 mt-6">
                    <x-primary-button><svg class="h-4 w-4 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"/></svg>{{ __('Simpan') }}</x-primary-button>
                    <a href="{{ route('donasis.index') }}">
                        <x-secondary-button type="button">{{ __('Batal') }}</x-secondary-button>
                    </a>
                </div>
            </form>
        </div>
    </div>

    @push('scripts')
    <script>
        function muzakiPicker(options, current) {
            const initial = options.find((item) => item.id === String(current));

            return {
                open: false,
                list: options || [],
                selected: current || '',
                search: initial ? initial.label : '',
                get filtered() {
                    const q = this.search.toLowerCase().trim();
                    if (!q || q === (initial ? initial.label.toLowerCase() : '')) {
                        return this.list;
                    }
                    return this.list.filter((item) => item.label.toLowerCase().includes(q));
                },
                pilih(item) {
                    this.selected = item.id;
                    this.search = item.label;
                    this.open = false;
                },
            };
        }

        function donasiForm() {
            return {
                metode: '{{ old('metode', 'transfer') }}',
            };
        }
    </script>
    @endpush
</x-app-layout>
