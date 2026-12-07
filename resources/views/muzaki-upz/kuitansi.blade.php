<x-muzaki-upz-layout title="Bukti Setor ZIS — {{ $donasi->muzaki->nama }}">

    <div class="max-w-2xl mx-auto py-4">

        {{-- Top Action Bar --}}
        <div class="mb-6 flex items-center justify-between gap-4 print:hidden">
            <a href="{{ route('muzaki-upz.riwayat') }}"
               class="text-xs font-bold text-slate-500 hover:text-emerald-700 inline-flex items-center gap-1.5 transition-colors">
                <i class="ti ti-arrow-left text-base"></i> Kembali ke Riwayat
            </a>
            <div class="flex items-center gap-2">
                <button type="button" onclick="window.print()"
                        class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs inline-flex items-center gap-1.5 shadow transition-all">
                    <i class="ti ti-printer text-base"></i> Cetak Bukti Setor
                </button>
            </div>
        </div>

        {{-- Official Bukti Setor Box --}}
        <div class="bg-white dark:bg-neutral-900 rounded-3xl border border-slate-200 dark:border-neutral-800 shadow-xl overflow-hidden print:shadow-none print:border-none print:m-0">

            {{-- Kop Surat / Header Resmi --}}
            <div class="bg-gradient-to-r from-emerald-900 via-emerald-800 to-teal-900 text-white p-6 sm:p-8 relative">
                <div class="flex items-center justify-between gap-4">
                    <div class="flex items-center gap-3.5">
                        <img src="{{ asset('img/garuda.webp') }}" alt="Garuda" class="w-14 h-14 object-contain drop-shadow">
                        <div>
                            <h2 class="font-display font-black text-xl tracking-tight leading-none text-white">
                                BAZNAS KOTA KEDIRI
                            </h2>
                            <p class="text-[11px] font-semibold text-gold-400 tracking-wider uppercase mt-1">
                                Badan Amil Zakat Nasional
                            </p>
                            <p class="text-[10px] text-emerald-200/80 mt-0.5">
                                Jl. Mayor Bismo No. 23, Semampir, Kota Kediri &bull; Telp. (0354) 682333
                            </p>
                        </div>
                    </div>
                    <div class="text-right hidden sm:block">
                        <span class="inline-block px-3 py-1 rounded-full bg-white/15 text-[10px] font-bold uppercase tracking-wider text-emerald-200 border border-white/20">
                            Lembar Muzaki
                        </span>
                    </div>
                </div>
            </div>

            {{-- Title Badge --}}
            <div class="border-b border-slate-100 dark:border-neutral-800 px-6 sm:px-8 py-4 bg-slate-50 dark:bg-neutral-850 flex items-center justify-between flex-wrap gap-2">
                <div>
                    <span class="text-xs font-black uppercase tracking-widest text-emerald-800 dark:text-emerald-400">
                        Bukti Setor Zakat, Infaq & Sedekah (BSZ)
                    </span>
                    <p class="text-[11px] text-slate-400 font-mono">
                        No: {{ now()->format('d/m/y') }}/km/1/{{ str_pad($donasi->id, 7, '0', STR_PAD_LEFT) }}
                    </p>
                </div>
                <div>
                    @if ($donasi->status === \App\Enums\DonationStatusEnum::APPROVED)
                        <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300 inline-flex items-center gap-1">
                            <i class="ti ti-circle-check"></i> Terverifikasi Masuk Kas
                        </span>
                    @elseif ($donasi->status === \App\Enums\DonationStatusEnum::PENDING)
                        <span class="px-3 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300 inline-flex items-center gap-1">
                            <i class="ti ti-clock"></i> Menunggu Verifikasi
                        </span>
                    @else
                        <span class="px-3 py-1 rounded-full text-xs font-bold bg-red-100 text-red-800 dark:bg-red-950 dark:text-red-300 inline-flex items-center gap-1">
                            <i class="ti ti-x"></i> Ditolak
                        </span>
                    @endif
                </div>
            </div>

            {{-- Detail Contents --}}
            <div class="p-6 sm:p-8 space-y-6">

                {{-- Nominal Highlight --}}
                <div class="p-5 rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 text-center">
                    <span class="text-xs font-bold text-emerald-800 dark:text-emerald-300 uppercase tracking-wider block mb-1">
                        Jumlah Pembayaran ZIS
                    </span>
                    <div class="font-display font-black text-3xl sm:text-4xl text-emerald-900 dark:text-emerald-100">
                        Rp {{ number_format($donasi->jumlah, 0, ',', '.') }}
                    </div>
                </div>

                {{-- Table Rincian Data --}}
                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-3.5 text-xs">
                    <div class="sm:col-span-2 pb-2 border-b border-slate-100 dark:border-neutral-800">
                        <dt class="text-slate-400 font-semibold uppercase text-[10px]">Nama Muzaki / Donatur</dt>
                        <dd class="font-bold text-sm text-slate-900 dark:text-white mt-0.5">
                            {{ $donasi->muzaki->nama }}
                        </dd>
                    </div>

                    <div class="pb-2 border-b border-slate-100 dark:border-neutral-800">
                        <dt class="text-slate-400 font-semibold uppercase text-[10px]">NPWZ (Nomor Pokok Wajib Zakat)</dt>
                        <dd class="font-mono font-bold text-emerald-700 dark:text-emerald-400 mt-0.5">
                            {{ $donasi->muzaki->npwz ?? '-' }}
                        </dd>
                    </div>

                    <div class="pb-2 border-b border-slate-100 dark:border-neutral-800">
                        <dt class="text-slate-400 font-semibold uppercase text-[10px]">NIK</dt>
                        <dd class="font-mono text-slate-800 dark:text-neutral-200 mt-0.5">
                            {{ $donasi->muzaki->nik ?? '-' }}
                        </dd>
                    </div>

                    @if ($donasi->muzaki->lembaga_instansi)
                        <div class="sm:col-span-2 pb-2 border-b border-slate-100 dark:border-neutral-800">
                            <dt class="text-slate-400 font-semibold uppercase text-[10px]">Unit Pengumpul Zakat (UPZ) / Instansi</dt>
                            <dd class="font-bold text-slate-800 dark:text-neutral-200 mt-0.5">
                                {{ $donasi->muzaki->lembaga_instansi }}
                                @if ($donasi->muzaki->nip)
                                    <span class="font-normal text-slate-500 font-mono"> (NIP: {{ $donasi->muzaki->nip }})</span>
                                @endif
                            </dd>
                        </div>
                    @endif

                    <div class="pb-2 border-b border-slate-100 dark:border-neutral-800">
                        <dt class="text-slate-400 font-semibold uppercase text-[10px]">Jenis ZIS</dt>
                        <dd class="font-bold text-slate-900 dark:text-white mt-0.5">
                            {{ $donasi->jenis_dana->label() }}
                        </dd>
                    </div>

                    <div class="pb-2 border-b border-slate-100 dark:border-neutral-800">
                        <dt class="text-slate-400 font-semibold uppercase text-[10px]">Tanggal Penyetoran</dt>
                        <dd class="font-semibold text-slate-800 dark:text-neutral-200 mt-0.5">
                            {{ \Carbon\Carbon::parse($donasi->tanggal)->translatedFormat('d F Y') }}
                        </dd>
                    </div>

                    <div class="pb-2 border-b border-slate-100 dark:border-neutral-800">
                        <dt class="text-slate-400 font-semibold uppercase text-[10px]">Metode Pembayaran</dt>
                        <dd class="font-bold uppercase text-slate-800 dark:text-neutral-200 mt-0.5">
                            {{ $donasi->metode ?? 'Transfer Bank' }}
                        </dd>
                    </div>

                    <div class="pb-2 border-b border-slate-100 dark:border-neutral-800">
                        <dt class="text-slate-400 font-semibold uppercase text-[10px]">Diverifikasi Oleh</dt>
                        <dd class="font-semibold text-slate-800 dark:text-neutral-200 mt-0.5">
                            {{ $donasi->verifier?->name ?? 'Amil BAZNAS Kota Kediri' }}
                        </dd>
                    </div>

                    @if ($donasi->catatan)
                        <div class="sm:col-span-2 pt-1">
                            <dt class="text-slate-400 font-semibold uppercase text-[10px]">Catatan / Niat ZIS</dt>
                            <dd class="italic text-slate-700 dark:text-neutral-300 mt-0.5">
                                "{{ $donasi->catatan }}"
                            </dd>
                        </div>
                    @endif
                </dl>

                {{-- Tanda Tangan & Pengesahan --}}
                <div class="pt-6 border-t border-slate-100 dark:border-neutral-800 grid grid-cols-2 gap-6 text-center text-xs">
                    <div>
                        <span class="text-slate-400 block text-[11px]">Muzaki / Penyetor</span>
                        <div class="h-16 flex items-center justify-center font-serif text-slate-600 italic">
                            ( Tertanda Digital )
                        </div>
                        <span class="font-bold text-slate-800 dark:text-neutral-200 block border-t border-slate-200 dark:border-neutral-700 pt-1">
                            {{ $donasi->muzaki->nama }}
                        </span>
                    </div>

                    <div>
                        <span class="text-slate-400 block text-[11px]">Amil Penerima / Kasir BAZNAS</span>
                        <div class="h-16 flex items-center justify-center text-emerald-700 font-bold text-xs">
                            <span class="border-2 border-dashed border-emerald-600 px-3 py-1 rounded-lg">
                                BAZNAS KOTA KEDIRI<br><span class="text-[9px] font-normal">KAS MASUK TERVERIFIKASI</span>
                            </span>
                        </div>
                        <span class="font-bold text-slate-800 dark:text-neutral-200 block border-t border-slate-200 dark:border-neutral-700 pt-1">
                            {{ $donasi->verifier?->name ?? 'Bagian Keuangan BAZNAS' }}
                        </span>
                    </div>
                </div>

                {{-- Footer Doa --}}
                <div class="pt-4 text-center text-[11px] text-slate-400 italic">
                    "Ajarakallahu fiima a'thaita wa baaraka fiima abqaita waja'alahu laka thahuura."<br>
                    (Semoga Allah memberikan pahala atas apa yang engkau berikan, memberkahi apa yang engkau sisakan, dan menjadikannya pembersih bagimu.)
                </div>

            </div>

        </div>

    </div>

</x-muzaki-upz-layout>
