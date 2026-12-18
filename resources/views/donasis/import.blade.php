<x-app-layout>
    <x-slot name="title">
        {{ __('Import Penghimpunan (Kas Masuk) Excel') }}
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
                        <h2 class="text-lg font-bold text-gray-900">Import Excel Penghimpunan (Kas Masuk)</h2>
                        <p class="mt-1 text-sm text-gray-500">
                            Unggah rekap penerimaan ZIS menggunakan format standar penghimpunan BAZNAS.
                            Satu baris Excel boleh berisi beberapa jenis dana sekaligus (`zakat`, `zakat fitrah`, `ist`, `istt`, `dskl`, `fidyah`).
                        </p>
                    </div>
                    <a href="{{ route('donasis.import.template') }}"
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-700 hover:bg-emerald-100 text-xs font-bold transition">
                        <i class="ti ti-download text-base"></i> Download Format Template (.xlsx)
                    </a>
                </div>

                <div class="mb-6 rounded-xl border border-slate-200 bg-slate-50/70 p-4 text-xs text-slate-600 space-y-1.5">
                    <p class="font-bold text-slate-800">Ketentuan Format Kolom:</p>
                    <p>1. Kolom utama: <code class="bg-white px-1.5 py-0.5 rounded border border-slate-200">No, tgl_transaksi, NPWZ, nama, NIK, No HP, zakat, zakat fitrah, ist, istt, dskl, fidyah, Keterangan, Periode</code>.</p>
                    <p>2. Kolom <code class="bg-white px-1 rounded border border-slate-200">tgl_transaksi</code>, <code class="bg-white px-1 rounded border border-slate-200">NPWZ</code>, <code class="bg-white px-1 rounded border border-slate-200">NIK</code>, <code class="bg-white px-1 rounded border border-slate-200">No HP</code>, dan <code class="bg-white px-1 rounded border border-slate-200">Periode</code> pada template sudah diformat <strong>Text</strong> agar angka panjang tidak berubah menjadi <code class="bg-white px-1 rounded border border-slate-200">+14</code> dan format tanggal/periode tetap konsisten saat migrasi ke SIMBA.</p>
                    <p>3. <strong>NPWZ &amp; NIK bersifat opsional</strong>: jika `NPWZ` terisi atau `NIK` cocok dengan muzaki terdaftar, transaksi otomatis terhubung. Jika belum terdaftar, sistem otomatis mendaftarkan muzaki baru &amp; menerbitkan NPWZ.</p>
                    <p>4. Batas aman per file: <strong>maksimal 5.000 baris</strong>, ukuran file <strong>maksimal 5 MB</strong>, format <strong>.xlsx</strong>.</p>
                </div>

                <form method="POST" action="{{ route('donasis.import.preview') }}" enctype="multipart/form-data"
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
                    <input type="hidden" name="selected_json" :value="JSON.stringify(Object.keys(selection).filter(k => selection[k]))">
                    <label for="excel_file"
                        class="block cursor-pointer rounded-xl border-2 border-dashed border-emerald-300 bg-emerald-50/50 p-8 text-center transition"
                        :class="dragging ? 'border-emerald-500 bg-emerald-100' : ''"
                        @dragover.prevent="dragging = true"
                        @dragleave.prevent="dragging = false"
                        @drop.prevent="onDrop($event)">
                        <i class="ti ti-file-spreadsheet text-4xl text-emerald-600"></i>
                        <p class="mt-2 text-sm font-semibold text-gray-700">Seret &amp; letakkan file Excel Penghimpunan (.xlsx) di sini</p>
                        <p class="mt-1 text-xs text-gray-500">atau klik tombol di bawah untuk memilih file</p>
                        <span class="mt-3 inline-flex items-center px-4 py-2 bg-emerald-700 text-white rounded-md text-xs font-semibold uppercase tracking-widest hover:bg-emerald-600 transition">
                            <i class="ti ti-upload mr-1.5 text-sm"></i> Pilih File Excel
                        </span>
                        <p x-show="fileName" x-cloak class="mt-3 text-xs font-bold text-emerald-700" x-text="'Dipilih: ' + fileName"></p>
                    </label>
                    <input x-ref="fileInput" type="file" id="excel_file" name="excel_file" accept=".xlsx" required
                        class="hidden" @change="onPick($event)">

                    <div class="mt-5 flex items-center gap-2">
                        <x-primary-button>{{ __('Proses & Pratinjau') }}</x-primary-button>
                        <a href="{{ route('donasis.index') }}">
                            <x-secondary-button type="button">{{ __('Kembali') }}</x-secondary-button>
                        </a>
                    </div>
                </form>
            @else
                @php
                    $summary = $preview['summary'];
                    $rows = $preview['rows'];
                    $validRows = $rows->filter(fn (array $r) => $r['errors'] === [] && $r['items'] !== []);
                    $defaultSelection = $validRows->mapWithKeys(fn (array $r) => [(string) $r['row_number'] => true]);
                    $rowTotals = $validRows->mapWithKeys(fn (array $r) => [(string) $r['row_number'] => (float) $r['total']]);
                    $newMuzakiRows = $validRows->filter(fn (array $r) => ! $r['npwz_known'])->count();
                    $dupCount = $validRows->sum(fn (array $r) => collect($r['items'])->where('duplikat', true)->count());
                @endphp

                <div class="flex flex-wrap justify-between items-center gap-3 mb-5">
                    <div>
                        <h2 class="text-lg font-bold text-gray-900">Pratinjau Import Penghimpunan</h2>
                        <p class="text-xs text-gray-500">File: <span class="font-semibold">{{ $preview['file_name'] }}</span></p>
                    </div>
                    <a href="{{ route('donasis.import') }}">
                        <x-secondary-button type="button">{{ __('Upload Ulang') }}</x-secondary-button>
                    </a>
                </div>

                @if ($preview['duplicate_batch'])
                    <div class="mb-4 px-4 py-3 bg-amber-50 border border-amber-300 text-amber-800 rounded-lg text-xs">
                        <strong>Perhatian:</strong> File dengan isi identik ini pernah diunggah pada
                        {{ $preview['duplicate_batch']->created_at->format('d/m/Y H:i') }}. Periksa centang di bawah agar tidak terjadi pencatatan ganda.
                    </div>
                @endif

                @if ($newMuzakiRows > 0 || $dupCount > 0)
                    <div class="mb-4 px-4 py-3 bg-sky-50 border border-sky-200 text-sky-900 rounded-lg text-xs space-y-1">
                        @if ($newMuzakiRows > 0)
                            <p><strong>{{ $newMuzakiRows }}</strong> penyumbang belum tercatat — sistem akan otomatis membuatkan data Muzaki &amp; NPWZ baru saat disimpan.</p>
                        @endif
                        @if ($dupCount > 0)
                            <p class="text-amber-700"><strong>{{ $dupCount }}</strong> item terdeteksi mirip dengan transaksi yang sudah ada (tanggal, muzaki, jenis, dan nominal sama).</p>
                        @endif
                    </div>
                @endif

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-5">
                    <div class="rounded-lg border border-gray-200 p-3">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Baris Valid</p>
                        <p class="text-xl font-bold text-emerald-700">{{ number_format($summary['valid_rows'], 0, ',', '.') }}</p>
                    </div>
                    <div class="rounded-lg border border-gray-200 p-3">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Total Transaksi</p>
                        <p class="text-xl font-bold text-slate-800">{{ number_format($summary['total_transactions'], 0, ',', '.') }}</p>
                    </div>
                    <div class="rounded-lg border border-gray-200 p-3">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Baris Error</p>
                        <p class="text-xl font-bold text-red-600">{{ number_format($summary['error_rows'], 0, ',', '.') }}</p>
                    </div>
                    <div class="rounded-lg border border-emerald-200 bg-emerald-50 p-3">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-emerald-600">Total Nominal</p>
                        <p class="text-xl font-bold text-emerald-800">Rp {{ number_format($summary['total_amount'], 0, ',', '.') }}</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('donasis.import.commit') }}"
                    x-data='{
                        selection: @json($defaultSelection),
                        totals: @json($rowTotals),
                        get count() { return Object.values(this.selection).filter(Boolean).length },
                        get sum() { return Object.entries(this.selection).filter(([k, v]) => v).reduce((s, [k]) => s + (this.totals[k] ?? 0), 0) },
                        selectAll(checked) { Object.keys(this.totals).forEach(k => this.selection[k] = checked) }
                    }'>
                    @csrf
                    <input type="hidden" name="selected_json" :value="JSON.stringify(Object.keys(selection).filter(k => selection[k]))">

                    <div class="mb-4 grid grid-cols-1 sm:grid-cols-2 gap-4 rounded-xl border border-gray-200 bg-gray-50/70 p-4">
                        <div>
                            <label for="metode" class="block text-xs font-bold text-gray-700 mb-1">Metode Pembayaran Default</label>
                            <select id="metode" name="metode" class="w-full rounded-md border-gray-300 text-xs focus:border-emerald-500 focus:ring-emerald-500">
                                <option value="">— Kosongkan / Sesuai Keterangan —</option>
                                @foreach ($metodeOptions as $val => $lbl)
                                    <option value="{{ $val }}">{{ $lbl }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="status_mode" class="block text-xs font-bold text-gray-700 mb-1">Status Transaksi Setelah Diimpor</label>
                            @if ($canVerify)
                                <select id="status_mode" name="status_mode" class="w-full rounded-md border-gray-300 text-xs focus:border-emerald-500 focus:ring-emerald-500">
                                    <option value="approved" selected>Langsung Disetujui (Approved — Masuk Laporan)</option>
                                    <option value="pending">Menunggu Verifikasi (Pending)</option>
                                </select>
                            @else
                                <input type="hidden" name="status_mode" value="pending">
                                <p class="text-xs text-gray-600 pt-1.5">Menunggu Verifikasi Admin (hak akses Anda hanya mencatat transaksi).</p>
                            @endif
                        </div>
                    </div>

                    <div class="overflow-x-auto border border-gray-200 rounded-lg" style="max-height: 34rem;">
                        <table class="w-full text-xs">
                            <thead class="sticky top-0 bg-gray-50 z-10">
                                <tr class="text-gray-500 uppercase text-[10px] tracking-wider border-b border-gray-200">
                                    <th class="px-3 py-2.5 text-center w-10">
                                        <input type="checkbox" checked @change="selectAll($event.target.checked)"
                                            class="rounded border-gray-300 text-emerald-600 focus:ring-emerald-500">
                                    </th>
                                    <th class="px-3 py-2.5 text-left">Baris</th>
                                    <th class="px-3 py-2.5 text-left">NPWZ / Status Muzaki</th>
                                    <th class="px-3 py-2.5 text-left">Nama</th>
                                    <th class="px-3 py-2.5 text-left">Tanggal</th>
                                    <th class="px-3 py-2.5 text-left">Rincian Dana</th>
                                    <th class="px-3 py-2.5 text-right">Total</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 bg-white">
                                @foreach ($rows as $row)
                                    @php
                                        $rowValid = $row['errors'] === [] && $row['items'] !== [];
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
                                            <span class="font-mono font-semibold text-gray-700">{{ $row['npwz'] ?: ($row['muzaki_npwz'] ?? 'Otomatis') }}</span>
                                            @if ($row['npwz_known'])
                                                <span class="mt-0.5 block text-[10px] font-semibold text-emerald-700">Terdaftar: {{ $row['muzaki_nama'] }}</span>
                                            @else
                                                <span class="mt-0.5 block text-[10px] font-semibold text-sky-700">
                                                    {{ ($row['npwz'] ?? '') === '' ? 'Muzaki baru — NPWZ otomatis' : 'NPWZ baru — dibuat otomatis' }}
                                                </span>
                                            @endif
                                        </td>
                                        <td class="px-3 py-2.5 align-top">
                                            <span class="font-semibold text-gray-800">{{ $row['nama'] ?: '-' }}</span>
                                            @foreach ($row['errors'] as $error)
                                                <p class="text-red-600 mt-0.5">{{ $error }}</p>
                                            @endforeach
                                            @foreach ($row['warnings'] as $warning)
                                                <p class="text-amber-600 mt-0.5">{{ $warning }}</p>
                                            @endforeach
                                        </td>
                                        <td class="px-3 py-2.5 text-gray-600 align-top">
                                            {{ $row['tanggal'] ? \Illuminate\Support\Carbon::parse($row['tanggal'])->format('d/m/Y') : '-' }}
                                            @if ($row['periode'])
                                                <span class="block text-[10px] text-gray-400">{{ $row['periode'] }}</span>
                                            @endif
                                        </td>
                                        <td class="px-3 py-2.5 align-top">
                                            <div class="flex flex-wrap gap-1.5">
                                                @foreach ($row['items'] as $item)
                                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-slate-100 text-[10px] font-semibold text-slate-700">
                                                        {{ \App\Enums\JenisDanaEnum::tryFrom($item['jenis'])?->label() ?? $item['jenis'] }}:
                                                        Rp {{ number_format($item['jumlah'], 0, ',', '.') }}
                                                        @if ($item['duplikat'])
                                                            <span class="text-amber-700 font-bold">(duplikat?)</span>
                                                        @endif
                                                    </span>
                                                @endforeach
                                            </div>
                                        </td>
                                        <td class="px-3 py-2.5 text-right font-bold text-gray-900 align-top">
                                            Rp {{ number_format($row['total'], 0, ',', '.') }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
                        <p class="text-xs text-gray-600">
                            Terpilih: <span class="font-bold text-emerald-700" x-text="count"></span> baris
                            &bull; Total: <span class="font-bold text-emerald-700">Rp <span x-text="sum.toLocaleString('id-ID')"></span></span>
                        </p>
                        <button type="submit"
                            class="px-5 py-2.5 bg-emerald-700 hover:bg-emerald-600 text-white rounded-md text-xs font-bold uppercase tracking-widest transition">
                            Impor Transaksi Terpilih
                        </button>
                    </div>
                </form>
            @endif
        </div>
    </div>
</x-app-layout>
