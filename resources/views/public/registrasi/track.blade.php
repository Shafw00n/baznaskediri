<x-landing-layout
    title="Lacak Pendaftaran | BAZNAS Kota Kediri"
    metaDescription="Cek status pendaftaran muzaki/mustahik Anda di BAZNAS Kota Kediri."
    :settings="$settings"
>

    <section class="relative bg-gradient-to-br from-emerald-950 via-emerald-900 to-emerald-700 overflow-hidden">
        <div class="absolute inset-0 dot-pattern-dark"></div>
        <div class="relative max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-16 lg:py-20 text-center">
            <div class="inline-flex items-center px-4 py-1.5 rounded-full bg-emerald-600/40 border border-emerald-500/40 text-emerald-200 text-xs font-bold uppercase tracking-widest mb-4">
                <i class="ti ti-progress-check mr-1.5"></i> Status Pendaftaran
            </div>
            <h1 class="font-display font-extrabold text-3xl lg:text-4xl text-white">Lacak Pendaftaran Anda</h1>
            <p class="mt-3 text-emerald-100 text-base">Kode pendaftaran: <strong class="font-mono text-white">{{ $registration->kode }}</strong></p>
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

            @if ($registration->status === \App\Enums\StatusRegistrasiEnum::REJECTED)
                <div class="mb-6 p-4 bg-red-100 dark:bg-red-900/40 border border-red-300 dark:border-red-800 text-red-800 dark:text-red-300 rounded-2xl text-sm flex items-start gap-3">
                    <i class="ti ti-alert-triangle text-xl shrink-0 mt-0.5"></i>
                    <span><strong>Catatan penolakan:</strong> {{ $registration->alasan_tolak }}</span>
                </div>
            @endif

            {{-- Status --}}
            <div class="reveal bg-white dark:bg-neutral-900 rounded-3xl border border-slate-200 dark:border-neutral-700 shadow-lg p-6 sm:p-8 mb-6">
                <h2 class="font-display font-bold text-lg text-slate-900 dark:text-neutral-100 mb-6 flex items-center gap-2">
                    <i class="ti ti-progress-check text-xl text-emerald-600 dark:text-emerald-400"></i>
                    Alur Verifikasi
                </h2>
                @php
                    $status = $registration->status->value;
                @endphp
                <ol class="space-y-4">
                    @foreach ([['pending_verifikasi', 'Menunggu Verifikasi', 0], ['approved', 'Disetujui Admin', 1]] as [$key, $label, $step])
                        @php
                            $done = $status === $key
                                || $status === 'approved'
                                || ($key === 'pending_verifikasi' && $status !== 'rejected');
                            $rejectedStep = $status === 'rejected' && $key === 'pending_verifikasi';
                        @endphp
                        <li class="flex items-center gap-3 {{ $status === 'rejected' && ! $rejectedStep ? 'opacity-40' : '' }}">
                            <span class="w-8 h-8 rounded-full flex-shrink-0 flex items-center justify-center {{ $rejectedStep ? 'bg-red-600 text-white' : ($done ? 'bg-emerald-600 text-white' : 'bg-slate-200 dark:bg-slate-700 text-slate-500 dark:text-neutral-400') }}">
                                @if ($rejectedStep)
                                    <i class="ti ti-x text-base"></i>
                                @elseif ($done)
                                    <i class="ti ti-check text-base"></i>
                                @else
                                    <span class="text-xs font-bold">{{ $step + 1 }}</span>
                                @endif
                            </span>
                            <span class="text-sm font-semibold {{ $status === 'rejected' && ! $rejectedStep ? 'text-slate-400 dark:text-neutral-500' : ($done ? 'text-emerald-800 dark:text-emerald-300' : 'text-slate-500 dark:text-neutral-400') }}">
                                {{ $label }}
                                @if ($rejectedStep)
                                    <span class="text-red-600 dark:text-red-400 font-bold">(Ditolak)</span>
                                @endif
                            </span>
                            @if ($rejectedStep || $status === $key)
                                <span class="ml-auto px-2.5 py-1 rounded-full {{ $rejectedStep ? 'bg-red-100 dark:bg-red-900/40 text-red-700 dark:text-red-300' : $registration->status->badge() }} text-[10px] font-bold uppercase tracking-wider">
                                    {{ $rejectedStep ? 'Status Saat Ini' : ($status === 'approved' ? 'Status Saat Ini' : 'Menunggu') }}
                                </span>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </div>

            {{-- Detail --}}
            <div class="reveal bg-white dark:bg-neutral-900 rounded-3xl border border-slate-200 dark:border-neutral-700 shadow-lg p-6 sm:p-8" style="transition-delay:0.1s">
                <h2 class="font-display font-bold text-lg text-slate-900 dark:text-neutral-100 mb-5 flex items-center gap-2">
                    <i class="ti ti-file-text text-xl text-emerald-600 dark:text-emerald-400"></i>
                    Detail Pendaftaran
                </h2>
                @php
                    $labels = [
                        'nama_daftar' => 'Nama Terdaftar',
                        'nama' => 'Nama',
                        'nama_lembaga' => 'Nama Lembaga',
                        'nik' => 'NIK',
                        'npwp' => 'NPWP',
                        'nomor_akta' => 'Nomor Akta',
                        'nama_pimpinan' => 'Pimpinan / Penanggung Jawab',
                        'tempat_lahir' => 'Tempat Lahir',
                        'tanggal_lahir' => 'Tanggal Lahir',
                        'jenis_kelamin' => 'Jenis Kelamin',
                        'alamat' => 'Alamat',
                        'no_hp' => 'No. HP',
                        'email' => 'Email',
                    ];
                @endphp
                <dl class="space-y-3 text-sm">
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-500 dark:text-neutral-400 flex items-center gap-1.5"><i class="ti ti-hash text-base"></i>Kode Pendaftaran</dt>
                        <dd class="font-mono font-semibold text-slate-900 dark:text-neutral-100 text-right">{{ $registration->kode }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-500 dark:text-neutral-400 flex items-center gap-1.5"><i class="ti ti-category text-base"></i>Jenis</dt>
                        <dd class="font-semibold text-slate-900 dark:text-neutral-100 text-right">
                            {{ $registration->tipe === 'muzaki' ? 'Muzaki' : 'Mustahik' }} — {{ ucfirst($registration->kategori) }}
                        </dd>
                    </div>
                    @foreach ($registration->data as $key => $value)
                        @if (in_array($key, ['nama_daftar', 'password_hash', 'dokumen'], true) || $value === null || $value === '' || is_array($value))
                            @continue
                        @endif
                        <div class="flex justify-between gap-4">
                            <dt class="text-slate-500 dark:text-neutral-400 flex items-center gap-1.5"><i class="ti ti-point text-base"></i>{{ $labels[$key] ?? ucwords(str_replace('_', ' ', $key)) }}</dt>
                            <dd class="font-semibold text-slate-900 dark:text-neutral-100 text-right">
                                {{ $key === 'jenis_kelamin' ? ($value === 'L' ? 'Laki-laki' : 'Perempuan') : ($key === 'tanggal_lahir' ? \Carbon\Carbon::parse($value)->translatedFormat('d F Y') : $value) }}
                            </dd>
                        </div>
                    @endforeach
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-500 dark:text-neutral-400 flex items-center gap-1.5"><i class="ti ti-calendar text-base"></i>Tanggal Daftar</dt>
                        <dd class="font-semibold text-slate-900 dark:text-neutral-100 text-right">{{ $registration->created_at->translatedFormat('d F Y, H:i') }}</dd>
                    </div>
                    @if ($registration->terms_accepted_at)
                        <div class="flex justify-between gap-4 pt-2 border-t border-slate-100 dark:border-neutral-800">
                            <dt class="text-slate-500 dark:text-neutral-400 flex items-center gap-1.5"><i class="ti ti-shield-lock text-base text-emerald-600 dark:text-emerald-400"></i>Persetujuan &amp; Keamanan Data</dt>
                            <dd class="font-semibold text-emerald-700 dark:text-emerald-400 text-right">
                                Disetujui (v{{ $registration->terms_version ?? '1.0' }}) &middot; Terenkripsi
                            </dd>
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
                <a href="{{ route('public.registrasi.pilih') }}"
                   class="px-6 py-3 bg-emerald-700 hover:bg-emerald-600 text-white font-semibold text-sm rounded-2xl shadow-lg shadow-emerald-900/20 transition-all inline-flex items-center gap-2">
                    <i class="ti ti-user-plus text-base"></i>
                    Daftar Baru
                </a>
            </div>
        </div>
    </section>

</x-landing-layout>