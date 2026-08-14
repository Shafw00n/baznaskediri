<x-app-layout>
    <x-slot name="title">
        {{ __('Edit Penyaluran') }}
    </x-slot>

    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="p-6 text-gray-900">
            <form method="POST" action="{{ route('penyalurans.update', $penyaluran) }}" enctype="multipart/form-data" class="space-y-6">
                @csrf
                @method('PUT')

                <div>
                    <x-input-label for="mustahik_id" :value="__('Mustahik')" />
                    <select id="mustahik_id" name="mustahik_id" class="border-gray-300 focus:border-emerald-500 focus:ring-emerald-500 rounded-md shadow-sm w-full">
                        <option value="">-- Pilih Mustahik --</option>
                        @foreach ($mustahiks as $mustahik)
                            <option value="{{ $mustahik->id }}" {{ old('mustahik_id', $penyaluran->mustahik_id) == $mustahik->id ? 'selected' : '' }}>{{ $mustahik->nama }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('mustahik_id')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="jumlah" :value="__('Jumlah (Rp)')" />
                    <x-text-input id="jumlah" name="jumlah" type="number" step="0.01" class="w-full" :value="old('jumlah', $penyaluran->jumlah)" required />
                    <x-input-error :messages="$errors->get('jumlah')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="jenis_bantuan" :value="__('Jenis Bantuan')" />
                    <x-text-input id="jenis_bantuan" name="jenis_bantuan" type="text" class="w-full" :value="old('jenis_bantuan', $penyaluran->jenis_bantuan)" required />
                    <x-input-error :messages="$errors->get('jenis_bantuan')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="tanggal" :value="__('Tanggal')" />
                    <x-text-input id="tanggal" name="tanggal" type="date" class="w-full" :value="old('tanggal', $penyaluran->tanggal->format('Y-m-d'))" required />
                    <x-input-error :messages="$errors->get('tanggal')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="bukti_file" :value="__('Bukti File (kosongkan jika tidak diubah)')" />
                    @if ($penyaluran->bukti_file)
                        <div class="mb-2">
                            <a href="{{ \Illuminate\Support\Facades\URL::temporarySignedRoute('file.download', now()->addMinutes(60), ['path' => $penyaluran->bukti_file]) }}" target="_blank" class="text-emerald-600 hover:text-emerald-900 underline text-sm">Lihat bukti saat ini</a>
                        </div>
                    @endif
                    <input id="bukti_file" name="bukti_file" type="file" class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100" />
                    <x-input-error :messages="$errors->get('bukti_file')" class="mt-2" />
                </div>

                <div class="flex items-center gap-4">
                    <x-primary-button><svg class="h-4 w-4 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"/></svg>{{ __('Simpan') }}</x-primary-button>
                    <a href="{{ route('penyalurans.index') }}">
                        <x-secondary-button type="button">{{ __('Batal') }}</x-secondary-button>
                    </a>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
