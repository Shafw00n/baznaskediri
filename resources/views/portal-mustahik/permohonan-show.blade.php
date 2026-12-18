<x-mustahik-portal-layout title="Detail Pengajuan Bantuan">

    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('portal-mustahik.dashboard') }}"
           class="inline-flex items-center gap-1.5 text-sm font-semibold text-slate-600 dark:text-neutral-300 hover:text-emerald-700 dark:hover:text-emerald-400 transition-colors">
            <i class="ti ti-arrow-left text-base"></i> Kembali ke Dashboard Mustahik
        </a>
        <span class="font-mono text-xs font-bold px-3 py-1.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">
            {{ $permohonan->reference_number }}
        </span>
    </div>

    @php
        $statusVal = $permohonan->status->value;
        $rejected = $statusVal === 'rejected';
        $stepIndex = match ($statusVal) {
            'pending_verifikasi' => 0,
            'verified' => 1,
            'approved' => 2,
            'processed' => 3,
            'rejected' => 1,
            default => 0,
        };
        $steps = [
            ['Diajukan', 'Permohonan masuk ke sistem BAZNAS'],
            ['Verifikasi', 'Pemeriksaan berkas & kelayakan oleh amil'],
            ['Disetujui', 'Nominal bantuan ditetapkan oleh pimpinan'],
            ['Disalurkan', 'Bantuan diproses dan disalurkan'],
        ];
    @endphp

    @if ($rejected)
        <div class="mb-6 p-5 rounded-2xl bg-red-50 dark:bg-red-950/30 border border-red-200 dark:border-red-800 text-red-800 dark:text-red-300 flex items-start gap-3">
            <i class="ti ti-alert-triangle text-2xl shrink-0 mt-0.5"></i>
            <div>
                <h3 class="font-bold text-sm">Permohonan Bantuan Ditolak</h3>
                <p class="text-xs mt-1 leading-relaxed">
                    <strong>Alasan penolakan:</strong> {{ $permohonan->rejection_reason ?: 'Tidak memenuhi kriteria / kelengkapan berkas.' }}
                </p>
            </div>
        </div>
    @endif

    {{-- Progress Timeline Card --}}
    <div class="bg-white dark:bg-neutral-800 rounded-3xl border border-slate-200 dark:border-neutral-700 shadow-sm p-6 sm:p-8 mb-6">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
            <div>
                <h1 class="font-display font-extrabold text-xl sm:text-2xl text-slate-900 dark:text-white">
                    {{ $permohonan->program?->nama ?? 'Permohonan Bantuan ZIS' }}
                </h1>
                <p class="text-xs text-slate-500 dark:text-neutral-400 mt-1">
                    Diajukan pada {{ $permohonan->created_at?->locale('id')->translatedFormat('d F Y, H:i') }} WIB
                </p>
            </div>
            <span class="px-3.5 py-1.5 rounded-full text-xs font-bold uppercase tracking-wider {{ $rejected ? 'bg-red-100 text-red-700 dark:bg-red-950/60 dark:text-red-300' : (in_array($statusVal, ['approved', 'processed'], true) ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' : 'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300') }}">
                {{ $permohonan->status->label() }}
            </span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
            @foreach ($steps as $idx => [$title, $desc])
                @php
                    $isDone = ! $rejected && $idx <= $stepIndex;
                    $isRejectedHere = $rejected && $idx === 1;
                @endphp
                <div class="p-4 rounded-2xl border {{ $isRejectedHere ? 'border-red-300 bg-red-50/60 dark:border-red-800 dark:bg-red-950/20' : ($isDone ? 'border-emerald-300 bg-emerald-50/60 dark:border-emerald-800 dark:bg-emerald-950/20' : 'border-slate-200 dark:border-neutral-700 bg-slate-50/50 dark:bg-neutral-900/40') }}">
                    <div class="flex items-center gap-2.5 mb-2">
                        <span class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold {{ $isRejectedHere ? 'bg-red-600 text-white' : ($isDone ? 'bg-emerald-600 text-white' : 'bg-slate-200 dark:bg-neutral-700 text-slate-500 dark:text-neutral-400') }}">
                            @if ($isRejectedHere)
                                <i class="ti ti-x text-sm"></i>
                            @elseif ($isDone)
                                <i class="ti ti-check text-sm"></i>
                            @else
                                {{ $idx + 1 }}
                            @endif
                        </span>
                        <span class="font-bold text-sm {{ $isRejectedHere ? 'text-red-700 dark:text-red-300' : ($isDone ? 'text-emerald-800 dark:text-emerald-300' : 'text-slate-500 dark:text-neutral-400') }}">
                            {{ $title }}
                        </span>
                    </div>
                    <p class="text-[11px] text-slate-500 dark:text-neutral-400 leading-relaxed">{{ $desc }}</p>
                </div>
            @endforeach
        </div>
    </div>

    <div class="grid lg:grid-cols-3 gap-6">
        {{-- Detail Nominal & Keterangan --}}
        <div class="lg:col-span-2 bg-white dark:bg-neutral-800 rounded-3xl border border-slate-200 dark:border-neutral-700 shadow-sm p-6 sm:p-7 space-y-5">
            <h2 class="font-display font-bold text-base text-slate-900 dark:text-white flex items-center gap-2">
                <i class="ti ti-file-info text-lg text-emerald-600 dark:text-emerald-400"></i>
                Rincian Permohonan
            </h2>

            <div class="grid sm:grid-cols-2 gap-4">
                <div class="p-4 rounded-2xl bg-slate-50 dark:bg-neutral-900/60 border border-slate-200 dark:border-neutral-700">
                    <span class="block text-[11px] font-bold uppercase tracking-wider text-slate-400">Nominal Diajukan</span>
                    <span class="font-display font-extrabold text-xl text-slate-900 dark:text-white mt-1 block">
                        Rp {{ number_format((float) $permohonan->nominal_pengajuan, 0, ',', '.') }}
                    </span>
                </div>
                <div class="p-4 rounded-2xl bg-emerald-50/70 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-900/60">
                    <span class="block text-[11px] font-bold uppercase tracking-wider text-emerald-700 dark:text-emerald-400">Nominal Disetujui</span>
                    <span class="font-display font-extrabold text-xl text-emerald-800 dark:text-emerald-300 mt-1 block">
                        {{ $permohonan->nominal_disetujui !== null ? 'Rp ' . number_format((float) $permohonan->nominal_disetujui, 0, ',', '.') : 'Menunggu Keputusan' }}
                    </span>
                </div>
            </div>

            <dl class="divide-y divide-slate-100 dark:divide-neutral-700 text-sm">
                <div class="py-3 flex justify-between gap-4">
                    <dt class="text-slate-500 dark:text-neutral-400">Nama Pemohon</dt>
                    <dd class="font-semibold text-slate-900 dark:text-white text-right">{{ $permohonan->nama }}</dd>
                </div>
                <div class="py-3 flex justify-between gap-4">
                    <dt class="text-slate-500 dark:text-neutral-400">NIK</dt>
                    <dd class="font-mono font-semibold text-slate-900 dark:text-white text-right">{{ $permohonan->nik }}</dd>
                </div>
                <div class="py-3 flex justify-between gap-4">
                    <dt class="text-slate-500 dark:text-neutral-400">No. HP / WA</dt>
                    <dd class="font-semibold text-slate-900 dark:text-white text-right">{{ $permohonan->no_hp }}</dd>
                </div>
                <div class="py-3 flex justify-between gap-4">
                    <dt class="text-slate-500 dark:text-neutral-400">Alamat</dt>
                    <dd class="font-semibold text-slate-900 dark:text-white text-right max-w-md">
                        {{ $permohonan->alamat }}
                        @if ($permohonan->kelurahan || $permohonan->kecamatan)
                            <span class="block text-xs font-normal text-slate-500">
                                {{ trim(($permohonan->kelurahan ?? '') . ', ' . ($permohonan->kecamatan ?? ''), ', ') }}
                            </span>
                        @endif
                    </dd>
                </div>
                <div class="py-3 flex justify-between gap-4">
                    <dt class="text-slate-500 dark:text-neutral-400">Keperluan / Keterangan</dt>
                    <dd class="font-medium text-slate-800 dark:text-neutral-200 text-right max-w-md">
                        {{ $permohonan->keterangan ?: '-' }}
                    </dd>
                </div>
                @if ($permohonan->verified_at)
                    <div class="py-3 flex justify-between gap-4">
                        <dt class="text-slate-500 dark:text-neutral-400">Tanggal Verifikasi</dt>
                        <dd class="font-semibold text-slate-900 dark:text-white text-right">
                            {{ $permohonan->verified_at->locale('id')->translatedFormat('d F Y, H:i') }} WIB
                        </dd>
                    </div>
                @endif
            </dl>
        </div>

        {{-- Berkas Pendukung & Keamanan --}}
        <div class="space-y-6">
            <div class="bg-white dark:bg-neutral-800 rounded-3xl border border-slate-200 dark:border-neutral-700 shadow-sm p-6">
                <h2 class="font-display font-bold text-base text-slate-900 dark:text-white flex items-center gap-2 mb-4">
                    <i class="ti ti-paperclip text-lg text-emerald-600 dark:text-emerald-400"></i>
                    Berkas Terunggah ({{ $uploadedFiles->count() }})
                </h2>

                @if ($uploadedFiles->isEmpty())
                    <p class="text-xs text-slate-400">Tidak ada berkas terlampir.</p>
                @else
                    <ul class="space-y-2.5">
                        @foreach ($uploadedFiles as $file)
                            <li class="p-3 rounded-xl bg-slate-50 dark:bg-neutral-900/60 border border-slate-200 dark:border-neutral-700 flex items-center justify-between gap-3">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <i class="ti ti-file-check text-lg text-emerald-600 shrink-0"></i>
                                    <div class="min-w-0">
                                        <p class="text-xs font-bold text-slate-800 dark:text-white truncate">
                                            {{ strtoupper(str_replace('_', ' ', (string) ($file->file_type?->value ?? $file->file_type))) }}
                                        </p>
                                        <p class="text-[10px] text-slate-400">
                                            {{ $file->mime_type }} &middot; {{ number_format(($file->file_size ?? 0) / 1024, 0) }} KB
                                        </p>
                                    </div>
                                </div>
                                <span class="text-[10px] font-bold text-emerald-700 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-950/60 px-2 py-0.5 rounded-full">
                                    Tersimpan
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <div class="rounded-3xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200/80 dark:border-emerald-900/60 p-5 text-xs text-emerald-900 dark:text-emerald-200 space-y-2">
                <div class="font-bold flex items-center gap-1.5">
                    <i class="ti ti-shield-lock text-base text-emerald-700 dark:text-emerald-400"></i>
                    Perlindungan Data Pribadi
                </div>
                <p class="leading-relaxed">
                    Seluruh data identitas (NIK, No. HP, alamat) pada pengajuan ini dienkripsi dengan standar <strong>AES-256</strong> dan hanya dapat diakses oleh petugas verifikasi BAZNAS Kota Kediri.
                </p>
                @if ($permohonan->terms_accepted_at)
                    <p class="text-[11px] text-emerald-700 dark:text-emerald-400 font-semibold pt-1">
                        Persetujuan Syarat &amp; Ketentuan v{{ $permohonan->terms_version ?? '1.0' }} tercatat pada {{ $permohonan->terms_accepted_at->locale('id')->translatedFormat('d M Y H:i') }}.
                    </p>
                @endif
            </div>
        </div>
    </div>

</x-mustahik-portal-layout>
