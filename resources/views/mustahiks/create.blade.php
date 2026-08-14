<x-app-layout>
    <x-slot name="title">
        {{ __('Tambah Mustahik') }}
    </x-slot>

    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="p-6 text-gray-900">
            <form method="POST" action="{{ route('mustahiks.store') }}">
                @csrf

                <div class="mb-4">
                    <x-input-label for="nama" :value="__('Nama')" />
                    <x-text-input id="nama" class="block mt-1 w-full" type="text" name="nama" :value="old('nama')" required autofocus />
                    <x-input-error :messages="$errors->get('nama')" class="mt-2" />
                </div>

                <div class="mb-4">
                    <x-input-label for="alamat" :value="__('Alamat')" />
                    <textarea id="alamat" name="alamat" rows="3"
                        class="border-gray-300 focus:border-emerald-500 focus:ring-emerald-500 rounded-md shadow-sm w-full">{{ old('alamat') }}</textarea>
                    <x-input-error :messages="$errors->get('alamat')" class="mt-2" />
                </div>

                <div class="mb-4">
                    <x-input-label for="kontak" :value="__('Kontak')" />
                    <x-text-input id="kontak" class="block mt-1 w-full" type="text" name="kontak" :value="old('kontak')" />
                    <x-input-error :messages="$errors->get('kontak')" class="mt-2" />
                </div>

                <div class="mb-4">
                    <x-input-label for="kategori" :value="__('Kategori')" />
                    <select id="kategori" name="kategori" required
                        class="border-gray-300 focus:border-emerald-500 focus:ring-emerald-500 rounded-md shadow-sm w-full">
                        <option value="">-- Pilih Kategori --</option>
                        <option value="fakir" {{ old('kategori') == 'fakir' ? 'selected' : '' }}>Fakir</option>
                        <option value="miskin" {{ old('kategori') == 'miskin' ? 'selected' : '' }}>Miskin</option>
                        <option value="amil" {{ old('kategori') == 'amil' ? 'selected' : '' }}>Amil</option>
                        <option value="mualaf" {{ old('kategori') == 'mualaf' ? 'selected' : '' }}>Mualaf</option>
                        <option value="fi sabilillah" {{ old('kategori') == 'fi sabilillah' ? 'selected' : '' }}>Fi Sabilillah</option>
                        <option value="gharim" {{ old('kategori') == 'gharim' ? 'selected' : '' }}>Gharim</option>
                        <option value="ibnu sabil" {{ old('kategori') == 'ibnu sabil' ? 'selected' : '' }}>Ibnu Sabil</option>
                    </select>
                    <x-input-error :messages="$errors->get('kategori')" class="mt-2" />
                </div>

                <div class="mb-4">
                    <x-input-label for="status" :value="__('Status')" />
                    <select id="status" name="status" required
                        class="border-gray-300 focus:border-emerald-500 focus:ring-emerald-500 rounded-md shadow-sm w-full">
                        <option value="">-- Pilih Status --</option>
                        <option value="aktif" {{ old('status') == 'aktif' ? 'selected' : '' }}>Aktif</option>
                        <option value="nonaktif" {{ old('status') == 'nonaktif' ? 'selected' : '' }}>Nonaktif</option>
                    </select>
                    <x-input-error :messages="$errors->get('status')" class="mt-2" />
                </div>

                <div class="flex items-center gap-2">
                    <x-primary-button><svg class="h-4 w-4 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"/></svg>{{ __('Simpan') }}</x-primary-button>
                    <a href="{{ route('mustahiks.index') }}">
                        <x-secondary-button type="button">{{ __('Batal') }}</x-secondary-button>
                    </a>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
