<x-app-layout>
    <x-slot name="title">
        {{ __('Import CSV Muzaki') }}
    </x-slot>

    @if ($errors->any())
        <div class="mb-4 px-4 py-3 bg-red-100 border border-red-400 text-red-700 rounded">
            <ul class="list-disc list-inside text-sm">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="p-6 text-gray-900">
            @if (empty($valid) && empty($invalidRows))
                <div class="flex flex-wrap items-start justify-between gap-4 mb-4 pb-4 border-b border-gray-100">
                    <div>
                        <h2 class="text-lg font-semibold">Upload File CSV</h2>
                        <p class="text-sm text-gray-500 mt-1">
                            Format kolom: <code class="bg-gray-100 px-1 rounded">nama, npwp, nik, jenis, tempat_lahir, tanggal_lahir, jenis_kelamin, alamat_rumah, alamat_kerja, no_hp, email</code>.
                            Baris pertama = header. NIK wajib untuk jenis <code>individu</code>.
                        </p>
                    </div>
                    <a href="{{ route('muzakis.migrate.template') }}"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg border border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 text-xs font-semibold transition shrink-0">
                        <i class="ti ti-download text-sm"></i> Unduh Template (.csv)
                    </a>
                </div>
                <form method="POST" action="{{ route('muzakis.migrate.preview') }}" enctype="multipart/form-data"
                    x-data="{
                        dragging: false,
                        fileName: '',
                        onDrop(e) {
                            this.dragging = false;
                            const file = e.dataTransfer.files[0];
                            if (!file) return;
                            this.fileName = file.name;
                            $refs.fileInput.files = e.dataTransfer.files;
                        },
                        onPick(e) {
                            this.fileName = e.target.files[0] ? e.target.files[0].name : '';
                        }
                    }">
                    @csrf
                    <label for="csv_file"
                        class="block cursor-pointer rounded-xl border-2 border-dashed border-emerald-300 bg-emerald-50/60 p-8 text-center transition"
                        :class="dragging ? 'border-emerald-500 bg-emerald-100' : ''"
                        @dragover.prevent="dragging = true"
                        @dragleave.prevent="dragging = false"
                        @drop.prevent="onDrop($event)">
                        <svg class="h-10 w-10 mx-auto text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M12 4v12m0 0l-4-4m4 4l4-4"/></svg>
                        <p class="mt-3 text-sm font-medium text-gray-700">Seret & letakkan file CSV di sini</p>
                        <p class="mt-1 text-xs text-gray-500">atau</p>
                        <span class="mt-3 inline-flex items-center px-4 py-2 bg-emerald-600 text-white rounded-md text-xs font-semibold uppercase tracking-widest hover:bg-emerald-500 transition">
                            <svg class="h-4 w-4 mr-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/></svg>
                            Pilih File
                        </span>
                        <p x-show="fileName" x-cloak class="mt-3 text-xs font-semibold text-emerald-700" x-text="'File: ' + fileName"></p>
                    </label>
                    <input x-ref="fileInput" type="file" id="csv_file" name="csv_file" accept=".csv,.txt" required
                        class="hidden" @change="onPick($event)">
                    <div class="mt-4 flex gap-2">
                        <x-primary-button>{{ __('Pratinjau & Validasi') }}</x-primary-button>
                        <a href="{{ route('muzakis.index') }}">
                            <x-secondary-button type="button">{{ __('Batal') }}</x-secondary-button>
                        </a>
                    </div>
                </form>
            @else
                <div class="flex justify-between items-center mb-4">
                    <h2 class="text-lg font-semibold">Hasil Validasi CSV</h2>
                    <a href="{{ route('muzakis.migrate') }}">
                        <x-secondary-button type="button">{{ __('Upload Ulang') }}</x-secondary-button>
                    </a>
                </div>

                <p class="text-sm mb-4">
                    <span class="font-semibold text-emerald-600">{{ count($valid) }}</span> baris valid,
                    <span class="font-semibold text-red-600">{{ count($invalidRows) }}</span> baris error.
                </p>

                @if (! empty($invalidRows))
                    <h3 class="text-sm font-semibold text-red-700 mb-2">Baris Bermasalah (tidak diimpor)</h3>
                    <div class="overflow-x-auto mb-6">
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Baris</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nama</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Masalah</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                @foreach ($invalidRows as $line => $item)
                                    <tr>
                                        <td class="px-4 py-2 whitespace-nowrap">{{ $line }}</td>
                                        <td class="px-4 py-2">{{ $item['row']['nama'] ?? '-' }}</td>
                                        <td class="px-4 py-2 text-red-600">
                                            <ul class="list-disc list-inside">
                                                @foreach ($item['messages'] as $message)
                                                    <li>{{ $message }}</li>
                                                @endforeach
                                            </ul>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                @if (count($valid) > 0)
                    <form method="POST" action="{{ route('muzakis.migrate.import') }}">
                        @csrf
                        <x-primary-button>{{ __('Import ' . count($valid) . ' Baris Valid') }}</x-primary-button>
                    </form>
                @endif
            @endif
        </div>
    </div>
</x-app-layout>