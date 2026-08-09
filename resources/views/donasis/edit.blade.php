<x-app-layout>
    <x-slot name="title">
        {{ __('Edit Donasi') }}
    </x-slot>

    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="p-6">
            <form method="POST" action="{{ route('donasis.update', $donasi) }}" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                <div>
                    <x-input-label for="muzaki_id" :value="__('Muzaki')" />
                    <select id="muzaki_id" name="muzaki_id" class="block mt-1 w-full border-gray-300 focus:border-emerald-500 focus:ring-emerald-500 rounded-md shadow-sm">
                        <option value="">Pilih Muzaki</option>
                        @foreach ($muzakis as $muzaki)
                            <option value="{{ $muzaki->id }}" {{ old('muzaki_id', $donasi->muzaki_id) == $muzaki->id ? 'selected' : '' }}>{{ $muzaki->nama }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('muzaki_id')" class="mt-2" />
                </div>

                <div class="mt-4">
                    <x-input-label for="jumlah" :value="__('Jumlah')" />
                    <x-text-input id="jumlah" class="block mt-1 w-full" type="number" name="jumlah" step="0.01" :value="old('jumlah', $donasi->jumlah)" required />
                    <x-input-error :messages="$errors->get('jumlah')" class="mt-2" />
                </div>

                <div class="mt-4">
                    <x-input-label for="jenis_dana" :value="__('Jenis Dana')" />
                    <select id="jenis_dana" name="jenis_dana" class="block mt-1 w-full border-gray-300 focus:border-emerald-500 focus:ring-emerald-500 rounded-md shadow-sm" required>
                        <option value="">Pilih Jenis Dana</option>
                        <option value="zakat" {{ old('jenis_dana', $donasi->jenis_dana) == 'zakat' ? 'selected' : '' }}>Zakat</option>
                        <option value="infaq" {{ old('jenis_dana', $donasi->jenis_dana) == 'infaq' ? 'selected' : '' }}>Infaq</option>
                        <option value="sedekah" {{ old('jenis_dana', $donasi->jenis_dana) == 'sedekah' ? 'selected' : '' }}>Sedekah</option>
                    </select>
                    <x-input-error :messages="$errors->get('jenis_dana')" class="mt-2" />
                </div>

                <div class="mt-4">
                    <x-input-label for="tanggal" :value="__('Tanggal')" />
                    <x-text-input id="tanggal" class="block mt-1 w-full" type="date" name="tanggal" :value="old('tanggal', $donasi->tanggal)" required />
                    <x-input-error :messages="$errors->get('tanggal')" class="mt-2" />
                </div>

                <div class="mt-4">
                    <x-input-label for="metode" :value="__('Metode')" />
                    <x-text-input id="metode" class="block mt-1 w-full" type="text" name="metode" :value="old('metode', $donasi->metode)" />
                    <x-input-error :messages="$errors->get('metode')" class="mt-2" />
                </div>

                <div class="mt-4">
                    <x-input-label for="bukti_file" :value="__('Bukti File')" />
                    @if ($donasi->bukti_file)
                        <div class="mt-1 mb-2 text-sm text-gray-600">
                            File saat ini: <a href="{{ asset('storage/' . $donasi->bukti_file) }}" target="_blank" class="text-emerald-600 hover:text-emerald-900 underline">{{ $donasi->bukti_file }}</a>
                        </div>
                    @endif
                    <input id="bukti_file" class="block mt-1 w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100" type="file" name="bukti_file" />
                    <p class="mt-1 text-xs text-gray-500">Kosongkan jika tidak ingin mengubah file.</p>
                    <x-input-error :messages="$errors->get('bukti_file')" class="mt-2" />
                </div>

                <div class="flex items-center gap-4 mt-6">
                    <x-primary-button>{{ __('Simpan') }}</x-primary-button>
                    <a href="{{ route('donasis.index') }}">
                        <x-secondary-button type="button">{{ __('Batal') }}</x-secondary-button>
                    </a>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
