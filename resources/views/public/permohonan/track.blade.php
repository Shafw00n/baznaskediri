<x-landing-layout
    title="Tracking Permohonan | BAZNAS Kota Kediri"
    metaDescription="Cek status permohonan bantuan ZIS Anda di BAZNAS Kota Kediri secara online."
    :settings="$settings"
>

    {{-- ═══════════════════════════════════════════════════════════════
         HERO — TRACKING
    ═══════════════════════════════════════════════════════════════ --}}
    <section class="relative bg-gradient-to-br from-emerald-950 via-emerald-900 to-emerald-700 overflow-hidden">
        <div class="absolute inset-0 dot-pattern-dark"></div>
        <div class="relative max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-16 lg:py-20 text-center">
            <div class="inline-flex items-center px-4 py-1.5 rounded-full bg-emerald-600/40 border border-emerald-500/40 text-emerald-200 text-xs font-bold uppercase tracking-widest mb-4">
                Status Permohonan
            </div>
            <h1 class="font-display font-extrabold text-3xl lg:text-4xl text-white">Lacak Permohonan Anda</h1>
            <p class="mt-3 text-emerald-100 text-base">Nomor pengajuan: <strong class="font-mono text-white">{{ $permohonan->reference_number }}</strong></p>
        </div>
    </section>

    <section class="py-16 bg-slate-50 dark:bg-neutral-900/60">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
            @if (session('success'))
                <div class="mb-6 p-4 bg-emerald-100 dark:bg-emerald-900/40 border border-emerald-300 dark:border-emerald-800 text-emerald-800 dark:text-emerald-300 rounded-2xl text-sm flex items-start gap-3">
                    <i class="ti ti-circle-check text-xl shrink-0 mt-0.5"></i>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if ($permohonan->rejection_reason)
                <div class="mb-6 p-4 bg-red-100 dark:bg-red-900/40 border border-red-300 dark:border-red-800 text-red-800 dark:text-red-300 rounded-2xl text-sm flex items-start gap-3">
                    <i class="ti ti-alert-triangle text-xl shrink-0 mt-0.5"></i>
                    <span><strong>Catatan penolakan:</strong> {{ $permohonan->rejection_reason }}</span>
                </div>
            @endif

            {{-- Progress --}}
            <div class="reveal bg-white dark:bg-neutral-900 rounded-3xl border border-slate-200 dark:border-neutral-700 shadow-lg p-6 sm:p-8 mb-6">
                <h2 class="font-display font-bold text-lg text-slate-900 dark:text-neutral-100 mb-6 flex items-center gap-2">
                    <i class="ti ti-progress-check text-xl text-emerald-600 dark:text-emerald-400"></i>
                    Alur Verifikasi
                </h2>
                <ol class="space-y-4">
                    @php
                        $flow = ['pending_verifikasi' => 'Menunggu Verifikasi', 'verified' => 'Terverifikasi', 'approved' => 'Disetujui', 'processed' => 'Diproses'];
                        $order = array_keys($flow);
                        $idx = array_search($permohonan->status->value, $order, true);
                        $currentIdx = $idx === false ? -1 : $idx;
                    @endphp
                    @foreach ($flow as $key => $label)
                        @php $i = array_search($key, $order, true); $done = $i <= $currentIdx; @endphp
                        <li class="flex items-center gap-3 {{ $done ? '' : 'opacity-60' }}">
                            <span class="w-8 h-8 rounded-full flex-shrink-0 flex items-center justify-center {{ $done ? 'bg-emerald-600 text-white' : 'bg-slate-200 dark:bg-slate-700 text-slate-500 dark:text-neutral-400' }}">
                                @if ($done)
                                    <i class="ti ti-check text-base"></i>
                                @else
                                    <span class="text-xs font-bold">{{ $i + 1 }}</span>
                                @endif
                            </span>
                            <span class="text-sm font-semibold {{ $done ? 'text-emerald-800 dark:text-emerald-300' : 'text-slate-500 dark:text-neutral-400' }}">{{ $label }}</span>
                            @if ($i === $currentIdx)
                                <span class="ml-auto px-2.5 py-1 rounded-full bg-emerald-100 dark:bg-emerald-900/40 text-emerald-700 dark:text-emerald-300 text-[10px] font-bold uppercase tracking-wider">Status Saat Ini</span>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </div>

            {{-- Detail --}}
            <div class="reveal bg-white dark:bg-neutral-900 rounded-3xl border border-slate-200 dark:border-neutral-700 shadow-lg p-6 sm:p-8" style="transition-delay:0.1s">
                <h2 class="font-display font-bold text-lg text-slate-900 dark:text-neutral-100 mb-5 flex items-center gap-2">
                    <i class="ti ti-file-text text-xl text-emerald-600 dark:text-emerald-400"></i>
                    Detail Permohonan
                </h2>
                <dl class="space-y-3 text-sm">
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-500 dark:text-neutral-400 flex items-center gap-1.5"><i class="ti ti-hash text-base"></i>Nomor Pengajuan</dt>
                        <dd class="font-mono font-semibold text-slate-900 dark:text-neutral-100 text-right">{{ $permohonan->reference_number }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-500 dark:text-neutral-400 flex items-center gap-1.5"><i class="ti ti-user text-base"></i>Nama</dt>
                        <dd class="font-semibold text-slate-900 dark:text-neutral-100 text-right">{{ $permohonan->nama }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-500 dark:text-neutral-400 flex items-center gap-1.5"><i class="ti ti-id-badge-2 text-base"></i>NIK</dt>
                        <dd class="font-mono font-semibold text-slate-900 dark:text-neutral-100 text-right">{{ $permohonan->nik }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-500 dark:text-neutral-400 flex items-center gap-1.5"><i class="ti ti-heart-handshake text-base"></i>Program</dt>
                        <dd class="font-semibold text-slate-900 dark:text-neutral-100 text-right">{{ $permohonan->program?->nama ?? '-' }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-500 dark:text-neutral-400 flex items-center gap-1.5"><i class="ti ti-calendar text-base"></i>Tanggal Pengajuan</dt>
                        <dd class="font-semibold text-slate-900 dark:text-neutral-100 text-right">{{ $permohonan->created_at->translatedFormat('d F Y, H:i') }}</dd>
                    </div>
                    @if ($permohonan->files)
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-500 dark:text-neutral-400 flex items-center gap-1.5"><i class="ti ti-file-upload text-base"></i>Dokumen Pendukung</dt>
                        <dd class="font-semibold text-slate-900 dark:text-neutral-100 text-right">{{ count($permohonan->files) }} file terkirim</dd>
                    </div>
                    @endif
                </dl>
            </div>

            <div class="mt-8 flex flex-wrap justify-center gap-4">
                <a href="{{ route('landing') }}"
                   class="px-6 py-3 bg-white dark:bg-neutral-900 border border-slate-300 dark:border-neutral-700 text-slate-700 dark:text-neutral-300 font-semibold text-sm rounded-2xl hover:bg-slate-50 dark:hover:bg-neutral-800 transition-all inline-flex items-center gap-2">
                    <i class="ti ti-home text-base"></i>
                    Kembali ke Beranda
                </a>
                <a href="{{ route('public.permohonan.create') }}"
                   class="px-6 py-3 bg-emerald-700 hover:bg-emerald-600 text-white font-semibold text-sm rounded-2xl shadow-lg shadow-emerald-900/20 transition-all inline-flex items-center gap-2">
                    <i class="ti ti-file-text text-base"></i>
                    Ajukan Permohonan Baru
                </a>
            </div>
        </div>
    </section>

</x-landing-layout>