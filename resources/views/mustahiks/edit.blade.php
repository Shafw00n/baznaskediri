<x-app-layout>
    <x-slot name="title">
        {{ __('Edit Mustahik') }}
    </x-slot>

    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="p-6 text-gray-900">
            <form method="POST" action="{{ route('mustahiks.update', $mustahik) }}">
                @csrf
                @method('PUT')

                <div class="mb-4">
                    <x-input-label for="nama" :value="__('Nama')" />
                    <x-text-input id="nama" class="block mt-1 w-full" type="text" name="nama" :value="old('nama', $mustahik->nama)" required autofocus />
                    <x-input-error :messages="$errors->get('nama')" class="mt-2" />
                </div>

                <div class="mb-4">
                    <x-input-label for="alamat" :value="__('Alamat')" />
                    <textarea id="alamat" name="alamat" rows="3"
                        class="border-gray-300 focus:border-emerald-500 focus:ring-emerald-500 rounded-md shadow-sm w-full">{{ old('alamat', $mustahik->alamat) }}</textarea>
                    <x-input-error :messages="$errors->get('alamat')" class="mt-2" />
                </div>

                <div class="mb-4">
                    <x-input-label for="kontak" :value="__('Kontak')" />
                    <x-text-input id="kontak" class="block mt-1 w-full" type="text" name="kontak" :value="old('kontak', $mustahik->kontak)" />
                    <x-input-error :messages="$errors->get('kontak')" class="mt-2" />
                </div>

                <div class="mb-4">
                    <x-input-label for="kategori" :value="__('Kategori')" />
                    <select id="kategori" name="kategori" required
                        class="border-gray-300 focus:border-emerald-500 focus:ring-emerald-500 rounded-md shadow-sm w-full">
                        <option value="">-- Pilih Kategori --</option>
                        <option value="fakir" {{ old('kategori', $mustahik->kategori) == 'fakir' ? 'selected' : '' }}>Fakir</option>
                        <option value="miskin" {{ old('kategori', $mustahik->kategori) == 'miskin' ? 'selected' : '' }}>Miskin</option>
                        <option value="amil" {{ old('kategori', $mustahik->kategori) == 'amil' ? 'selected' : '' }}>Amil</option>
                        <option value="mualaf" {{ old('kategori', $mustahik->kategori) == 'mualaf' ? 'selected' : '' }}>Mualaf</option>
                        <option value="fi sabilillah" {{ old('kategori', $mustahik->kategori) == 'fi sabilillah' ? 'selected' : '' }}>Fi Sabilillah</option>
                        <option value="gharim" {{ old('kategori', $mustahik->kategori) == 'gharim' ? 'selected' : '' }}>Gharim</option>
                        <option value="ibnu sabil" {{ old('kategori', $mustahik->kategori) == 'ibnu sabil' ? 'selected' : '' }}>Ibnu Sabil</option>
                    </select>
                    <x-input-error :messages="$errors->get('kategori')" class="mt-2" />
                </div>

                <div class="mb-4">
                    <x-input-label for="status" :value="__('Status')" />
                    <select id="status" name="status" required
                        class="border-gray-300 focus:border-emerald-500 focus:ring-emerald-500 rounded-md shadow-sm w-full">
                        <option value="">-- Pilih Status --</option>
                        <option value="aktif" {{ old('status', $mustahik->status) == 'aktif' ? 'selected' : '' }}>Aktif</option>
                        <option value="nonaktif" {{ old('status', $mustahik->status) == 'nonaktif' ? 'selected' : '' }}>Nonaktif</option>
                    </select>
                    <x-input-error :messages="$errors->get('status')" class="mt-2" />
                </div>

                <div class="flex items-center gap-2">
                    <x-primary-button>{{ __('Update') }}</x-primary-button>
                    <a href="{{ route('mustahiks.index') }}">
                        <x-secondary-button type="button">{{ __('Batal') }}</x-secondary-button>
                    </a>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
