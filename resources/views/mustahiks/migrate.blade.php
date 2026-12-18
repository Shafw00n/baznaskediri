<x-app-layout>
    <x-slot name="title">
        {{ __('Migrasi Data Mustahik (Excel)') }}
    </x-slot>

    @if ($errors->any())
        <div class="mb-4 px-4 py-3 bg-red-100 border border-red-400 text-red-700 rounded-lg">
            <ul class="list-disc list-inside text-sm space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="p-6 text-gray-900">
            @if ($preview === null)
                <div class="flex flex-wrap items-start justify-between gap-4 mb-6 pb-4 border-b border-gray-100">
                    <div>
                        <h2 class="text-lg font-bold text-gray-900">Migrasi / Import Excel Data Mustahik</h2>
                        <p class="mt-1 text-sm text-gray-500">
                            Unggah daftar mustahik BAZNAS Kota Kediri menggunakan template resmi Excel (<code>.xlsx</code>).
                            File CSV lama juga tetap didukung untuk kompatibilitas.
                        </p>
                    </div>
                    <a href="{{ route('mustahiks.migrate.template') }}"
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-700 hover:bg-emerald-100 text-xs font-bold transition">
                        <i class="ti ti-download text-base"></i> Download Format Template (.xlsx)
                    </a>
                </div>

                <div class="mb-6 rounded-xl border border-slate-200 bg-slate-50/70 p-4 text-xs text-slate-600 space-y-1.5">
                    <p class="font-bold text-slate-800">Ketentuan Format Kolom Template:</p>
                    <p>1. Kolom template: <code class="bg-white px-1.5 py-0.5 rounded border border-slate-200">No, NRM, Nama, NIK, Jenis Kelamin, Tempat Lahir, Tgl Lahir, Alamat, RT, RW, Kelurahan, Kecamatan, Kode Pos, No HP, Email, Kategori, Desil, Status, Pekerjaan, Penanggung Jawab, Keterangan, Tgl Registrasi</code>.</p>
                    <p>2. Kolom <code class="bg-white px-1 rounded border border-slate-200">NRM</code>, <code class="bg-white px-1 rounded border border-slate-200">NIK</code>, <code class="bg-white px-1 rounded border border-slate-200">Tgl Lahir</code>, <code class="bg-white px-1 rounded border border-slate-200">RT</code>, <code class="bg-white px-1 rounded border border-slate-200">RW</code>, <code class="bg-white px-1 rounded border border-slate-200">Kode Pos</code>, <code class="bg-white px-1 rounded border border-slate-200">No HP</code>, dan <code class="bg-white px-1 rounded border border-slate-200">Tgl Registrasi</code> pada template sudah diformat <strong>Text</strong> agar 16 digit NIK/NRM tidak berubah menjadi <code>+15</code> dan angka <code>0</code> di depan tetap terjaga.</p>
                    <p>3. <strong>Kolom Wajib</strong>: <code>Nama</code> dan <code>Kategori</code> (<code>fakir</code> / <code>miskin</code> / <code>lainnya</code>). Jika <code>NRM</code> dikosongkan dan <code>NIK</code> 16 digit diisi, sistem otomatis membentuk <strong>NRM = 35713001 + NIK</strong> (24 digit).</p>
                    <p>4. <strong>Pecah Alamat SIMBA Otomatis</strong>: Anda bisa langsung mengunggah file export mentah dari SIMBA yang kolom <code>Alamat</code>-nya masih tergabung (misal <code>BOTOLENGKET RT. 01 RW. 05 KEL. BUJEL KEC. MOJOROTO KOTA KEDIRI</code>) dan kolom <code>Telepon / Handphone</code>. Klik <strong>Konversi ke File Template (.xlsx)</strong> untuk mengunduh hasil split rapi, atau langsung klik <strong>Proses &amp; Pratinjau</strong>.</p>
                    <p>5. Batas aman per file: <strong>maksimal 5.000 baris</strong>, ukuran file <strong>maksimal 5 MB</strong>, format <strong>.xlsx</strong> (atau <code>.csv</code>).</p>
                </div>

                <form method="POST" action="{{ route('mustahiks.migrate.preview') }}" enctype="multipart/form-data"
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
                        class="block cursor-pointer rounded-xl border-2 border-dashed border-emerald-300 bg-emerald-50/50 p-8 text-center transition"
                        :class="dragging ? 'border-emerald-500 bg-emerald-100' : ''"
                        @dragover.prevent="dragging = true"
                        @dragleave.prevent="dragging = false"
                        @drop.prevent="onDrop($event)">
                        <i class="ti ti-file-spreadsheet text-4xl text-emerald-600"></i>
                        <p class="mt-2 text-sm font-semibold text-gray-700">Seret &amp; letakkan file Excel Mustahik (.xlsx) atau CSV di sini</p>
                        <p class="mt-1 text-xs text-gray-500">atau klik tombol di bawah untuk memilih file</p>
                        <span class="mt-3 inline-flex items-center px-4 py-2 bg-emerald-700 text-white rounded-md text-xs font-semibold uppercase tracking-widest hover:bg-emerald-600 transition">
                            <i class="ti ti-upload mr-1.5 text-sm"></i> Pilih File Excel
                        </span>
                        <p x-show="fileName" x-cloak class="mt-3 text-xs font-bold text-emerald-700" x-text="'Dipilih: ' + fileName"></p>
                    </label>
                    <input x-ref="fileInput" type="file" id="excel_file" name="excel_file" accept=".xlsx,.csv,.txt" required
                        class="hidden" @change="onPick($event)">

                    <div class="mt-4">
                        <label for="default_kategori" class="block text-xs font-bold text-gray-700 mb-1">
                            Kategori Default (opsional — berguna jika export SIMBA belum memiliki kolom Kategori)
                        </label>
                        <select id="default_kategori" name="default_kategori"
                            class="w-full sm:w-80 rounded-md border-gray-300 text-xs focus:border-emerald-500 focus:ring-emerald-500">
                            <option value="">— Sesuai Kolom Kategori di File —</option>
                            @foreach (\App\Enums\KategoriMustahikEnum::options() as $val => $lbl)
                                <option value="{{ $val }}" @selected(old('default_kategori') === $val)>Default: {{ $lbl }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mt-5 flex flex-wrap items-center gap-2">
                        <x-primary-button>{{ __('Proses & Pratinjau') }}</x-primary-button>
                        <button type="submit" formaction="{{ route('mustahiks.migrate.convert') }}"
                            class="inline-flex items-center gap-1.5 px-4 py-2 bg-sky-600 hover:bg-sky-700 text-white rounded-md font-semibold text-xs uppercase tracking-widest transition">
                            <i class="ti ti-transform text-sm"></i> {{ __('Konversi ke File Template (.xlsx)') }}
                        </button>
                        <a href="{{ route('mustahiks.index') }}">
                            <x-secondary-button type="button">{{ __('Batal') }}</x-secondary-button>
                        </a>
                    </div>
                </form>
            @else
                @php
                    $summary = $preview['summary'];
                    $rows = $preview['rows'];
                    $validRows = $rows->filter(fn (array $r) => $r['errors'] === []);
                    $defaultSelection = $validRows->mapWithKeys(fn (array $r) => [(string) $r['row_number'] => true]);
                @endphp

                <div class="flex flex-wrap justify-between items-center gap-3 mb-5">
                    <div>
                        <h2 class="text-lg font-bold text-gray-900">Pratinjau Migrasi Data Mustahik</h2>
                        <p class="text-xs text-gray-500">File: <span class="font-semibold">{{ $preview['file_name'] }}</span></p>
                    </div>
                    <a href="{{ route('mustahiks.migrate') }}">
                        <x-secondary-button type="button">{{ __('Upload Ulang') }}</x-secondary-button>
                    </a>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-5">
                    <div class="rounded-lg border border-gray-200 p-3">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Total Dibaca</p>
                        <p class="text-xl font-bold text-slate-800">{{ number_format($summary['total_rows'], 0, ',', '.') }}</p>
                    </div>
                    <div class="rounded-lg border border-emerald-200 bg-emerald-50 p-3">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-emerald-600">Siap Diimpor</p>
                        <p class="text-xl font-bold text-emerald-800">{{ number_format($summary['valid_rows'], 0, ',', '.') }}</p>
                    </div>
                    <div class="rounded-lg border border-gray-200 p-3">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Baris Error</p>
                        <p class="text-xl font-bold text-red-600">{{ number_format($summary['error_rows'], 0, ',', '.') }}</p>
                    </div>
                    <div class="rounded-lg border border-gray-200 p-3">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Catatan / Pemetaan</p>
                        <p class="text-xl font-bold text-amber-600">{{ number_format($summary['warning_rows'], 0, ',', '.') }}</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('mustahiks.migrate.import') }}"
                    x-data='{
                        selection: @json($defaultSelection),
                        get count() { return Object.values(this.selection).filter(Boolean).length },
                        selectAll(checked) { Object.keys(this.selection).forEach(k => this.selection[k] = checked) }
                    }'>
                    @csrf
                    <input type="hidden" name="selected_json" :value="JSON.stringify(Object.keys(selection).filter(k => selection[k]))">

                    <div class="overflow-x-auto border border-gray-200 rounded-lg" style="max-height: 34rem;">
                        <table class="w-full text-xs">
                            <thead class="sticky top-0 bg-gray-50 z-10">
                                <tr class="text-gray-500 uppercase text-[10px] tracking-wider border-b border-gray-200">
                                    <th class="px-3 py-2.5 text-center w-10">
                                        <input type="checkbox" checked @change="selectAll($event.target.checked)"
                                            class="rounded border-gray-300 text-emerald-600 focus:ring-emerald-500">
                                    </th>
                                    <th class="px-3 py-2.5 text-left">Baris</th>
                                    <th class="px-3 py-2.5 text-left">NRM / NIK</th>
                                    <th class="px-3 py-2.5 text-left">Nama &amp; Kontak</th>
                                    <th class="px-3 py-2.5 text-left">Wilayah</th>
                                    <th class="px-3 py-2.5 text-left">Asnaf / Status</th>
                                    <th class="px-3 py-2.5 text-left">Validasi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 bg-white">
                                @foreach ($rows as $row)
                                    @php
                                        $rowValid = $row['errors'] === [];
                                    @endphp
                                    <tr class="{{ $rowValid ? '' : 'bg-red-50/70' }}">
                                        <td class="px-3 py-2.5 text-center align-top">
                                            <input type="checkbox" value="{{ $row['row_number'] }}"
                                                x-model="selection['{{ $row['row_number'] }}']"
                                                @disabled(! $rowValid)
                                                class="rounded border-gray-300 text-emerald-600 focus:ring-emerald-500 disabled:opacity-30">
                                        </td>
                                        <td class="px-3 py-2.5 font-mono text-gray-400 align-top">{{ $row['row_number'] }}</td>
                                        <td class="px-3 py-2.5 align-top">
                                            @if ($row['nrm'])
                                                <span class="font-mono font-semibold text-gray-700">{{ $row['nrm'] }}</span>
                                            @elseif (! empty($row['predicted_nrm']))
                                                <span class="font-mono font-semibold text-gray-700">{{ $row['predicted_nrm'] }}</span>
                                                <span class="block text-[10px] text-sky-700">otomatis 35713001+NIK</span>
                                            @else
                                                <span class="font-mono font-semibold text-gray-700">NRM Otomatis</span>
                                            @endif
                                            <span class="block font-mono text-[11px] text-gray-500">{{ $row['nik'] ?: '-' }}</span>
                                        </td>
                                        <td class="px-3 py-2.5 align-top">
                                            <span class="font-semibold text-gray-800">{{ $row['nama'] ?: '-' }}</span>
                                            @if ($row['no_hp'])
                                                <span class="block text-[11px] text-gray-500">{{ $row['no_hp'] }}</span>
                                            @endif
                                        </td>
                                        <td class="px-3 py-2.5 align-top text-gray-600">
                                            @if ($row['alamat'])
                                                <span class="block text-gray-800">{{ $row['alamat'] }}</span>
                                            @endif
                                            @if ($row['rt'] || $row['rw'])
                                                <span class="block text-[11px] text-gray-500">RT {{ $row['rt'] ?: '-' }} / RW {{ $row['rw'] ?: '-' }}</span>
                                            @endif
                                            <span>{{ $row['kelurahan'] ?? '-' }}</span>
                                            @if ($row['kecamatan'])
                                                <span class="block text-[11px] text-gray-400">{{ $row['kecamatan'] }}</span>
                                            @endif
                                        </td>
                                        <td class="px-3 py-2.5 align-top">
                                            <span class="inline-block px-2 py-0.5 rounded bg-slate-100 text-[10px] font-semibold uppercase text-slate-700">
                                                {{ $row['kategori'] ?? '-' }}
                                            </span>
                                            @if ($row['desil'])
                                                <span class="text-[11px] text-gray-500 ml-1">Desil {{ $row['desil'] }}</span>
                                            @endif
                                            <span class="block text-[10px] text-gray-400 uppercase mt-0.5">{{ $row['status'] ?? '-' }}</span>
                                            @if (! empty($row['tgl_registrasi']))
                                                <span class="block text-[10px] text-gray-400 mt-0.5">Reg: {{ \Carbon\Carbon::parse($row['tgl_registrasi'])->format('d/m/Y') }}</span>
                                            @endif
                                        </td>
                                        <td class="px-3 py-2.5 align-top">
                                            @if ($rowValid && $row['warnings'] === [])
                                                <span class="inline-block px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 text-[10px] font-semibold">Valid</span>
                                            @endif
                                            @foreach ($row['errors'] as $error)
                                                <p class="text-red-600 mt-0.5">{{ $error }}</p>
                                            @endforeach
                                            @foreach ($row['warnings'] as $warning)
                                                <p class="text-amber-600 mt-0.5">{{ $warning }}</p>
                                            @endforeach
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
                        <p class="text-xs text-gray-600">
                            Terpilih: <span class="font-bold text-emerald-700" x-text="count"></span> baris mustahik siap diimpor.
                        </p>
                        @if ($summary['valid_rows'] > 0)
                            <button type="submit"
                                class="px-5 py-2.5 bg-emerald-700 hover:bg-emerald-600 text-white rounded-md text-xs font-bold uppercase tracking-widest transition">
                                Impor Mustahik Terpilih
                            </button>
                        @endif
                    </div>
                </form>
            @endif
        </div>
    </div>
</x-app-layout>
