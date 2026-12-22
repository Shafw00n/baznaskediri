<x-muzaki-upz-layout title="Dashboard Muzaki UPZ">

    {{-- Welcome Hero Card --}}
    <div class="relative overflow-hidden rounded-3xl bg-gradient-to-r from-emerald-800 via-emerald-700 to-teal-800 text-white p-6 sm:p-8 lg:p-10 shadow-xl mb-8">
        <div class="absolute -right-10 -bottom-10 w-64 h-64 rounded-full bg-white/10 blur-2xl pointer-events-none"></div>
        <div class="absolute top-0 right-1/4 w-48 h-48 rounded-full bg-amber-400/10 blur-2xl pointer-events-none"></div>

        <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div class="space-y-2">
                <p class="text-[11px] font-bold uppercase tracking-wider text-emerald-200">
                    {{ $muzaki?->isLembaga() ? 'Muzaki Lembaga / Bendahara UPZ' : 'Muzaki Perorangan (Mandiri)' }}
                </p>
                <h1 class="font-display font-black text-2xl sm:text-3xl lg:text-4xl">
                    Assalamu'alaikum, {{ $muzaki?->nama ?? $user->name }}!
                </h1>
                <p class="text-xs sm:text-sm text-emerald-100 max-w-xl leading-relaxed">
                    @if ($muzaki?->isLembaga())
                        Kelola penyetoran ZIS lembaga Anda serta daftarkan anggota/pegawai muslim melalui fitur Input Massal. Seluruh transaksi tercatat transparan di kas masuk BAZNAS Kota Kediri.
                    @else
                        Selamat datang di Dashboard Muzaki Pribadi. Seluruh setoran ZIS pribadi Anda tercatat secara transparan dalam pembukuan kas masuk BAZNAS Kota Kediri.
                    @endif
                </p>
                <div class="flex flex-wrap items-center gap-3 pt-2 text-xs text-emerald-200">
                    <span class="bg-black/20 px-3 py-1 rounded-lg font-mono">
                        <i class="ti ti-id-badge mr-1"></i> NPWZ: {{ $muzaki?->npwz ?? 'Dalam Proses' }}
                    </span>
                    @if ($muzaki?->lembaga_instansi)
                        <span class="bg-black/20 px-3 py-1 rounded-lg">
                            <i class="ti ti-building mr-1"></i> {{ $muzaki->lembaga_instansi }}
                        </span>
                    @endif
                </div>
            </div>

            <div class="flex flex-col sm:flex-row md:flex-col gap-2.5 shrink-0">
                <a href="{{ route('muzaki-upz.bayar') }}"
                   class="px-5 py-3 rounded-2xl bg-amber-400 hover:bg-amber-300 text-slate-900 font-bold text-sm shadow-lg shadow-amber-400/30 transition-all flex items-center justify-center gap-2">
                    <i class="ti ti-cash text-lg"></i>
                    <span>Tunaikan ZIS Sekarang</span>
                </a>
                @if ($muzaki?->isLembaga())
                    <a href="{{ route('muzaki-upz.massal.index') }}"
                       class="px-5 py-3 rounded-2xl bg-emerald-500/30 hover:bg-emerald-500/40 backdrop-blur border border-emerald-300/30 text-white font-semibold text-sm transition-all flex items-center justify-center gap-2">
                        <i class="ti ti-file-spreadsheet text-lg"></i>
                        <span>Input Massal Anggota</span>
                    </a>
                @endif
                <a href="{{ route('muzaki-upz.riwayat') }}"
                   class="px-5 py-3 rounded-2xl bg-white/15 hover:bg-white/25 backdrop-blur border border-white/20 text-white font-semibold text-sm transition-all flex items-center justify-center gap-2">
                    <i class="ti ti-receipt-2 text-lg"></i>
                    <span>Lihat Riwayat Lengkap</span>
                </a>
            </div>
        </div>
    </div>

    {{-- Metric Stat Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6 mb-8">

        {{-- Total Kas Masuk / Donasi Disetujui --}}
        <div class="bg-white dark:bg-neutral-800 rounded-3xl p-6 border border-slate-200 dark:border-neutral-700 shadow-sm relative overflow-hidden group hover:border-emerald-300 transition-all">
            <div class="flex items-center justify-between mb-4">
                <span class="text-xs font-bold text-slate-500 dark:text-neutral-400 uppercase tracking-wider">Total Donasi (Kas Masuk)</span>
                <div class="w-10 h-10 rounded-2xl bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 flex items-center justify-center text-xl">
                    <i class="ti ti-wallet"></i>
                </div>
            </div>
            <div class="font-display font-black text-2xl sm:text-3xl text-slate-900 dark:text-white">
                Rp {{ number_format($totalDonasi, 0, ',', '.') }}
            </div>
            <p class="mt-2 text-xs text-emerald-600 dark:text-emerald-400 font-semibold flex items-center gap-1">
                <i class="ti ti-circle-check text-sm"></i> Terverifikasi Masuk Kas BAZNAS
            </p>
        </div>

        {{-- Donasi Bulan Ini --}}
        <div class="bg-white dark:bg-neutral-800 rounded-3xl p-6 border border-slate-200 dark:border-neutral-700 shadow-sm relative overflow-hidden group hover:border-teal-300 transition-all">
            <div class="flex items-center justify-between mb-4">
                <span class="text-xs font-bold text-slate-500 dark:text-neutral-400 uppercase tracking-wider">Donasi Bulan Ini ({{ now()->translatedFormat('F') }})</span>
                <div class="w-10 h-10 rounded-2xl bg-teal-100 dark:bg-teal-950/60 text-teal-700 dark:text-teal-300 flex items-center justify-center text-xl">
                    <i class="ti ti-calendar-event"></i>
                </div>
            </div>
            <div class="font-display font-black text-2xl sm:text-3xl text-slate-900 dark:text-white">
                Rp {{ number_format($donasiBulanIni, 0, ',', '.') }}
            </div>
            <p class="mt-2 text-xs text-slate-500 dark:text-neutral-400">
                Penyetoran bulan berjalan
            </p>
        </div>

        {{-- Total Transaksi --}}
        <div class="bg-white dark:bg-neutral-800 rounded-3xl p-6 border border-slate-200 dark:border-neutral-700 shadow-sm relative overflow-hidden group hover:border-blue-300 transition-all">
            <div class="flex items-center justify-between mb-4">
                <span class="text-xs font-bold text-slate-500 dark:text-neutral-400 uppercase tracking-wider">Total Transaksi</span>
                <div class="w-10 h-10 rounded-2xl bg-blue-100 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 flex items-center justify-center text-xl">
                    <i class="ti ti-receipt"></i>
                </div>
            </div>
            <div class="font-display font-black text-2xl sm:text-3xl text-slate-900 dark:text-white">
                {{ $totalTransaksi }} <span class="text-base font-normal text-slate-400">kali</span>
            </div>
            <p class="mt-2 text-xs text-slate-500 dark:text-neutral-400">
                Riwayat pembayaran ZIS
            </p>
        </div>

        {{-- Menunggu Verifikasi --}}
        <div class="bg-white dark:bg-neutral-800 rounded-3xl p-6 border border-slate-200 dark:border-neutral-700 shadow-sm relative overflow-hidden group hover:border-amber-300 transition-all">
            <div class="flex items-center justify-between mb-4">
                <span class="text-xs font-bold text-slate-500 dark:text-neutral-400 uppercase tracking-wider">Menunggu Verifikasi</span>
                <div class="w-10 h-10 rounded-2xl bg-amber-100 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 flex items-center justify-center text-xl">
                    <i class="ti ti-clock-hour-4"></i>
                </div>
            </div>
            <div class="font-display font-black text-2xl sm:text-3xl text-slate-900 dark:text-white">
                {{ $pendingCount }} <span class="text-base font-normal text-slate-400">transaksi</span>
            </div>
            <p class="mt-2 text-xs text-amber-600 dark:text-amber-400 font-semibold">
                {{ $pendingCount > 0 ? 'Sedang ditinjau amil' : 'Semua transaksi terverifikasi' }}
            </p>
        </div>

    </div>

    {{-- Main Content Grid: Riwayat Kas Masuk (8 col) & Profil Singkat UPZ (4 col) --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">

        {{-- Left 2 Columns: Tabel Riwayat Kas Masuk Terbaru --}}
        <div class="lg:col-span-2 min-w-0 space-y-6">

            <div class="bg-white dark:bg-neutral-800 rounded-3xl border border-slate-200 dark:border-neutral-700 shadow-sm overflow-hidden">
                <div class="p-6 border-b border-slate-100 dark:border-neutral-700 flex items-center justify-between flex-wrap gap-2">
                    <div>
                        <h2 class="font-display font-bold text-lg text-slate-900 dark:text-white flex items-center gap-2">
                            <i class="ti ti-history text-emerald-600"></i>
                            Riwayat Kas Masuk & Verifikasi ZIS
                        </h2>
                        <p class="text-xs text-slate-500 dark:text-neutral-400 mt-0.5">
                            5 transaksi pembayaran ZIS terakhir Anda
                        </p>
                    </div>
                    <a href="{{ route('muzaki-upz.riwayat') }}"
                       class="text-xs font-bold text-emerald-700 dark:text-emerald-400 hover:text-emerald-800 inline-flex items-center gap-1">
                        Lihat Semua <i class="ti ti-arrow-right"></i>
                    </a>
                </div>

                @if ($recentDonasis->isEmpty())
                    <div class="p-12 text-center">
                        <div class="w-16 h-16 rounded-3xl bg-slate-100 dark:bg-neutral-700 text-slate-400 flex items-center justify-center text-3xl mx-auto mb-3">
                            <i class="ti ti-receipt-off"></i>
                        </div>
                        <h4 class="font-bold text-sm text-slate-800 dark:text-neutral-200">Belum Ada Riwayat Pembayaran ZIS</h4>
                        <p class="text-xs text-slate-500 dark:text-neutral-400 mt-1 max-w-sm mx-auto">
                            Anda belum memiliki riwayat pembayaran ZIS terdata. Tunaikan zakat, infaq, atau sedekah pertama Anda sekarang.
                        </p>
                        <a href="{{ route('muzaki-upz.bayar') }}"
                           class="mt-4 inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 transition-colors">
                            <i class="ti ti-plus"></i> Tunaikan ZIS Sekarang
                        </a>
                    </div>
                @else
                    <div class="sm:hidden divide-y divide-slate-100 dark:divide-neutral-700">
                        @foreach ($recentDonasis as $donasi)
                            <div class="p-4 space-y-2">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="font-bold text-xs text-slate-900 dark:text-white">
                                            {{ $donasi->jenis_dana->label() }}
                                        </p>
                                        <p class="text-[10px] text-slate-400 font-mono mt-0.5">
                                            {{ \Carbon\Carbon::parse($donasi->tanggal)->translatedFormat('d M Y') }} &middot; #{{ str_pad($donasi->id, 6, '0', STR_PAD_LEFT) }}
                                        </p>
                                        @if ($donasi->catatan)
                                            <p class="text-[10px] text-slate-400 italic truncate mt-0.5">
                                                "{{ $donasi->catatan }}"
                                            </p>
                                        @endif
                                    </div>
                                    <span class="font-display font-extrabold text-sm text-emerald-700 dark:text-emerald-400 whitespace-nowrap">
                                        Rp {{ number_format($donasi->jumlah, 0, ',', '.') }}
                                    </span>
                                </div>
                                <div class="flex items-center justify-between gap-2">
                                    <span class="uppercase font-bold text-[10px] text-slate-500 dark:text-neutral-400">
                                        {{ $donasi->metode ?? 'Transfer' }}
                                    </span>
                                    <div class="flex items-center gap-2">
                                        @if ($donasi->status === \App\Enums\DonationStatusEnum::APPROVED)
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 dark:bg-emerald-950/80 dark:text-emerald-300">
                                                <i class="ti ti-check text-xs"></i> Masuk Kas
                                            </span>
                                        @elseif ($donasi->status === \App\Enums\DonationStatusEnum::PENDING)
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 dark:bg-amber-950/80 dark:text-amber-300">
                                                <i class="ti ti-clock text-xs"></i> Pending
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-red-100 text-red-800 dark:bg-red-950/80 dark:text-red-300">
                                                <i class="ti ti-x text-xs"></i> Ditolak
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="hidden sm:block overflow-x-auto">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="bg-slate-50 dark:bg-neutral-900/60 text-slate-500 dark:text-neutral-400 font-bold uppercase tracking-wider text-[11px] border-b border-slate-100 dark:border-neutral-700">
                                    <th class="py-3.5 px-4">Tanggal</th>
                                    <th class="py-3.5 px-4">Jenis Dana</th>
                                    <th class="py-3.5 px-4 text-right">Nominal</th>
                                    <th class="py-3.5 px-4">Metode</th>
                                    <th class="py-3.5 px-4 text-center">Status Verifikasi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-neutral-700 text-slate-700 dark:text-neutral-200 font-medium">
                                @foreach ($recentDonasis as $donasi)
                                    <tr class="hover:bg-slate-50/80 dark:hover:bg-neutral-750 transition-colors">
                                        <td class="py-3.5 px-4 whitespace-nowrap">
                                            <div class="font-bold text-slate-800 dark:text-neutral-100">
                                                {{ \Carbon\Carbon::parse($donasi->tanggal)->translatedFormat('d M Y') }}
                                            </div>
                                            <span class="text-[10px] text-slate-400 font-mono">
                                                #{{ str_pad($donasi->id, 6, '0', STR_PAD_LEFT) }}
                                            </span>
                                        </td>
                                        <td class="py-3.5 px-4">
                                            <span class="font-bold text-slate-900 dark:text-white">
                                                {{ $donasi->jenis_dana->label() }}
                                            </span>
                                            @if ($donasi->catatan)
                                                <p class="text-[10px] text-slate-400 italic truncate max-w-[150px]">
                                                    "{{ $donasi->catatan }}"
                                                </p>
                                            @endif
                                        </td>
                                        <td class="py-3.5 px-4 text-right font-display font-extrabold text-sm text-emerald-700 dark:text-emerald-400 whitespace-nowrap">
                                            Rp {{ number_format($donasi->jumlah, 0, ',', '.') }}
                                        </td>
                                        <td class="py-3.5 px-4 whitespace-nowrap uppercase font-bold text-[10px] text-slate-500">
                                            {{ $donasi->metode ?? 'Transfer' }}
                                        </td>
                                        <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                            @if ($donasi->status === \App\Enums\DonationStatusEnum::APPROVED)
                                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 dark:bg-emerald-950/80 dark:text-emerald-300">
                                                    <i class="ti ti-check text-xs"></i> Masuk Kas
                                                </span>
                                            @elseif ($donasi->status === \App\Enums\DonationStatusEnum::PENDING)
                                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 dark:bg-amber-950/80 dark:text-amber-300">
                                                    <i class="ti ti-clock text-xs"></i> Pending
                                                </span>
                                            @else
                                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-red-100 text-red-800 dark:bg-red-950/80 dark:text-red-300">
                                                    <i class="ti ti-x text-xs"></i> Ditolak
                                                </span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            @if ($muzaki?->isLembaga())
                {{-- Ringkasan Batch Input Massal UPZ --}}
                <div class="bg-white dark:bg-neutral-800 rounded-3xl border border-slate-200 dark:border-neutral-700 shadow-sm overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-100 dark:border-neutral-700 flex items-center justify-between gap-2">
                        <div>
                            <h3 class="font-display font-bold text-base text-slate-900 dark:text-white flex items-center gap-2">
                                <i class="ti ti-file-spreadsheet text-emerald-600"></i>
                                Status Upload Massal Sekantor
                            </h3>
                            <p class="text-[11px] text-slate-500 dark:text-neutral-400">
                                Sinkron langsung dengan verifikasi Admin BAZNAS Kota Kediri.
                            </p>
                        </div>
                        <a href="{{ route('muzaki-upz.massal.index') }}" class="text-xs font-bold text-emerald-700 dark:text-emerald-400 hover:underline">
                            Kelola Input Massal &rarr;
                        </a>
                    </div>

                    @if ($recentBatches->isEmpty())
                        <div class="px-6 py-6 text-center text-xs text-slate-500 dark:text-neutral-400">
                            Belum ada upload massal anggota/pegawai sekantor.
                            <a href="{{ route('muzaki-upz.massal.index') }}" class="font-semibold text-emerald-700 hover:underline ml-1">Unggah file Excel di sini</a>.
                        </div>
                    @else
                        <div class="divide-y divide-slate-100 dark:divide-neutral-700">
                            @foreach ($recentBatches as $batch)
                                <div class="px-6 py-3.5 flex items-center justify-between gap-4 flex-wrap">
                                    <div>
                                        <a href="{{ route('muzaki-upz.massal.show', $batch) }}" class="text-xs font-bold text-slate-800 dark:text-white hover:text-emerald-700 hover:underline">
                                            {{ $batch->file_name }}
                                        </a>
                                        <p class="text-[11px] text-slate-400 mt-0.5">
                                            {{ $batch->created_at->format('d/m/Y H:i') }},
                                            {{ $batch->approved_count ?? 0 }} acc dari {{ $batch->total_transactions }} transaksi
                                        </p>
                                    </div>
                                    <div class="flex items-center gap-3">
                                        <span class="text-xs font-bold text-slate-800 dark:text-white tabular-nums">
                                            Rp {{ number_format((float) $batch->total_amount, 0, ',', '.') }}
                                        </span>
                                        <a href="{{ route('muzaki-upz.massal.show', $batch) }}"
                                           class="px-2.5 py-1 rounded-lg bg-emerald-50 dark:bg-emerald-950/60 text-[11px] font-semibold text-emerald-700 dark:text-emerald-300 hover:bg-emerald-100">
                                            Detail
                                        </a>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endif

            {{-- Info Bank Rekening Resmi BAZNAS --}}
            <div class="p-6 rounded-3xl bg-emerald-50/70 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800/60">
                <div class="flex items-start gap-4">
                    <div class="w-12 h-12 rounded-2xl bg-emerald-600 text-white flex items-center justify-center text-2xl shrink-0">
                        <i class="ti ti-building-bank"></i>
                    </div>
                    <div class="space-y-1">
                        <h4 class="font-bold text-sm text-slate-900 dark:text-white">Rekening Resmi ZIS BAZNAS Kota Kediri</h4>
                        <p class="text-xs text-slate-600 dark:text-neutral-300 leading-relaxed">
                            Penyetoran ZIS via transfer manual dapat ditujukan ke rekening <strong class="font-semibold">Bank Jatim</strong>: <strong class="font-mono text-emerald-800 dark:text-emerald-300">0062200855</strong> atau <strong class="font-semibold">Bank Jatim Syariah</strong>: <strong class="font-mono text-emerald-800 dark:text-emerald-300">6112010017</strong> a.n. <em>BAZNAS Kota Kediri</em>.
                        </p>
                    </div>
                </div>
            </div>

        </div>

        {{-- Right 1 Column: Data Profil Muzaki UPZ --}}
        <div class="min-w-0 space-y-6">

            <div class="bg-white dark:bg-neutral-800 rounded-3xl border border-slate-200 dark:border-neutral-700 shadow-sm p-6 space-y-5">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-neutral-700">
                    <h3 class="font-display font-bold text-sm text-slate-900 dark:text-white flex items-center gap-2">
                        <i class="ti ti-id-badge-2 text-emerald-600"></i>
                        Profil Muzaki UPZ
                    </h3>
                    <a href="{{ route('muzaki-upz.profil') }}" class="text-xs font-semibold text-emerald-700 dark:text-emerald-400 hover:underline">
                        Edit
                    </a>
                </div>

                <div class="space-y-3.5 text-xs">
                    <div>
                        <span class="text-slate-400 block text-[11px] uppercase tracking-wider font-semibold">Nama Lengkap</span>
                        <span class="font-bold text-slate-800 dark:text-white text-sm">{{ $muzaki?->nama ?? $user->name }}</span>
                    </div>

                    <div>
                        <span class="text-slate-400 block text-[11px] uppercase tracking-wider font-semibold">NPWZ (No. Pokok Wajib Zakat)</span>
                        <span class="font-mono font-bold text-emerald-700 dark:text-emerald-400 text-sm">
                            {{ $muzaki?->npwz ?? 'Belum diterbitkan' }}
                        </span>
                    </div>

                    @if ($muzaki?->lembaga_instansi)
                        <div>
                            <span class="text-slate-400 block text-[11px] uppercase tracking-wider font-semibold">Lembaga / Instansi UPZ</span>
                            <span class="font-semibold text-slate-800 dark:text-neutral-200">{{ $muzaki->lembaga_instansi }}</span>
                        </div>
                    @endif

                    @if ($muzaki?->nip)
                        <div>
                            <span class="text-slate-400 block text-[11px] uppercase tracking-wider font-semibold">NIP (Nomor Induk Pegawai)</span>
                            <span class="font-mono font-semibold text-slate-800 dark:text-neutral-200">{{ $muzaki->nip }}</span>
                        </div>
                    @endif

                    <div>
                        <span class="text-slate-400 block text-[11px] uppercase tracking-wider font-semibold">NIK (No. KTP)</span>
                        <span class="font-mono text-slate-700 dark:text-neutral-300">{{ $muzaki?->nik ?? '-' }}</span>
                    </div>

                    <div>
                        <span class="text-slate-400 block text-[11px] uppercase tracking-wider font-semibold">Email & No. WhatsApp</span>
                        <span class="text-slate-700 dark:text-neutral-300 block">{{ $user->email }}</span>
                        <span class="text-slate-700 dark:text-neutral-300 block font-mono">{{ $muzaki?->no_hp ?? '-' }}</span>
                    </div>

                    <div>
                        <span class="text-slate-400 block text-[11px] uppercase tracking-wider font-semibold">Alamat Rumah</span>
                        <span class="text-slate-700 dark:text-neutral-300 block leading-relaxed">{{ $muzaki?->alamat_rumah ?? ($muzaki?->alamat ?? '-') }}</span>
                    </div>
                </div>

                <div class="pt-2">
                    <a href="{{ route('muzaki-upz.profil') }}"
                       class="w-full py-2.5 px-4 rounded-xl border border-slate-200 dark:border-neutral-700 hover:bg-slate-50 dark:hover:bg-neutral-700 text-slate-700 dark:text-neutral-200 font-bold text-xs flex items-center justify-center gap-1.5 transition-colors">
                        <i class="ti ti-edit"></i> Perbarui Data Profil
                    </a>
                </div>
            </div>

            {{-- Layanan Bantuan / Help Desk --}}
            <div class="bg-gradient-to-br from-amber-500/10 to-amber-600/5 rounded-3xl p-6 border border-amber-200 dark:border-amber-900/40 text-xs space-y-2">
                <div class="flex items-center gap-2 font-bold text-amber-900 dark:text-amber-300">
                    <i class="ti ti-headphones text-base"></i> Layanan Konsultasi UPZ
                </div>
                <p class="text-slate-600 dark:text-neutral-400 leading-relaxed">
                    Butuh bantuan perhitungan nishab zakat maal atau rekonsiliasi kas UPZ instansi Anda? Hubungi amil BAZNAS Kota Kediri via WhatsApp.
                </p>
                <a href="https://wa.me/6281234567890?text=Halo%20BAZNAS%20Kediri,%20saya%20Muzaki%20UPZ%20ingin%20berkonsultasi"
                   target="_blank"
                   class="inline-flex items-center gap-1.5 text-emerald-700 dark:text-emerald-400 font-bold hover:underline pt-1">
                    <i class="ti ti-brand-whatsapp text-sm"></i> Chat Layanan WhatsApp &rarr;
                </a>
            </div>

        </div>

    </div>

</x-muzaki-upz-layout>
