<x-landing-layout
    title="Tanda Terima Pembayaran ZIS | BAZNAS Kota Kediri"
    metaDescription="Tanda terima pembayaran ZIS resmi BAZNAS Kota Kediri."
    :settings="$settings"
>

    <section class="py-16 bg-slate-50 dark:bg-neutral-900/60 min-h-[85vh] flex items-center justify-center">
        <div class="max-w-xl w-full mx-auto px-4 sm:px-6">

            @php
                $isApproved = $donasi->status === \App\Enums\DonationStatusEnum::APPROVED;
                $isPending = $donasi->status === \App\Enums\DonationStatusEnum::PENDING;
            @endphp

            <div class="bg-white dark:bg-neutral-900 rounded-3xl border border-slate-200 dark:border-neutral-800 shadow-xl overflow-hidden print:shadow-none print:border-none">

                {{-- Header Kwitansi / Bukti Setor --}}
                <div class="bg-gradient-to-r {{ $isApproved ? 'from-emerald-800 to-emerald-700' : ($isPending ? 'from-amber-700 to-amber-600' : 'from-rose-800 to-rose-700') }} p-6 sm:p-8 text-white text-center relative">
                    <div class="w-16 h-16 rounded-2xl bg-white/10 backdrop-blur-md mx-auto flex items-center justify-center text-3xl mb-3 border border-white/20">
                        @if($isApproved)
                            <i class="ti ti-check text-emerald-300"></i>
                        @elseif($isPending)
                            <i class="ti ti-clock text-amber-200"></i>
                        @else
                            <i class="ti ti-x text-rose-200"></i>
                        @endif
                    </div>
                    <span class="inline-block px-3 py-1 rounded-full bg-white/15 text-white text-xs font-bold uppercase tracking-wider mb-2">
                        Bukti Setoran ZIS
                    </span>
                    <h1 class="font-display font-extrabold text-2xl">
                        @if($isApproved)
                            Alhamdulillah, Pembayaran Berhasil!
                        @elseif($isPending)
                            Menunggu Konfirmasi Pembayaran
                        @else
                            Pembayaran Dibatalkan / Kedaluwarsa
                        @endif
                    </h1>
                    <p class="text-white/85 text-xs mt-1">
                        @if($isApproved)
                            Semoga Allah memberkahi harta yang Anda tunaikan dan menjadikannya pembersih jiwa.
                        @elseif($isPending)
                            Transaksi Anda telah tercatat dan sedang menunggu penyelesaian atau verifikasi pembayaran.
                        @else
                            Transaksi ini tidak diselesaikan atau ditolak. Anda dapat mencoba menunaikan ZIS kembali.
                        @endif
                    </p>
                </div>

                {{-- Detail Kwitansi --}}
                <div class="p-6 sm:p-8 space-y-6">

                    {{-- Nominal Box --}}
                    <div class="p-5 rounded-2xl {{ $isApproved ? 'bg-emerald-50 dark:bg-emerald-950/40 border-emerald-200 dark:border-emerald-800/60' : ($isPending ? 'bg-amber-50 dark:bg-amber-950/40 border-amber-200 dark:border-amber-800/60' : 'bg-rose-50 dark:bg-rose-950/40 border-rose-200 dark:border-rose-800/60') }} border text-center">
                        <span class="text-xs font-semibold text-slate-700 dark:text-neutral-300 block mb-1">Total Nominal ZIS</span>
                        <div class="font-display font-black text-3xl text-slate-900 dark:text-white">
                            Rp {{ number_format($donasi->jumlah, 0, ',', '.') }}
                        </div>
                        <span class="inline-block mt-2 px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $isApproved ? 'bg-emerald-200 text-emerald-900 dark:bg-emerald-900 dark:text-emerald-200' : ($isPending ? 'bg-amber-200 text-amber-900 dark:bg-amber-900 dark:text-amber-200' : 'bg-rose-200 text-rose-900 dark:bg-rose-900 dark:text-rose-200') }}">
                            @if($isApproved)
                                Status: Tercatat di Kas Masuk BAZNAS
                            @elseif($isPending)
                                Status: Menunggu Pembayaran / Verifikasi
                            @else
                                Status: Dibatalkan / Kedaluwarsa
                            @endif
                        </span>
                    </div>

                    {{-- Data Rincian --}}
                    <div class="space-y-3 text-sm">
                        <div class="flex justify-between py-2 border-b border-slate-100 dark:border-neutral-800">
                            <span class="text-slate-500 dark:text-neutral-400">No. Bukti Setor</span>
                            <span class="font-mono font-bold text-slate-800 dark:text-neutral-200">
                                {{ now()->format('d/m/y') }}/km/1/{{ str_pad($donasi->id, 7, '0', STR_PAD_LEFT) }}
                            </span>
                        </div>
                        <div class="flex justify-between py-2 border-b border-slate-100 dark:border-neutral-800">
                            <span class="text-slate-500 dark:text-neutral-400">Tanggal Transaksi</span>
                            <span class="font-medium text-slate-800 dark:text-neutral-200">
                                {{ \Carbon\Carbon::parse($donasi->tanggal)->translatedFormat('d F Y') }}
                            </span>
                        </div>
                        <div class="flex justify-between py-2 border-b border-slate-100 dark:border-neutral-800">
                            <span class="text-slate-500 dark:text-neutral-400">Nama Muzaki</span>
                            <span class="font-bold text-slate-800 dark:text-neutral-200">
                                {{ $donasi->muzaki->nama }}
                            </span>
                        </div>
                        <div class="flex justify-between py-2 border-b border-slate-100 dark:border-neutral-800">
                            <span class="text-slate-500 dark:text-neutral-400">NPWZ</span>
                            <span class="font-mono text-slate-800 dark:text-neutral-200">
                                {{ $donasi->muzaki->npwz ?? '-' }}
                            </span>
                        </div>
                        <div class="flex justify-between py-2 border-b border-slate-100 dark:border-neutral-800">
                            <span class="text-slate-500 dark:text-neutral-400">Tipe Transaksi</span>
                            <span class="font-semibold text-emerald-700 dark:text-emerald-400 text-right">
                                {{ $donasi->jenis_dana->label() }}
                            </span>
                        </div>
                        <div class="flex justify-between py-2 border-b border-slate-100 dark:border-neutral-800">
                            <span class="text-slate-500 dark:text-neutral-400">Metode Bayar</span>
                            <span class="font-medium uppercase text-slate-800 dark:text-neutral-200">
                                {{ $donasi->metode ?? 'Transfer' }}
                            </span>
                        </div>
                        @if($donasi->catatan)
                        <div class="py-2 border-b border-slate-100 dark:border-neutral-800">
                            <span class="text-slate-500 dark:text-neutral-400 block text-xs mb-1">Doa / Catatan:</span>
                            <p class="italic text-xs text-slate-700 dark:text-neutral-300">"{{ $donasi->catatan }}"</p>
                        </div>
                        @endif
                    </div>

                    {{-- Tombol Aksi --}}
                    <div class="pt-4 flex flex-col sm:flex-row gap-3 print:hidden">
                        @if($isPending && $donasi->metode === \App\Enums\MetodePembayaranEnum::MIDTRANS)
                            <a href="{{ route('public.bayar-zis.success', $donasi->id) }}"
                                class="flex-1 py-3 px-4 rounded-xl bg-amber-500 hover:bg-amber-600 text-white font-bold text-sm inline-flex items-center justify-center gap-2 transition-all text-center">
                                <i class="ti ti-refresh text-base"></i> Cek Status Pembayaran
                            </a>
                        @else
                            <button type="button" onclick="window.print()"
                                class="flex-1 py-3 px-4 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-neutral-800 dark:hover:bg-neutral-700 text-slate-800 dark:text-white font-bold text-sm inline-flex items-center justify-center gap-2 transition-all">
                                <i class="ti ti-printer text-base"></i> Cetak Bukti
                            </button>
                        @endif
                        <a href="{{ route('public.bayar-zis') }}"
                            class="flex-1 py-3 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-sm inline-flex items-center justify-center gap-2 transition-all text-center">
                            <i class="ti ti-plus text-base"></i> Bayar Lagi
                        </a>
                    </div>
                    <div class="text-center print:hidden">
                        <a href="{{ route('landing') }}" class="text-xs text-slate-400 hover:text-emerald-600">
                            &larr; Kembali ke Halaman Utama
                        </a>
                    </div>

                </div>
            </div>

        </div>
    </section>

</x-landing-layout>
