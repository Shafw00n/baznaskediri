<x-app-layout>
    <x-slot name="title">
        {{ __('Import Muzaki dari Excel') }}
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
            @if ($summary === null)
                <div class="flex flex-wrap items-start justify-between gap-4 mb-4 pb-4 border-b border-gray-100">
                    <div>
                        <h2 class="text-lg font-semibold">Upload File Excel</h2>
                        <p class="text-sm text-gray-500 mt-1">
                            Format kolom: <code class="bg-gray-100 px-1 rounded">No, Tgl Reg, No Reg., NPWZ, Nama</code> — juga mendukung file hasil <strong>Export to Excel</strong> dari menu Daftar Muzaki.
                            Baris pertama = header. NPWZ kosong akan digenerate otomatis (lanjut dari nomor terakhir), baris yang sudah terdaftar otomatis dilewati.
                        </p>
                    </div>
                    <a href="{{ route('muzakis.import.template') }}"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg border border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 text-xs font-semibold transition shrink-0">
                        <i class="ti ti-download text-sm"></i> Unduh Template (.xlsx)
                    </a>
                </div>
                <form method="POST" action="{{ route('muzakis.import.preview') }}" enctype="multipart/form-data"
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
                    <label for="excel_file"
                        class="block cursor-pointer rounded-xl border-2 border-dashed border-emerald-300 bg-emerald-50/60 p-8 text-center transition"
                        :class="dragging ? 'border-emerald-500 bg-emerald-100' : ''"
                        @dragover.prevent="dragging = true"
                        @dragleave.prevent="dragging = false"
                        @drop.prevent="onDrop($event)">
                        <svg class="h-10 w-10 mx-auto text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M12 4v12m0 0l-4-4m4 4l4-4"/></svg>
                        <p class="mt-3 text-sm font-medium text-gray-700">Seret & letakkan file Excel (.xlsx) di sini</p>
                        <p class="mt-1 text-xs text-gray-500">atau</p>
                        <span class="mt-3 inline-flex items-center px-4 py-2 bg-emerald-600 text-white rounded-md text-xs font-semibold uppercase tracking-widest hover:bg-emerald-500 transition">
                            <svg class="h-4 w-4 mr-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/></svg>
                            Pilih File
                        </span>
                        <p x-show="fileName" x-cloak class="mt-3 text-xs font-semibold text-emerald-700" x-text="'File: ' + fileName"></p>
                    </label>
                    <input x-ref="fileInput" type="file" id="excel_file" name="excel_file" accept=".xlsx" required
                        class="hidden" @change="onPick($event)">
                    <div class="mt-4 flex gap-2">
                        <x-primary-button>{{ __('Pratinjau & Validasi') }}</x-primary-button>
                        <a href="{{ route('muzakis.index') }}">
                            <x-secondary-button type="button">{{ __('Batal') }}</x-secondary-button>
                        </a>
                    </div>
                </form>
            @else
                @php
                    $validRows = $rows->filter(fn (array $r) => $r['status'] === 'baru' && $r['errors'] === []);
                    $defaultSelected = $validRows->mapWithKeys(fn (array $r) => [(string) $r['row_number'] => true]);
                @endphp

                <div class="flex justify-between items-center mb-4">
                    <div>
                        <h2 class="text-lg font-semibold">Hasil Validasi</h2>
                        <p class="text-xs text-gray-500">File: {{ $fileName }}</p>
                    </div>
                    <a href="{{ route('muzakis.import') }}">
                        <x-secondary-button type="button">{{ __('Upload Ulang') }}</x-secondary-button>
                    </a>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-5">
                    <div class="rounded-lg border border-gray-200 p-3">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Akan Diimpor</p>
                        <p class="text-xl font-bold text-emerald-700">{{ $summary['will_import'] }}</p>
                    </div>
                    <div class="rounded-lg border border-gray-200 p-3">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Sudah Terdaftar</p>
                        <p class="text-xl font-bold text-gray-600">{{ $summary['existing'] }}</p>
                    </div>
                    <div class="rounded-lg border border-gray-200 p-3">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Baris Error</p>
                        <p class="text-xl font-bold text-red-600">{{ $summary['error_rows'] }}</p>
                    </div>
                    <div class="rounded-lg border border-gray-200 p-3">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Nama Ganda</p>
                        <p class="text-xl font-bold text-amber-600">{{ $summary['duplicate_names'] }}</p>
                    </div>
                </div>

                @if ($summary['generate_npwz'] > 0 || $summary['duplicate_names'] > 0)
                    <div class="mb-5 px-4 py-3 bg-amber-50 border border-amber-200 text-amber-800 rounded text-xs space-y-1">
                        @if ($summary['generate_npwz'] > 0)
                            <p><strong>{{ $summary['generate_npwz'] }}</strong> baris tanpa NPWZ — nomornya akan digenerate otomatis oleh sistem.</p>
                        @endif
                        @if ($summary['duplicate_names'] > 0)
                            <p><strong>{{ $summary['duplicate_names'] }}</strong> nama muncul lebih dari sekali di file — periksa supaya tidak dobel.</p>
                        @endif
                    </div>
                @endif

                <form method="POST" action="{{ route('muzakis.import.commit') }}"
                    x-data="{
                        selection: @js($defaultSelected),
                        selectAll(checked) { Object.keys(this.selection).forEach(k => this.selection[k] = checked) },
                        get count() { return Object.values(this.selection).filter(Boolean).length }
                    }">
                    @csrf

                    <div class="overflow-x-auto border border-gray-200 rounded-lg">
                        <table class="w-full text-xs">
                            <thead>
                                <tr class="bg-gray-50 text-gray-500 uppercase text-[10px] tracking-wider">
                                    <th class="px-3 py-2.5 text-center w-10">
                                        <input type="checkbox" checked @change="selectAll($event.target.checked)"
                                            class="rounded border-gray-300 text-emerald-600 focus:ring-emerald-500">
                                    </th>
                                    <th class="px-3 py-2.5 text-left">Baris</th>
                                    <th class="px-3 py-2.5 text-left">NPWZ</th>
                                    <th class="px-3 py-2.5 text-left">No Registrasi</th>
                                    <th class="px-3 py-2.5 text-left">Nama</th>
                                    <th class="px-3 py-2.5 text-left">Tgl Reg</th>
                                    <th class="px-3 py-2.5 text-left">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach ($rows as $row)
                                    @php
                                        $rowValid = $row['status'] === 'baru' && $row['errors'] === [];
                                    @endphp
                                    <tr class="{{ $rowValid ? '' : 'bg-gray-50/70' }}">
                                        <td class="px-3 py-2.5 text-center align-top">
                                            <input type="checkbox" name="selected[]" value="{{ $row['row_number'] }}"
                                                x-model="selection['{{ $row['row_number'] }}']"
                                                @disabled(! $rowValid)
                                                class="rounded border-gray-300 text-emerald-600 focus:ring-emerald-500 disabled:opacity-30">
                                        </td>
                                        <td class="px-3 py-2.5 text-gray-500">{{ $row['row_number'] }}</td>
                                        <td class="px-3 py-2.5 font-mono text-gray-700">
                                            {{ $row['npwz'] ?? '— (digenerate)' }}
                                        </td>
                                        <td class="px-3 py-2.5 font-mono text-gray-500">{{ $row['no_reg'] ?? '—' }}</td>
                                        <td class="px-3 py-2.5">
                                            <span class="font-semibold text-gray-800">{{ $row['nama'] }}</span>
                                            @if (in_array('nama_ganda', $row['flags'], true))
                                                <span class="ml-1 px-1.5 py-0.5 rounded bg-amber-100 text-amber-700 text-[10px] font-semibold">nama ganda</span>
                                            @endif
                                            @foreach ($row['errors'] as $error)
                                                <p class="text-red-600 mt-0.5">{{ $error }}</p>
                                            @endforeach
                                        </td>
                                        <td class="px-3 py-2.5 text-gray-500">{{ $row['tgl_reg'] ?? '—' }}</td>
                                        <td class="px-3 py-2.5">
                                            @if ($row['status'] === 'ada')
                                                <span class="px-2 py-0.5 rounded-full bg-gray-200 text-gray-600 text-[10px] font-semibold">Sudah terdaftar</span>
                                            @elseif ($row['status'] === 'error')
                                                <span class="px-2 py-0.5 rounded-full bg-red-100 text-red-700 text-[10px] font-semibold">Error</span>
                                            @else
                                                <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 text-[10px] font-semibold">Baru</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4 flex items-center justify-between">
                        <p class="text-xs text-gray-500">
                            Terpilih: <span class="font-bold text-emerald-700" x-text="count"></span> baris
                        </p>
                        <button type="submit"
                            class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white rounded-md text-xs font-semibold uppercase tracking-widest transition">
                            Impor Data Terpilih
                        </button>
                    </div>
                </form>
            @endif
        </div>
    </div>
</x-app-layout>
