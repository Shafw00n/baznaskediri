<x-app-layout>
    <x-slot name="title">
        {{ __('Arsip Surat & Permohonan — Administrasi Surat dan Umum') }}
    </x-slot>

    <div class="space-y-5" x-data="{ showOnlineModal: false }">
        {{-- Header --}}
        <div class="rounded-2xl border border-slate-200 dark:border-neutral-800 bg-white dark:bg-neutral-900 p-5 shadow-sm">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <span class="inline-flex items-center rounded-md bg-emerald-50 dark:bg-emerald-950/50 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-emerald-700 dark:text-emerald-300">
                        Administrasi Surat dan Umum
                    </span>
                    <h2 class="mt-1 text-lg font-bold text-slate-800 dark:text-neutral-100">Arsip Surat Masuk, Surat Keluar &amp; Surat Permohonan</h2>
                    <p class="mt-0.5 text-xs text-slate-500 dark:text-neutral-400">
                        Pencatatan agenda surat masuk/keluar serta arsip surat permohonan (input manual langsung di kantor maupun ditarik dari permohonan online).
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    @can('create', \App\Models\SuratMasuk::class)
                        <a href="{{ route('admin.administrasi.arsip-surat.import') }}"
                            class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 dark:border-neutral-700 bg-white dark:bg-neutral-800 px-3.5 py-2 text-xs font-semibold text-slate-700 dark:text-neutral-200 hover:bg-slate-50 dark:hover:bg-neutral-700 transition">
                            Impor Excel
                        </a>
                    @endcan
                    @if (auth()->user()?->hasPermission(\App\Enums\PermissionEnum::EXPORT_DATA))
                        <a href="{{ route('admin.administrasi.arsip-surat.export') }}"
                            class="inline-flex items-center gap-1.5 rounded-xl border border-emerald-200 dark:border-emerald-800 bg-emerald-50 dark:bg-emerald-950/40 px-3.5 py-2 text-xs font-semibold text-emerald-800 dark:text-emerald-300 hover:bg-emerald-100 transition">
                            Ekspor Excel (.xlsx)
                        </a>
                    @endif
                    @can('create', \App\Models\SuratMasuk::class)
                        @if ($tab === 'surat_masuk')
                            <a href="{{ route('admin.administrasi.arsip-surat.masuk.create') }}"
                                class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-700 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-emerald-800 transition">
                                + Catat Surat Masuk
                            </a>
                        @elseif ($tab === 'surat_keluar')
                            <a href="{{ route('admin.administrasi.arsip-surat.keluar.create') }}"
                                class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-700 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-emerald-800 transition">
                                + Catat Surat Keluar
                            </a>
                        @else
                            <button type="button" @click="showOnlineModal = true"
                                class="inline-flex items-center gap-1.5 rounded-xl border border-amber-300 bg-amber-50 px-3.5 py-2 text-xs font-semibold text-amber-800 hover:bg-amber-100 transition">
                                Tarik dari Online ({{ $onlinePermohonans->count() }})
                            </button>
                            <a href="{{ route('admin.administrasi.arsip-surat.permohonan.create') }}"
                                class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-700 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-emerald-800 transition">
                                + Input Manual Kantor
                            </a>
                        @endif
                    @endcan
                </div>
            </div>

            {{-- Tab Navigation --}}
            <div class="mt-5 flex flex-wrap gap-2 border-t border-slate-100 dark:border-neutral-800 pt-4">
                <a href="{{ route('admin.administrasi.arsip-surat.index', ['tab' => 'surat_masuk']) }}"
                    class="inline-flex items-center gap-2 rounded-xl px-4 py-2 text-xs font-bold transition
                           {{ $tab === 'surat_masuk' ? 'bg-emerald-800 text-white shadow-sm' : 'bg-slate-100 dark:bg-neutral-800 text-slate-600 dark:text-neutral-300 hover:bg-slate-200 dark:hover:bg-neutral-700' }}">
                    <span>Surat Masuk</span>
                    <span class="rounded-full px-2 py-0.5 text-[10px] tabular-nums {{ $tab === 'surat_masuk' ? 'bg-white/20 text-white' : 'bg-white dark:bg-neutral-700 text-slate-700 dark:text-neutral-200' }}">{{ $counts['surat_masuk'] }}</span>
                </a>
                <a href="{{ route('admin.administrasi.arsip-surat.index', ['tab' => 'surat_keluar']) }}"
                    class="inline-flex items-center gap-2 rounded-xl px-4 py-2 text-xs font-bold transition
                           {{ $tab === 'surat_keluar' ? 'bg-emerald-800 text-white shadow-sm' : 'bg-slate-100 dark:bg-neutral-800 text-slate-600 dark:text-neutral-300 hover:bg-slate-200 dark:hover:bg-neutral-700' }}">
                    <span>Surat Keluar</span>
                    <span class="rounded-full px-2 py-0.5 text-[10px] tabular-nums {{ $tab === 'surat_keluar' ? 'bg-white/20 text-white' : 'bg-white dark:bg-neutral-700 text-slate-700 dark:text-neutral-200' }}">{{ $counts['surat_keluar'] }}</span>
                </a>
                <a href="{{ route('admin.administrasi.arsip-surat.index', ['tab' => 'permohonan']) }}"
                    class="inline-flex items-center gap-2 rounded-xl px-4 py-2 text-xs font-bold transition
                           {{ $tab === 'permohonan' ? 'bg-emerald-800 text-white shadow-sm' : 'bg-slate-100 dark:bg-neutral-800 text-slate-600 dark:text-neutral-300 hover:bg-slate-200 dark:hover:bg-neutral-700' }}">
                    <span>Surat Permohonan</span>
                    <span class="rounded-full px-2 py-0.5 text-[10px] tabular-nums {{ $tab === 'permohonan' ? 'bg-white/20 text-white' : 'bg-white dark:bg-neutral-700 text-slate-700 dark:text-neutral-200' }}">{{ $counts['permohonan'] }}</span>
                </a>
            </div>
        </div>

        {{-- Ringkasan Rekap Proposal pada Tab Permohonan (sesuai sheet DB) --}}
        @if ($tab === 'permohonan' && $permohonanSummary)
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
                <div class="rounded-2xl border border-slate-200 dark:border-neutral-800 bg-white dark:bg-neutral-900 p-4">
                    <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Total Proposal</p>
                    <p class="mt-1 text-2xl font-extrabold text-slate-800 dark:text-neutral-100 tabular-nums">{{ $permohonanSummary['total'] }}</p>
                </div>
                <div class="rounded-2xl border border-emerald-200 dark:border-emerald-900/60 bg-emerald-50/50 dark:bg-emerald-950/20 p-4">
                    <p class="text-[11px] font-semibold uppercase tracking-wide text-emerald-700 dark:text-emerald-400">Selesai (Sudah)</p>
                    <p class="mt-1 text-2xl font-extrabold text-emerald-800 dark:text-emerald-300 tabular-nums">{{ $permohonanSummary['selesai'] }}</p>
                </div>
                <div class="rounded-2xl border border-sky-200 dark:border-sky-900/60 bg-sky-50/50 dark:bg-sky-950/20 p-4">
                    <p class="text-[11px] font-semibold uppercase tracking-wide text-sky-700 dark:text-sky-400">In Progress</p>
                    <p class="mt-1 text-2xl font-extrabold text-sky-800 dark:text-sky-300 tabular-nums">{{ $permohonanSummary['in_progress'] }}</p>
                </div>
                <div class="rounded-2xl border border-indigo-200 dark:border-indigo-900/60 bg-indigo-50/50 dark:bg-indigo-950/20 p-4">
                    <p class="text-[11px] font-semibold uppercase tracking-wide text-indigo-700 dark:text-indigo-400">Need Approval</p>
                    <p class="mt-1 text-2xl font-extrabold text-indigo-800 dark:text-indigo-300 tabular-nums">{{ $permohonanSummary['need_approval'] }}</p>
                </div>
                <div class="rounded-2xl border border-amber-200 dark:border-amber-900/60 bg-amber-50/50 dark:bg-amber-950/20 p-4">
                    <p class="text-[11px] font-semibold uppercase tracking-wide text-amber-700 dark:text-amber-400">Pending</p>
                    <p class="mt-1 text-2xl font-extrabold text-amber-800 dark:text-amber-300 tabular-nums">{{ $permohonanSummary['pending'] }}</p>
                </div>
                <div class="rounded-2xl border border-slate-200 dark:border-neutral-800 bg-white dark:bg-neutral-900 p-4">
                    <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Dari Online</p>
                    <p class="mt-1 text-2xl font-extrabold text-slate-800 dark:text-neutral-100 tabular-nums">{{ $permohonanSummary['dari_online'] }}</p>
                </div>
            </div>
        @endif

        {{-- Filter & Tabel --}}
        <div class="rounded-2xl border border-slate-200 dark:border-neutral-800 bg-white dark:bg-neutral-900 p-5 shadow-sm">
            <form method="GET" action="{{ route('admin.administrasi.arsip-surat.index') }}" class="mb-4 flex flex-wrap items-center gap-2">
                <input type="hidden" name="tab" value="{{ $tab }}">
                <input type="text" name="q" value="{{ $q }}"
                    placeholder="{{ $tab === 'surat_masuk' ? 'Cari no. surat / asal / perihal...' : ($tab === 'surat_keluar' ? 'Cari no. surat / tujuan / perihal...' : 'Cari nama / NIK / HP / no. proposal...') }}"
                    class="w-full sm:w-72 rounded-xl border-slate-300 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">

                @if ($tab === 'permohonan')
                    <select name="program" class="rounded-xl border-slate-300 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                        <option value="">Semua Program</option>
                        @foreach (\App\Models\SuratPermohonan::programOptions() as $prog)
                            <option value="{{ $prog }}" @selected($programFilter === $prog)>{{ $prog }}</option>
                        @endforeach
                    </select>
                    <select name="status" class="rounded-xl border-slate-300 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                        <option value="">Semua Keterangan</option>
                        @foreach (\App\Models\SuratPermohonan::keteranganOptions() as $st)
                            <option value="{{ $st }}" @selected($statusFilter === $st)>{{ $st }}</option>
                        @endforeach
                    </select>
                @else
                    <select name="status" class="rounded-xl border-slate-300 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                        <option value="">Semua Status</option>
                        <option value="SUDAH" @selected($statusFilter === 'SUDAH')>SUDAH</option>
                        <option value="BELUM" @selected($statusFilter === 'BELUM')>BELUM</option>
                    </select>
                @endif

                <button type="submit" class="rounded-xl bg-slate-800 dark:bg-emerald-700 px-4 py-2 text-xs font-semibold text-white hover:bg-slate-900 transition">
                    Filter
                </button>
                @if ($q !== '' || $statusFilter !== '' || $programFilter !== '')
                    <a href="{{ route('admin.administrasi.arsip-surat.index', ['tab' => $tab]) }}"
                        class="rounded-xl border border-slate-200 dark:border-neutral-700 px-3 py-2 text-xs font-medium text-slate-600 dark:text-neutral-300 hover:bg-slate-50">
                        Reset
                    </a>
                @endif
            </form>

            {{-- Tab 1: Surat Masuk --}}
            @if ($tab === 'surat_masuk' && $suratMasuks)
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 dark:divide-neutral-800 text-xs">
                        <thead class="bg-slate-50 dark:bg-neutral-800/60">
                            <tr>
                                <th class="px-3 py-3 text-left font-bold uppercase text-slate-500">Agenda</th>
                                <th class="px-3 py-3 text-left font-bold uppercase text-slate-500">Tgl Terima</th>
                                <th class="px-3 py-3 text-left font-bold uppercase text-slate-500">No. Surat &amp; Pengirim</th>
                                <th class="px-3 py-3 text-left font-bold uppercase text-slate-500">Perihal / Disposisi</th>
                                <th class="px-3 py-3 text-left font-bold uppercase text-slate-500">Pengaju / Kontak</th>
                                <th class="px-3 py-3 text-left font-bold uppercase text-slate-500">Status &amp; Berkas</th>
                                <th class="px-3 py-3 text-right font-bold uppercase text-slate-500">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-neutral-800">
                            @forelse ($suratMasuks as $row)
                                <tr class="hover:bg-slate-50/70 dark:hover:bg-neutral-800/40">
                                    <td class="px-3 py-3 font-mono font-bold text-slate-700 dark:text-neutral-200">{{ $row->no_agenda ?? '-' }}</td>
                                    <td class="px-3 py-3 whitespace-nowrap text-slate-600 dark:text-neutral-300">
                                        {{ $row->tanggal_penerimaan?->format('d/m/Y') ?? '-' }}
                                        @if ($row->tanggal_surat)
                                            <span class="block text-[10px] text-slate-400">Surat: {{ $row->tanggal_surat->format('d/m/Y') }}</span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-3">
                                        <div class="font-semibold text-slate-800 dark:text-neutral-100">{{ $row->asal_surat }}</div>
                                        <div class="font-mono text-[11px] text-slate-500">{{ $row->no_surat ?: '-' }}</div>
                                    </td>
                                    <td class="px-3 py-3 max-w-xs">
                                        <div class="font-medium text-slate-800 dark:text-neutral-100">{{ $row->perihal }}</div>
                                        @if ($row->keterangan_disposisi)
                                            <div class="mt-0.5 text-[11px] text-amber-700 dark:text-amber-400">Disposisi: {{ $row->keterangan_disposisi }}</div>
                                        @endif
                                    </td>
                                    <td class="px-3 py-3">
                                        <div>{{ $row->yang_mengajukan ?: '-' }}</div>
                                        @if ($row->no_hp)
                                            <div class="text-[11px] text-slate-400">{{ $row->no_hp }}</div>
                                        @endif
                                    </td>
                                    <td class="px-3 py-3 whitespace-nowrap space-y-1">
                                        <span class="inline-block rounded-full px-2 py-0.5 text-[10px] font-bold {{ $row->status_proses === 'SUDAH' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                            {{ $row->status_proses }}
                                        </span>
                                        <div class="flex flex-wrap gap-1.5">
                                            @if ($row->berkas_file)
                                                <a href="{{ \Illuminate\Support\Facades\URL::signedRoute('file.download', ['path' => $row->berkas_file]) }}" target="_blank" class="text-emerald-700 font-semibold hover:underline">Lihat Scan</a>
                                            @endif
                                            @if ($row->link_berkas)
                                                <a href="{{ $row->link_berkas }}" target="_blank" rel="noopener noreferrer" class="text-sky-700 font-semibold hover:underline">Link</a>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-3 py-3 whitespace-nowrap text-right">
                                        <div class="inline-flex items-center gap-1">
                                            @can('update', $row)
                                                <a href="{{ route('admin.administrasi.arsip-surat.masuk.edit', $row) }}" class="rounded-lg bg-amber-500 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-amber-600">Edit</a>
                                            @endcan
                                            @can('delete', $row)
                                                <form method="POST" action="{{ route('admin.administrasi.arsip-surat.masuk.destroy', $row) }}" class="inline"
                                                    onsubmit="confirmDelete(this, 'Hapus Surat Masuk ini?'); return false;">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="rounded-lg bg-red-600 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-red-700">Hapus</button>
                                                </form>
                                            @endcan
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="px-4 py-8 text-center text-slate-400">Belum ada data surat masuk.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="mt-4">{{ $suratMasuks->links() }}</div>

            {{-- Tab 2: Surat Keluar --}}
            @elseif ($tab === 'surat_keluar' && $suratKeluars)
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 dark:divide-neutral-800 text-xs">
                        <thead class="bg-slate-50 dark:bg-neutral-800/60">
                            <tr>
                                <th class="px-3 py-3 text-left font-bold uppercase text-slate-500">Agenda</th>
                                <th class="px-3 py-3 text-left font-bold uppercase text-slate-500">Tgl Keluar</th>
                                <th class="px-3 py-3 text-left font-bold uppercase text-slate-500">Nomor Surat</th>
                                <th class="px-3 py-3 text-left font-bold uppercase text-slate-500">Tujuan</th>
                                <th class="px-3 py-3 text-left font-bold uppercase text-slate-500">Perihal</th>
                                <th class="px-3 py-3 text-left font-bold uppercase text-slate-500">Status &amp; Berkas</th>
                                <th class="px-3 py-3 text-right font-bold uppercase text-slate-500">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-neutral-800">
                            @forelse ($suratKeluars as $row)
                                <tr class="hover:bg-slate-50/70 dark:hover:bg-neutral-800/40">
                                    <td class="px-3 py-3 font-mono font-bold text-slate-700 dark:text-neutral-200">{{ $row->no_agenda ?? '-' }}</td>
                                    <td class="px-3 py-3 whitespace-nowrap text-slate-600 dark:text-neutral-300">{{ $row->tanggal_surat_keluar?->format('d/m/Y') ?? '-' }}</td>
                                    <td class="px-3 py-3 font-mono font-semibold text-emerald-800 dark:text-emerald-300 whitespace-nowrap">{{ $row->no_surat }}</td>
                                    <td class="px-3 py-3 font-medium text-slate-800 dark:text-neutral-100">{{ $row->tujuan }}</td>
                                    <td class="px-3 py-3 max-w-sm text-slate-700 dark:text-neutral-200">{{ $row->perihal }}</td>
                                    <td class="px-3 py-3 whitespace-nowrap space-y-1">
                                        <span class="inline-block rounded-full px-2 py-0.5 text-[10px] font-bold {{ $row->status_proses === 'SUDAH' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                            {{ $row->status_proses }}
                                        </span>
                                        <div class="flex flex-wrap gap-1.5">
                                            @if ($row->berkas_file)
                                                <a href="{{ \Illuminate\Support\Facades\URL::signedRoute('file.download', ['path' => $row->berkas_file]) }}" target="_blank" class="text-emerald-700 font-semibold hover:underline">Lihat Scan</a>
                                            @endif
                                            @if ($row->link_berkas)
                                                <a href="{{ $row->link_berkas }}" target="_blank" rel="noopener noreferrer" class="text-sky-700 font-semibold hover:underline">Link</a>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-3 py-3 whitespace-nowrap text-right">
                                        <div class="inline-flex items-center gap-1">
                                            @can('update', $row)
                                                <a href="{{ route('admin.administrasi.arsip-surat.keluar.edit', $row) }}" class="rounded-lg bg-amber-500 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-amber-600">Edit</a>
                                            @endcan
                                            @can('delete', $row)
                                                <form method="POST" action="{{ route('admin.administrasi.arsip-surat.keluar.destroy', $row) }}" class="inline"
                                                    onsubmit="confirmDelete(this, 'Hapus Surat Keluar ini?'); return false;">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="rounded-lg bg-red-600 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-red-700">Hapus</button>
                                                </form>
                                            @endcan
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="px-4 py-8 text-center text-slate-400">Belum ada data surat keluar.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="mt-4">{{ $suratKeluars->links() }}</div>

            {{-- Tab 3: Surat Permohonan --}}
            @elseif ($permohonans)
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 dark:divide-neutral-800 text-xs">
                        <thead class="bg-slate-50 dark:bg-neutral-800/60">
                            <tr>
                                <th class="px-3 py-3 text-left font-bold uppercase text-slate-500">No. Prop</th>
                                <th class="px-3 py-3 text-left font-bold uppercase text-slate-500">Tgl / Sumber</th>
                                <th class="px-3 py-3 text-left font-bold uppercase text-slate-500">Pemohon &amp; Mustahik Diusulkan</th>
                                <th class="px-3 py-3 text-left font-bold uppercase text-slate-500">Program &amp; Jenis Bantuan</th>
                                <th class="px-3 py-3 text-right font-bold uppercase text-slate-500">Nominal</th>
                                <th class="px-3 py-3 text-left font-bold uppercase text-slate-500">Progres &amp; Berkas</th>
                                <th class="px-3 py-3 text-right font-bold uppercase text-slate-500">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-neutral-800">
                            @forelse ($permohonans as $row)
                                <tr class="hover:bg-slate-50/70 dark:hover:bg-neutral-800/40">
                                    <td class="px-3 py-3 font-mono font-bold text-slate-700 dark:text-neutral-200">{{ $row->no_proposal ?? '-' }}</td>
                                    <td class="px-3 py-3 whitespace-nowrap">
                                        <div>{{ $row->tanggal_masuk?->format('d/m/Y') ?? '-' }}</div>
                                        @if ($row->permohonan_id)
                                            <span class="mt-0.5 inline-block rounded bg-sky-100 px-1.5 py-0.5 text-[10px] font-bold text-sky-800">Online Web</span>
                                        @else
                                            <span class="mt-0.5 inline-block rounded bg-slate-100 dark:bg-neutral-800 px-1.5 py-0.5 text-[10px] font-semibold text-slate-600 dark:text-neutral-300">Manual Kantor</span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-3">
                                        <div class="font-bold text-slate-800 dark:text-neutral-100">{{ $row->nama_diusulkan }}</div>
                                        <div class="text-[11px] text-slate-500">
                                            Pemohon: {{ $row->nama_pemohon ?: '-' }}
                                            @if ($row->nama_instansi) &middot; {{ $row->nama_instansi }} @endif
                                        </div>
                                        @if ($row->nik || $row->no_hp)
                                            <div class="text-[10px] font-mono text-slate-400">
                                                {{ $row->nik ? 'NIK '.$row->nik : '' }} {{ $row->no_hp ? '· '.$row->no_hp : '' }}
                                            </div>
                                        @endif
                                    </td>
                                    <td class="px-3 py-3 max-w-xs">
                                        <span class="inline-block rounded bg-emerald-50 px-2 py-0.5 text-[10px] font-bold text-emerald-700">{{ $row->kategori_proposal }}</span>
                                        <div class="mt-1 font-semibold text-slate-800 dark:text-neutral-100">{{ $row->program_nama ?: '-' }}</div>
                                        <div class="text-[11px] text-slate-500">{{ $row->jenis_proposal ?: '-' }}</div>
                                    </td>
                                    <td class="px-3 py-3 whitespace-nowrap text-right font-semibold text-slate-800 dark:text-neutral-100">
                                        {{ $row->nominal ? 'Rp '.number_format((float) $row->nominal, 0, ',', '.') : '-' }}
                                    </td>
                                    <td class="px-3 py-3 whitespace-nowrap space-y-1">
                                        <div class="flex items-center gap-1">
                                            <span class="rounded-full px-2 py-0.5 text-[10px] font-bold {{ $row->status_selesai === 'SUDAH' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                                {{ $row->status_selesai }}
                                            </span>
                                            <span class="text-[11px] font-semibold text-slate-600 dark:text-neutral-300">{{ $row->keterangan }}</span>
                                        </div>
                                        @if ($row->tanggal_realisasi)
                                            <div class="text-[10px] text-slate-400">Ket/Realisasi: {{ $row->tanggal_realisasi }}</div>
                                        @endif
                                        <div class="flex gap-1.5">
                                            @if ($row->berkas_file)
                                                <a href="{{ \Illuminate\Support\Facades\URL::signedRoute('file.download', ['path' => $row->berkas_file]) }}" target="_blank" class="text-emerald-700 font-semibold hover:underline">Lihat Scan</a>
                                            @endif
                                            @if ($row->link_berkas)
                                                <a href="{{ $row->link_berkas }}" target="_blank" rel="noopener noreferrer" class="text-sky-700 font-semibold hover:underline">Link</a>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-3 py-3 whitespace-nowrap text-right">
                                        <div class="inline-flex items-center gap-1">
                                            @can('update', $row)
                                                <a href="{{ route('admin.administrasi.arsip-surat.permohonan.edit', $row) }}" class="rounded-lg bg-amber-500 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-amber-600">Edit</a>
                                            @endcan
                                            @can('delete', $row)
                                                <form method="POST" action="{{ route('admin.administrasi.arsip-surat.permohonan.destroy', $row) }}" class="inline"
                                                    onsubmit="confirmDelete(this, 'Hapus arsip permohonan ini?'); return false;">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="rounded-lg bg-red-600 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-red-700">Hapus</button>
                                                </form>
                                            @endcan
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="px-4 py-8 text-center text-slate-400">Belum ada arsip surat permohonan.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="mt-4">{{ $permohonans->links() }}</div>
            @endif
        </div>

        {{-- Modal Tarik Data dari Permohonan Online --}}
        @if ($tab === 'permohonan')
            <div x-show="showOnlineModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
                <div @click.outside="showOnlineModal = false" class="w-full max-w-2xl rounded-2xl bg-white dark:bg-neutral-900 p-6 shadow-2xl border border-slate-200 dark:border-neutral-800 max-h-[85vh] flex flex-col">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-neutral-800">
                        <div>
                            <h3 class="text-base font-bold text-slate-800 dark:text-neutral-100">Tarik Data Permohonan Online ke Arsip</h3>
                            <p class="text-xs text-slate-500">Daftar pengajuan bantuan mustahik dari portal/website online yang belum masuk ke arsip surat permohonan.</p>
                        </div>
                        <button type="button" @click="showOnlineModal = false" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100">&times;</button>
                    </div>

                    <div class="mt-4 flex-1 overflow-y-auto divide-y divide-slate-100 dark:divide-neutral-800">
                        @forelse ($onlinePermohonans as $online)
                            <div class="flex items-center justify-between gap-3 py-3">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2">
                                        <span class="font-mono text-[11px] font-bold text-emerald-700">{{ $online->reference_number }}</span>
                                        <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-semibold text-slate-600">{{ $online->status->label() }}</span>
                                    </div>
                                    <div class="mt-0.5 text-sm font-bold text-slate-800 dark:text-neutral-100 truncate">{{ $online->nama }}</div>
                                    <div class="text-xs text-slate-500">
                                        {{ $online->program?->nama ?? '-' }} &middot; NIK: {{ $online->nik ?: '-' }} &middot; Rp {{ number_format((float) ($online->nominal_disetujui ?? $online->nominal_pengajuan ?? 0), 0, ',', '.') }}
                                    </div>
                                </div>
                                <form method="POST" action="{{ route('admin.administrasi.arsip-surat.permohonan.pull-online') }}" class="shrink-0">
                                    @csrf
                                    <input type="hidden" name="permohonan_id" value="{{ $online->id }}">
                                    <button type="submit" class="rounded-xl bg-emerald-700 px-3.5 py-2 text-xs font-semibold text-white hover:bg-emerald-800 transition">
                                        Tarik ke Arsip
                                    </button>
                                </form>
                            </div>
                        @empty
                            <p class="py-8 text-center text-xs text-slate-400">Seluruh pengajuan online saat ini sudah ditarik ke arsip surat permohonan (atau belum ada pengajuan baru).</p>
                        @endforelse
                    </div>
                </div>
            </div>
        @endif
    </div>
</x-app-layout>
