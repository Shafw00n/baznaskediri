<x-muzaki-upz-layout title="Input Massal Kas Masuk — Muzaki UPZ">

    <div class="max-w-5xl mx-auto py-2">

        {{-- Header --}}
        <div class="mb-6">
            <h1 class="font-display font-black text-2xl sm:text-3xl text-slate-900 dark:text-white">
                Input Massal Kas Masuk
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 dark:text-neutral-400 mt-1">
                Input banyak setoran ZIS sekaligus lewat file Excel. Unduh template, isi, lalu unggah —
                data akan dikirim ke admin untuk diverifikasi sebelum masuk kas masuk.
            </p>
        </div>

        {{-- Identity Badge --}}
        <div class="bg-gradient-to-r from-emerald-800 to-teal-800 rounded-3xl p-5 text-white mb-6 shadow-md flex items-center justify-between flex-wrap gap-4">
            <div class="space-y-1">
                <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-200 block">Uploader:</span>
                <h3 class="font-bold text-base">{{ $muzaki?->nama ?? $user->name }}</h3>
                <div class="flex items-center gap-3 text-xs text-emerald-100 font-mono">
                    <span>NPWZ: {{ $muzaki?->npwz ?? '-' }}</span>
                    @if ($muzaki?->lembaga_instansi)
                        <span>&bull; {{ $muzaki->lembaga_instansi }}</span>
                    @endif
                </div>
            </div>
            <span class="px-3 py-1 rounded-full text-xs font-bold bg-white/20 text-white border border-white/20">
                Input atas nama banyak muzaki
            </span>
        </div>

        @if ($errors->any())
            <div class="mb-6 p-4 bg-red-50 dark:bg-red-950/40 border border-red-200 dark:border-red-800 text-red-800 dark:text-red-300 rounded-2xl text-xs space-y-1">
                <span class="font-bold">Mohon perbaiki berikut:</span>
                <ul class="list-disc list-inside">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($preview === null)

            {{-- ===================== STEP 1: UPLOAD ===================== --}}
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

                {{-- Panduan --}}
                <div class="lg:col-span-2 bg-white dark:bg-neutral-800 rounded-3xl border border-slate-200 dark:border-neutral-700 shadow-sm p-6 sm:p-8 space-y-5">
                    <h2 class="font-display font-extrabold text-lg text-slate-900 dark:text-white">Cara Penggunaan</h2>

                    <ol class="space-y-3.5">
                        <li class="flex gap-3">
                            <span class="shrink-0 w-7 h-7 rounded-full bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 flex items-center justify-center text-xs font-bold">1</span>
                            <div>
                                <p class="text-sm font-bold text-slate-800 dark:text-white">Unduh template Excel</p>
                                <p class="text-xs text-slate-500 dark:text-neutral-400">Kolom: No, tgl_transaksi, NPWZ (opsional), nama, NIK (opsional), No HP (opsional), zakat, zakat fitrah, ist, istt, dskl, fidyah, Keterangan, Periode.</p>
                                <a href="{{ route('muzaki-upz.massal.template') }}"
                                   class="inline-flex items-center gap-2 mt-2 px-4 py-2 rounded-xl text-xs font-bold text-emerald-700 dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-950/60 hover:bg-emerald-100 dark:hover:bg-emerald-900/60 transition-colors">
                                    <i class="ti ti-download text-base"></i> Download Template Excel
                                </a>
                            </div>
                        </li>
                        <li class="flex gap-3">
                            <span class="shrink-0 w-7 h-7 rounded-full bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 flex items-center justify-center text-xs font-bold">2</span>
                            <div>
                                <p class="text-sm font-bold text-slate-800 dark:text-white">Isi satu baris per penyumbang</p>
                                <p class="text-xs text-slate-500 dark:text-neutral-400">
                                    Tulis tanggal format <span class="font-mono font-semibold">01/10/2026</span> (kolom <span class="font-mono">tgl_transaksi</span>, <span class="font-mono">NPWZ</span>, <span class="font-mono">NIK</span>, <span class="font-mono">No HP</span>, dan <span class="font-mono">Periode</span> sudah diformat <strong>Text</strong> di template).
                                    Isi hanya kolom nominal yang sesuai — kolom lain boleh kosong. Bagi anggota/pegawai muslim baru yang belum punya NPWZ,
                                    kosongkan kolom NPWZ (lengkapi NIK/No HP bila ada) — sistem otomatis mendaftarkan anggota &amp; menerbitkan NPWZ baru.
                                </p>
                            </div>
                        </li>
                        <li class="flex gap-3">
                            <span class="shrink-0 w-7 h-7 rounded-full bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 flex items-center justify-center text-xs font-bold">3</span>
                            <div>
                                <p class="text-sm font-bold text-slate-800 dark:text-white">Unggah & periksa hasil</p>
                                <p class="text-xs text-slate-500 dark:text-neutral-400">Sistem menampilkan pratinjau tiap baris. Hilangkan centang baris yang tidak ingin dikirim.</p>
                            </div>
                        </li>
                        <li class="flex gap-3">
                            <span class="shrink-0 w-7 h-7 rounded-full bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 flex items-center justify-center text-xs font-bold">4</span>
                            <div>
                                <p class="text-sm font-bold text-slate-800 dark:text-white">Kirim ke admin</p>
                                <p class="text-xs text-slate-500 dark:text-neutral-400">Admin memverifikasi (bisa per baris) sebelum transaksi resmi masuk kas masuk BAZNAS.</p>
                            </div>
                        </li>
                    </ol>
                </div>

                {{-- Upload Form --}}
                <div class="bg-white dark:bg-neutral-800 rounded-3xl border border-slate-200 dark:border-neutral-700 shadow-sm p-6 sm:p-8 h-fit">
                    <h2 class="font-display font-extrabold text-lg text-slate-900 dark:text-white mb-4">Unggah File</h2>

                    <form method="POST" action="{{ route('muzaki-upz.massal.preview') }}" enctype="multipart/form-data" class="space-y-4">
                        @csrf
                        <input type="file" name="file" accept=".xlsx" required
                               class="w-full text-xs text-slate-500 file:mr-3 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100 dark:file:bg-emerald-950/60 dark:file:text-emerald-300">

                        <p class="text-[10px] text-slate-400">
                            Format <span class="font-mono font-semibold">.xlsx</span> hasil template, maksimal 5 MB, maksimal 5.000 baris.
                        </p>

                        <button type="submit"
                                class="w-full px-6 py-3 rounded-xl font-bold text-sm text-white bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 shadow-lg shadow-emerald-700/20 transition-all flex items-center justify-center gap-2">
                            <i class="ti ti-file-search text-base"></i>
                            <span>Proses & Pratinjau</span>
                        </button>
                    </form>
                </div>
            </div>

        @else

            {{-- ===================== STEP 2: PREVIEW + CHECKLIST ===================== --}}
            @php
                $summary = $preview['summary'];
                $validRows = $preview['rows']->filter(fn (array $r) => $r['errors'] === [] && $r['items'] !== []);
                $totalsMap = $validRows->mapWithKeys(fn (array $r) => [(string) $r['row_number'] => $r['total']]);
                $defaultSelected = $validRows->mapWithKeys(fn (array $r) => [(string) $r['row_number'] => true]);
            @endphp

            @if ($preview['duplicate_batch'])
                <div class="mb-6 p-4 bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 text-amber-800 dark:text-amber-300 rounded-2xl text-xs flex items-start gap-2">
                    <i class="ti ti-alert-triangle text-base shrink-0"></i>
                    <span>
                        File ini isinya sama dengan batch yang pernah Anda unggah pada
                        <strong>{{ $preview['duplicate_batch']->created_at->format('d/m/Y H:i') }}</strong>.
                        Pastikan bukan data dobel — cek sebelum mengirim.
                    </span>
                </div>
            @endif

            {{-- Ringkasan --}}
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3.5 mb-6">
                <div class="bg-white dark:bg-neutral-800 rounded-2xl border border-slate-200 dark:border-neutral-700 p-4">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Baris Valid</span>
                    <p class="font-display font-black text-xl text-emerald-700 dark:text-emerald-400">{{ $summary['valid_rows'] }}</p>
                </div>
                <div class="bg-white dark:bg-neutral-800 rounded-2xl border border-slate-200 dark:border-neutral-700 p-4">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Baris Bermasalah</span>
                    <p class="font-display font-black text-xl text-red-600 dark:text-red-400">{{ $summary['error_rows'] }}</p>
                </div>
                <div class="bg-white dark:bg-neutral-800 rounded-2xl border border-slate-200 dark:border-neutral-700 p-4">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Jumlah Transaksi</span>
                    <p class="font-display font-black text-xl text-slate-800 dark:text-white">{{ $summary['total_transactions'] }}</p>
                </div>
                <div class="bg-white dark:bg-neutral-800 rounded-2xl border border-slate-200 dark:border-neutral-700 p-4">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Total Nominal</span>
                    <p class="font-display font-black text-xl text-slate-800 dark:text-white">Rp {{ number_format($summary['total_amount'], 0, ',', '.') }}</p>
                </div>
            </div>

            <form method="POST" action="{{ route('muzaki-upz.massal.commit') }}"
                  x-data='{
                      totals: @js($totalsMap),
                      selection: @js($defaultSelected),
                      get count() { return Object.values(this.selection).filter(Boolean).length },
                      get sum() { return Object.entries(this.selection).filter(([k, v]) => v).reduce((s, [k]) => s + (this.totals[k] ?? 0), 0) },
                      selectAll(checked) { Object.keys(this.totals).forEach(k => this.selection[k] = checked) }
                  }'>
                @csrf
                <input type="hidden" name="selected_json" :value="JSON.stringify(Object.keys(selection).filter(k => selection[k]))">

                <div class="bg-white dark:bg-neutral-800 rounded-3xl border border-slate-200 dark:border-neutral-700 shadow-sm overflow-hidden">
                    <div class="px-5 sm:px-6 py-4 border-b border-slate-100 dark:border-neutral-700 flex items-center justify-between flex-wrap gap-3">
                        <div>
                            <h2 class="font-display font-extrabold text-base text-slate-900 dark:text-white">Pratinjau Baris</h2>
                            <p class="text-[11px] text-slate-400">File: {{ $preview['file_name'] }}</p>
                        </div>
                        <div class="text-xs font-bold text-slate-600 dark:text-neutral-300">
                            Terpilih: <span class="text-emerald-700 dark:text-emerald-400" x-text="count"></span> baris
                            &bull; Rp <span class="text-emerald-700 dark:text-emerald-400" x-text="sum.toLocaleString('id-ID')"></span>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-xs">
                            <thead>
                                <tr class="bg-slate-50 dark:bg-neutral-900 text-slate-500 dark:text-neutral-400 uppercase text-[10px] tracking-wider">
                                    <th class="px-3 py-2.5 text-center w-10">
                                        <input type="checkbox" checked @change="selectAll($event.target.checked)"
                                               class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                                    </th>
                                    <th class="px-3 py-2.5 text-left">Baris</th>
                                    <th class="px-3 py-2.5 text-left">NPWZ</th>
                                    <th class="px-3 py-2.5 text-left">Nama</th>
                                    <th class="px-3 py-2.5 text-left">Tanggal</th>
                                    <th class="px-3 py-2.5 text-left">Rincian</th>
                                    <th class="px-3 py-2.5 text-right">Total</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-neutral-700">
                                @foreach ($preview['rows'] as $row)
                                    @php
                                        $rowValid = $row['errors'] === [] && $row['items'] !== [];
                                    @endphp
                                    <tr class="{{ $rowValid ? '' : 'bg-red-50/60 dark:bg-red-950/20' }}">
                                        <td class="px-3 py-3 text-center align-top">
                                            <input type="checkbox" value="{{ $row['row_number'] }}"
                                                   x-model="selection['{{ $row['row_number'] }}']"
                                                   @disabled(! $rowValid)
                                                   class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500 disabled:opacity-30">
                                        </td>
                                        <td class="px-3 py-3 align-top font-mono text-slate-400">{{ $row['row_number'] }}</td>
                                        <td class="px-3 py-3 align-top">
                                            <span class="font-mono font-semibold text-slate-700 dark:text-neutral-200">{{ $row['npwz'] ?: ($row['muzaki_npwz'] ?? 'Otomatis') }}</span>
                                            @if ($row['npwz_known'])
                                                <span class="block mt-1 inline-flex px-2 py-0.5 rounded-full text-[9px] font-bold bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300">
                                                    Terdaftar: {{ $row['muzaki_nama'] }}
                                                </span>
                                            @else
                                                <span class="block mt-1 inline-flex px-2 py-0.5 rounded-full text-[9px] font-bold bg-sky-100 text-sky-800 dark:bg-sky-950/60 dark:text-sky-300">
                                                    {{ ($row['npwz'] ?? '') === '' ? 'Anggota baru — NPWZ otomatis' : 'NPWZ baru — dibuat otomatis' }}
                                                </span>
                                            @endif
                                        </td>
                                        <td class="px-3 py-3 align-top font-semibold text-slate-700 dark:text-neutral-200">{{ $row['nama'] ?: '-' }}</td>
                                        <td class="px-3 py-3 align-top text-slate-600 dark:text-neutral-300">
                                            {{ $row['tanggal'] ? \Illuminate\Support\Carbon::parse($row['tanggal'])->format('d/m/Y') : '-' }}
                                            @if ($row['periode'])
                                                <span class="block text-[10px] text-slate-400">Periode: {{ $row['periode'] }}</span>
                                            @endif
                                        </td>
                                        <td class="px-3 py-3 align-top">
                                            @if ($rowValid)
                                                <div class="space-y-1">
                                                    @foreach ($row['items'] as $item)
                                                        <div class="flex items-center gap-2 flex-wrap">
                                                            <span class="px-2 py-0.5 rounded-lg bg-slate-100 dark:bg-neutral-700 text-[10px] font-bold text-slate-600 dark:text-neutral-300">
                                                                {{ \App\Enums\JenisDanaEnum::tryFrom($item['jenis'])?->label() ?? $item['jenis'] }}
                                                            </span>
                                                            <span class="font-mono text-slate-700 dark:text-neutral-200">Rp {{ number_format($item['jumlah'], 0, ',', '.') }}</span>
                                                            @if ($item['duplikat'])
                                                                <span class="px-2 py-0.5 rounded-lg bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300 text-[9px] font-bold">
                                                                    kemungkinan duplikat
                                                                </span>
                                                            @endif
                                                        </div>
                                                    @endforeach
                                                </div>
                                            @else
                                                <ul class="list-disc list-inside text-red-600 dark:text-red-400 space-y-0.5">
                                                    @foreach ($row['errors'] as $error)
                                                        <li>{{ $error }}</li>
                                                    @endforeach
                                                </ul>
                                            @endif

                                            @if ($row['warnings'] !== [])
                                                <ul class="mt-1 text-[10px] text-amber-600 dark:text-amber-400 space-y-0.5">
                                                    @foreach ($row['warnings'] as $warning)
                                                        <li>{{ $warning }}</li>
                                                    @endforeach
                                                </ul>
                                            @endif
                                        </td>
                                        <td class="px-3 py-3 align-top text-right font-display font-bold text-slate-800 dark:text-white">
                                            {{ $row['total'] > 0 ? 'Rp '.number_format($row['total'], 0, ',', '.') : '-' }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Catatan Batch untuk Admin --}}
                <div class="mt-4 bg-white dark:bg-neutral-800 rounded-2xl border border-slate-200 dark:border-neutral-700 p-4">
                    <label for="catatan-batch" class="block text-xs font-bold text-slate-700 dark:text-neutral-200 mb-1">
                        Catatan Pengiriman untuk Admin BAZNAS (Opsional)
                    </label>
                    <input id="catatan-batch" type="text" name="catatan" value="{{ old('catatan') }}" maxlength="500"
                           placeholder="Contoh: Setoran zakat profesi pegawai muslim bulan ini via transfer Bank Jatim"
                           class="w-full rounded-xl border-slate-200 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-100 text-xs focus:border-emerald-500 focus:ring-emerald-500">
                </div>

                {{-- Actions --}}
                <div class="mt-5 flex items-center justify-between flex-wrap gap-3">
                    <a href="{{ route('muzaki-upz.massal.index') }}" class="text-xs font-semibold text-slate-500 hover:underline">
                        &larr; Upload ulang / ganti file
                    </a>
                    <button type="submit"
                            class="px-6 py-3 rounded-xl font-bold text-sm text-white bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 shadow-lg shadow-emerald-700/20 transition-all flex items-center gap-2">
                        <i class="ti ti-send text-base"></i>
                        <span>Kirim ke Admin untuk Verifikasi</span>
                    </button>
                </div>
            </form>

        @endif

        {{-- ===================== RIWAYAT BATCH ===================== --}}
        @php
            $statusStyles = [
                'pending' => 'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300',
                'partial' => 'bg-sky-100 text-sky-800 dark:bg-sky-950/60 dark:text-sky-300',
                'approved' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300',
                'rejected' => 'bg-red-100 text-red-800 dark:bg-red-950/60 dark:text-red-300',
            ];
            $statusLabels = [
                'pending' => 'Menunggu Verifikasi',
                'partial' => 'Sebagian Terverifikasi',
                'approved' => 'Selesai',
                'rejected' => 'Ditolak',
            ];
        @endphp

        <div class="mt-8 bg-white dark:bg-neutral-800 rounded-3xl border border-slate-200 dark:border-neutral-700 shadow-sm overflow-hidden">
            <div class="px-5 sm:px-6 py-4 border-b border-slate-100 dark:border-neutral-700">
                <h2 class="font-display font-extrabold text-base text-slate-900 dark:text-white">Riwayat Upload Massal</h2>
                <p class="text-[11px] text-slate-400">10 batch terakhir yang Anda unggah.</p>
            </div>

            @if ($batches->isEmpty())
                <div class="px-6 py-10 text-center text-xs text-slate-400">
                    Belum ada upload massal.
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-xs">
                        <thead>
                            <tr class="bg-slate-50 dark:bg-neutral-900 text-slate-500 dark:text-neutral-400 uppercase text-[10px] tracking-wider">
                                <th class="px-4 py-2.5 text-left">Waktu</th>
                                <th class="px-4 py-2.5 text-left">File &amp; Catatan</th>
                                <th class="px-4 py-2.5 text-right">Progres Verifikasi</th>
                                <th class="px-4 py-2.5 text-right">Total</th>
                                <th class="px-4 py-2.5 text-left">Status</th>
                                <th class="px-4 py-2.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-neutral-700">
                            @foreach ($batches as $batch)
                                <tr>
                                    <td class="px-4 py-3 text-slate-500 whitespace-nowrap">{{ $batch->created_at->format('d/m/Y H:i') }}</td>
                                    <td class="px-4 py-3">
                                        <div class="font-semibold text-slate-700 dark:text-neutral-200 max-w-[220px] truncate">{{ $batch->file_name }}</div>
                                        @if ($batch->catatan)
                                            <div class="text-[10px] text-slate-400 max-w-[240px] truncate">{{ $batch->catatan }}</div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right font-mono text-slate-600 dark:text-neutral-300 whitespace-nowrap">
                                        <span class="text-emerald-700 dark:text-emerald-400 font-semibold">{{ $batch->approved_count ?? 0 }} acc</span>
                                        @if (($batch->rejected_count ?? 0) > 0)
                                            <span class="text-red-600"> / {{ $batch->rejected_count }} tolak</span>
                                        @endif
                                        <span class="text-slate-400"> ({{ $batch->total_transactions }} baris)</span>
                                    </td>
                                    <td class="px-4 py-3 text-right font-display font-bold text-slate-800 dark:text-white whitespace-nowrap">Rp {{ number_format((float) $batch->total_amount, 0, ',', '.') }}</td>
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <span class="px-2.5 py-1 rounded-full text-[10px] font-bold {{ $statusStyles[$batch->status] ?? 'bg-slate-100 text-slate-600' }}">
                                            {{ $statusLabels[$batch->status] ?? $batch->status }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap">
                                        <a href="{{ route('muzaki-upz.massal.show', $batch) }}"
                                           class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-emerald-50 hover:bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 font-semibold text-[11px]">
                                            Lihat Rincian
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

    </div>

</x-muzaki-upz-layout>
