<x-app-layout>
    <x-slot name="title">
        {{ __('Migrasi Data Kas Keluar (Excel)') }}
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
                        <h2 class="text-lg font-bold text-gray-900">Migrasi / Import Excel Kas Keluar (Penyaluran)</h2>
                        <p class="mt-1 text-sm text-gray-500">
                            Unggah rekap penyaluran dari export SIMBA maupun format template bersih SIMBAZNAS (<code>.xlsx</code> / <code>.csv</code>).
                        </p>
                    </div>
                    <a href="{{ route('penyalurans.migrate.template') }}"
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-700 hover:bg-emerald-100 text-xs font-bold transition">
                        <i class="ti ti-download text-base"></i> Download Format Template (.xlsx)
                    </a>
                </div>

                <div class="mb-6 rounded-xl border border-slate-200 bg-slate-50/70 p-4 text-xs text-slate-600 space-y-1.5">
                    <p class="font-bold text-slate-800">Pemilahan Kolom &amp; Ketentuan Migrasi:</p>
                    <p>1. Kolom bersih yang dipakai sistem: <code class="bg-white px-1.5 py-0.5 rounded border border-slate-200">No, Tanggal, NRM, Mustahik, Program, Kegiatan, Asnaf, Sumber Dana, Jumlah, Keterangan</code>.</p>
                    <p>2. Kolom export mentah SIMBA yang <strong>tidak terpakai dan otomatis disaring</strong>: <code class="bg-white px-1 rounded border border-slate-200">Via</code> (sudah diwakili Sumber Dana), <code class="bg-white px-1 rounded border border-slate-200">Penerima Manfaat</code> (bernilai tetap 1), dan <code class="bg-white px-1 rounded border border-slate-200">No Transaksi</code> (dibuat otomatis oleh sistem). Prefix panjang <code>Penyaluran | Bidang ...</code> juga otomatis diringkas.</p>
                    <p>3. Kolom <code class="bg-white px-1 rounded border border-slate-200">Tanggal</code> dan <code class="bg-white px-1 rounded border border-slate-200">NRM</code> bertipe <strong>Text</strong> agar 24 digit NRM tidak berubah menjadi notasi ilmiah.</p>
                    <p>4. <strong>Syarat Tautan Mustahik</strong>: NRM pada file Kas Keluar wajib sudah terdaftar di menu Master Mustahik. Gunakan tombol <strong>Konversi ke File Bersih (.xlsx)</strong> apabila Anda ingin merapikan file export SIMBA terlebih dahulu sebelum impor.</p>
                    <p>5. Batas aman: maksimal <strong>10.000 baris</strong> per file, ukuran file maksimal <strong>5 MB</strong>.</p>
                </div>

                <form method="POST" action="{{ route('penyalurans.migrate.preview') }}" enctype="multipart/form-data"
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
                        <p class="mt-2 text-sm font-semibold text-gray-700">Seret &amp; letakkan file Excel Kas Keluar (.xlsx) atau CSV di sini</p>
                        <p class="mt-1 text-xs text-gray-500">atau klik tombol di bawah untuk memilih file</p>
                        <span class="mt-3 inline-flex items-center px-4 py-2 bg-emerald-700 text-white rounded-md text-xs font-semibold uppercase tracking-widest hover:bg-emerald-600 transition">
                            <i class="ti ti-upload mr-1.5 text-sm"></i> Pilih File Excel
                        </span>
                        <p x-show="fileName" x-cloak class="mt-3 text-xs font-bold text-emerald-700" x-text="'Dipilih: ' + fileName"></p>
                    </label>
                    <input x-ref="fileInput" type="file" id="excel_file" name="excel_file" accept=".xlsx,.csv,.txt" required
                        class="hidden" @change="onPick($event)">

                    <div class="mt-5 flex flex-wrap items-center gap-2">
                        <x-primary-button>{{ __('Proses & Pratinjau') }}</x-primary-button>
                        <button type="submit" formaction="{{ route('penyalurans.migrate.convert') }}"
                            class="inline-flex items-center gap-1.5 px-4 py-2 bg-sky-600 hover:bg-sky-700 text-white rounded-md font-semibold text-xs uppercase tracking-widest transition">
                            <i class="ti ti-transform text-sm"></i> {{ __('Konversi ke File Bersih (.xlsx)') }}
                        </button>
                        <a href="{{ route('penyalurans.index') }}">
                            <x-secondary-button type="button">{{ __('Batal') }}</x-secondary-button>
                        </a>
                    </div>
                </form>
            @else
                @php
                    $summary = $preview['summary'];
                    $rows = $preview['rows'];
                    $missingNrms = $preview['missing_nrms'] ?? [];
                    $validRows = $rows->filter(fn (array $r) => $r['errors'] === [] && ! empty($r['mustahik_id']));
                    $defaultSelectedIds = $validRows->pluck('row_number')->map(fn ($v) => (int) $v)->values()->all();
                    $errorOnlyRows = $rows->filter(fn (array $r) => $r['errors'] !== []);
                    $displayRows = $errorOnlyRows->concat($rows->filter(fn (array $r) => $r['errors'] === []))->take(250)->values();
                @endphp

                <div class="flex flex-wrap justify-between items-center gap-3 mb-5">
                    <div>
                        <h2 class="text-lg font-bold text-gray-900">Pratinjau Migrasi Kas Keluar</h2>
                        <p class="text-xs text-gray-500">File: <span class="font-semibold">{{ $preview['file_name'] }}</span></p>
                    </div>
                    <a href="{{ route('penyalurans.migrate') }}">
                        <x-secondary-button type="button">{{ __('Upload Ulang') }}</x-secondary-button>
                    </a>
                </div>

                @if (! empty($summary['ignored_columns']))
                    <div class="mb-4 px-4 py-3 bg-sky-50 border border-sky-200 text-sky-900 rounded-lg text-xs">
                        <strong>Kolom SIMBA tidak terpakai yang otomatis disingkirkan:</strong>
                        {{ implode('; ', $summary['ignored_columns']) }}.
                    </div>
                @endif

                @if ($summary['missing_master_rows'] > 0)
                    <div class="mb-4 px-4 py-3 bg-amber-50 border border-amber-300 text-amber-900 rounded-lg text-xs space-y-1.5">
                        <p>
                            <strong>Perhatian:</strong>
                            <strong>{{ number_format($summary['missing_master_rows'], 0, ',', '.') }}</strong> transaksi
                            (dari <strong>{{ number_format($summary['missing_master_unique'], 0, ',', '.') }}</strong> NRM unik)
                            belum memiliki data di <a href="{{ route('mustahiks.migrate') }}" class="underline font-bold">Master Mustahik</a> sehingga tidak dapat diimpor sebelum data mustahiknya dimasukkan.
                        </p>
                        @if ($missingNrms !== [])
                            <p class="text-[11px] text-amber-800">
                                Contoh NRM belum terdaftar:
                                @foreach (array_slice($missingNrms, 0, 5) as $mn)
                                    <span class="inline-block bg-white/80 px-1.5 py-0.5 rounded border border-amber-200 font-mono mr-1 mb-1">
                                        {{ $mn['nrm'] }} ({{ $mn['mustahik'] ?: '-' }}, {{ $mn['count'] }}x)
                                    </span>
                                @endforeach
                            </p>
                        @endif
                    </div>
                @endif

                <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 mb-5">
                    <div class="rounded-lg border border-gray-200 p-3">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Total Dibaca</p>
                        <p class="text-xl font-bold text-slate-800">{{ number_format($summary['total_rows'], 0, ',', '.') }}</p>
                    </div>
                    <div class="rounded-lg border border-emerald-200 bg-emerald-50 p-3">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-emerald-600">Siap Diimpor</p>
                        <p class="text-xl font-bold text-emerald-800">{{ number_format($summary['valid_rows'], 0, ',', '.') }}</p>
                    </div>
                    <div class="rounded-lg border border-gray-200 p-3">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Error / Belum Ada NRM</p>
                        <p class="text-xl font-bold text-red-600">{{ number_format($summary['error_rows'], 0, ',', '.') }}</p>
                    </div>
                    <div class="rounded-lg border border-gray-200 p-3">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Peringatan / Normalisasi</p>
                        <p class="text-xl font-bold text-amber-600">{{ number_format($summary['warning_rows'], 0, ',', '.') }}</p>
                    </div>
                    <div class="rounded-lg border border-emerald-200 bg-emerald-50 p-3">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-emerald-600">Nominal Siap Impor</p>
                        <p class="text-lg font-bold text-emerald-800">Rp {{ number_format($summary['valid_amount'], 0, ',', '.') }}</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('penyalurans.migrate.import') }}">
                    @csrf
                    <input type="hidden" name="selected_json" value="{{ json_encode($defaultSelectedIds) }}">

                    <div class="mb-4 grid grid-cols-1 sm:grid-cols-2 gap-4 rounded-xl border border-gray-200 bg-gray-50/70 p-4">
                        <div>
                            <label for="status_mode" class="block text-xs font-bold text-gray-700 mb-1">Status Transaksi Setelah Diimpor</label>
                            @if ($canVerify)
                                <select id="status_mode" name="status_mode" class="w-full rounded-md border-gray-300 text-xs focus:border-emerald-500 focus:ring-emerald-500">
                                    <option value="approved" selected>Langsung Disetujui (Approved — Migrasi Historis)</option>
                                    <option value="pending">Menunggu Verifikasi (Pending)</option>
                                </select>
                            @else
                                <input type="hidden" name="status_mode" value="pending">
                                <p class="text-xs text-gray-600 pt-1.5">Menunggu Verifikasi Admin (hak akses Anda hanya mencatat transaksi).</p>
                            @endif
                        </div>
                        @if ($canVerify)
                            <div class="flex flex-col justify-center">
                                <label class="inline-flex items-start gap-2 text-xs text-gray-700 cursor-pointer">
                                    <input type="checkbox" name="skip_balance_check" value="1" checked
                                        class="mt-0.5 rounded border-gray-300 text-emerald-600 focus:ring-emerald-500">
                                    <span>
                                        <span class="font-bold">Mode Migrasi Data Historis</span> — lewati pengecekan saldo kas berjalan
                                        <span class="block text-[11px] text-gray-500">
                                            Saldo kas terverifikasi saat ini: Rp {{ number_format($availableBalance ?? 0, 0, ',', '.') }}
                                        </span>
                                    </span>
                                </label>
                            </div>
                        @endif
                    </div>

                    @if ($rows->count() > $displayRows->count())
                        <p class="mb-2 text-[11px] text-gray-500">
                            Menampilkan {{ number_format($displayRows->count(), 0, ',', '.') }} baris contoh di tabel pratinjau (baris bermasalah diprioritaskan di atas),
                            sedangkan seluruh <strong>{{ number_format(count($defaultSelectedIds), 0, ',', '.') }}</strong> baris valid tetap ikut terpilih untuk diimpor.
                        </p>
                    @endif

                    <div class="overflow-x-auto border border-gray-200 rounded-lg" style="max-height: 32rem;">
                        <table class="w-full text-xs">
                            <thead class="sticky top-0 bg-gray-50 z-10">
                                <tr class="text-gray-500 uppercase text-[10px] tracking-wider border-b border-gray-200">
                                    <th class="px-3 py-2.5 text-left">Baris</th>
                                    <th class="px-3 py-2.5 text-left">Tanggal</th>
                                    <th class="px-3 py-2.5 text-left">Mustahik &amp; NRM</th>
                                    <th class="px-3 py-2.5 text-left">Program &amp; Kegiatan</th>
                                    <th class="px-3 py-2.5 text-left">Asnaf / Sumber</th>
                                    <th class="px-3 py-2.5 text-right">Jumlah</th>
                                    <th class="px-3 py-2.5 text-left">Status Validasi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 bg-white">
                                @foreach ($displayRows as $row)
                                    @php $rowValid = $row['errors'] === []; @endphp
                                    <tr class="{{ $rowValid ? '' : 'bg-red-50/70' }}">
                                        <td class="px-3 py-2.5 font-mono text-gray-400 align-top">{{ $row['row_number'] }}</td>
                                        <td class="px-3 py-2.5 whitespace-nowrap align-top">{{ $row['tanggal'] ?? '-' }}</td>
                                        <td class="px-3 py-2.5 align-top">
                                            <span class="font-semibold text-gray-800">{{ $row['mustahik'] ?: '-' }}</span>
                                            <span class="block font-mono text-[11px] text-gray-500">{{ $row['nrm'] ?: '-' }}</span>
                                        </td>
                                        <td class="px-3 py-2.5 align-top">
                                            <span class="font-semibold text-gray-700">{{ $row['kategori_program'] }}</span>
                                            <span class="block text-[11px] text-gray-500">{{ $row['jenis_bantuan'] }}</span>
                                        </td>
                                        <td class="px-3 py-2.5 align-top">
                                            <span class="inline-block px-1.5 py-0.5 rounded bg-slate-100 text-[10px] font-semibold uppercase text-slate-700">{{ $row['asnaf'] }}</span>
                                            <span class="inline-block px-1.5 py-0.5 rounded bg-emerald-50 text-[10px] font-semibold uppercase text-emerald-700">{{ $row['sumber_dana'] }}</span>
                                        </td>
                                        <td class="px-3 py-2.5 text-right font-bold whitespace-nowrap align-top">
                                            Rp {{ number_format((float) $row['jumlah'], 0, ',', '.') }}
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
                            Siap diimpor: <span class="font-bold text-emerald-700">{{ number_format(count($defaultSelectedIds), 0, ',', '.') }}</span> transaksi valid
                            (&Sigma; Rp {{ number_format($summary['valid_amount'], 0, ',', '.') }})
                        </p>
                        @if (count($defaultSelectedIds) > 0)
                            <button type="submit"
                                class="px-5 py-2.5 bg-emerald-700 hover:bg-emerald-600 text-white rounded-md text-xs font-bold uppercase tracking-widest transition">
                                Impor {{ number_format(count($defaultSelectedIds), 0, ',', '.') }} Kas Keluar Valid
                            </button>
                        @endif
                    </div>
                </form>
            @endif
        </div>
    </div>
</x-app-layout>
