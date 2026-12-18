<x-app-layout>
    <x-slot name="title">
        {{ __('Assessment Mustahik') }}
    </x-slot>

    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="p-6 text-gray-900">
            <div class="mb-6">
                <h2 class="text-lg font-semibold text-gray-900">{{ $mustahik->nama }}</h2>
                <p class="text-sm text-gray-500">
                    Kategori saat ini: {{ $mustahik->kategori->label() }} &middot;
                    Status: {{ $mustahik->status->label() }} &middot;
                    Desil: {{ $mustahik->desil ?? '-' }}
                </p>
            </div>

            <form method="POST" action="{{ route('mustahiks.assessment.store', $mustahik) }}" enctype="multipart/form-data">
                @csrf

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="mb-4">
                        <x-input-label for="status" :value="__('Status')" />
                        <select id="status" name="status" required
                            class="border-gray-300 focus:border-emerald-500 focus:ring-emerald-500 rounded-md shadow-sm w-full">
                            @foreach (\App\Enums\StatusMustahikEnum::options() as $value => $label)
                                <option value="{{ $value }}" @selected(old('status', $mustahik->status?->value) === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('status')" class="mt-2" />
                    </div>

                    <div class="mb-4">
                        <x-input-label for="kategori" :value="__('Kategori')" />
                        <select id="kategori" name="kategori" required
                            class="border-gray-300 focus:border-emerald-500 focus:ring-emerald-500 rounded-md shadow-sm w-full">
                            @foreach (\App\Enums\KategoriMustahikEnum::options() as $value => $label)
                                <option value="{{ $value }}" @selected(old('kategori', $mustahik->kategori?->value) === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('kategori')" class="mt-2" />
                    </div>

                    <div class="mb-4">
                        <x-input-label for="desil" :value="__('Desil (berdasarkan SKTM)')" />
                        <select id="desil" name="desil" required
                            class="border-gray-300 focus:border-emerald-500 focus:ring-emerald-500 rounded-md shadow-sm w-full">
                            <option value="">-- Pilih Desil 1-10 --</option>
                            @for ($i = 1; $i <= 10; $i++)
                                <option value="{{ $i }}" @selected((int) old('desil', $mustahik->desil) === $i)>{{ $i }}</option>
                            @endfor
                        </select>
                        <x-input-error :messages="$errors->get('desil')" class="mt-2" />
                    </div>
                </div>

                <div class="mb-4">
                    <x-input-label for="program_id" :value="__('Program Bantuan (maks. 1 program per mustahik)')" />
                    <input type="hidden" name="program_submitted" value="1">
                    @php
                        $selectedProgramId = old('program_id', $mustahik->programs->first()?->id);
                    @endphp
                    <select id="program_id" name="program_id"
                        class="mt-1 border-gray-300 focus:border-emerald-500 focus:ring-emerald-500 rounded-md shadow-sm w-full md:w-1/2">
                        <option value="">-- Tidak Ada / Belum Ditentukan --</option>
                        @foreach ($programs as $program)
                            <option value="{{ $program->id }}" @selected((string) $selectedProgramId === (string) $program->id)>
                                {{ $program->nama }}{{ $program->is_recurring ? ' (Berkelanjutan Fakir)' : '' }}
                            </option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-gray-500">Sesuai ketentuan BAZNAS, setiap mustahik hanya menerima 1 program bantuan utama (kecuali program berkelanjutan fakir).</p>
                    <x-input-error :messages="$errors->get('program_id')" class="mt-2" />
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    @foreach (['sktm' => 'SKTM', 'ktp' => 'KTP', 'kk' => 'KK'] as $jenis => $label)
                        <div class="mb-4">
                            <x-input-label :for="'dokumen_' . $jenis" :value="__($label . ' (max 2MB, opsional)')" />
                            @if (! empty($mustahik->bukti_assessment[$jenis]))
                                <p class="text-xs text-emerald-600 mt-1">
                                    <a href="{{ \Illuminate\Support\Facades\URL::temporarySignedRoute('file.download', now()->addMinutes(60), ['path' => $mustahik->bukti_assessment[$jenis]]) }}" target="_blank" class="underline">Lihat file saat ini</a>
                                </p>
                            @endif
                            <input id="dokumen_{{ $jenis }}" name="dokumen_{{ $jenis }}" type="file"
                                class="block w-full text-sm text-gray-500 mt-1 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100" />
                            <x-input-error :messages="$errors->get('dokumen_' . $jenis)" class="mt-2" />
                        </div>
                    @endforeach
                </div>

                <div class="mb-4">
                    <x-input-label for="assessment_notes" :value="__('Catatan Assessment')" />
                    <textarea id="assessment_notes" name="assessment_notes" rows="3"
                        class="border-gray-300 focus:border-emerald-500 focus:ring-emerald-500 rounded-md shadow-sm w-full">{{ old('assessment_notes', $mustahik->assessment_notes) }}</textarea>
                    <x-input-error :messages="$errors->get('assessment_notes')" class="mt-2" />
                </div>

                <div class="flex items-center gap-2">
                    <x-primary-button><svg class="h-4 w-4 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"/></svg>{{ __('Simpan Assessment') }}</x-primary-button>
                    <a href="{{ route('mustahiks.index') }}">
                        <x-secondary-button type="button">{{ __('Batal') }}</x-secondary-button>
                    </a>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>