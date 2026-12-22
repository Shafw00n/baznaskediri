<x-app-layout>
    <x-slot name="title">
        {{ __('Detail Registrasi') }}
    </x-slot>

    @php
        $user = Auth::user();
        $canVerify = $user?->hasPermission(\App\Enums\PermissionEnum::VERIFY_REGISTRASI) ?? false;
        $canViewMuzakis = $user?->hasPermission(\App\Enums\PermissionEnum::VIEW_MUZAKIS) ?? false;
        $canViewMustahiks = $user?->hasPermission(\App\Enums\PermissionEnum::VIEW_MUSTAHIKS) ?? false;

        $regData = is_array($registration->data) ? $registration->data : [];
        $displayName = $regData['nama_daftar'] ?? ($regData['nama'] ?? '-');
        $instansiName = $regData['lembaga_instansi'] ?? ($regData['nama_lembaga'] ?? null);

        $isPending = $registration->status === \App\Enums\StatusRegistrasiEnum::PENDING_VERIFIKASI;
        $isApproved = $registration->status === \App\Enums\StatusRegistrasiEnum::APPROVED;
        $isRejected = $registration->status === \App\Enums\StatusRegistrasiEnum::REJECTED;

        $statusBadge = $isPending
            ? 'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300'
            : ($isApproved
                ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300'
                : 'bg-rose-100 text-rose-800 dark:bg-rose-950/60 dark:text-rose-300');

        $rawKel = $regData['kelurahan'] ?? '';
        $initialKelurahan = old('kelurahan', ! ctype_digit((string) $rawKel) ? $rawKel : '');
        $initialKecamatan = old('kecamatan', $regData['kecamatan'] ?? '');
        $defaultKategori = old('kategori', $registration->kategori === 'lembaga' ? 'lainnya' : 'miskin');

        $knownKeys = [
            'nama_daftar', 'nama', 'nik', 'nip', 'npwp', 'nomor_akta',
            'nama_lembaga', 'lembaga_instansi', 'nama_pimpinan',
            'tempat_lahir', 'tanggal_lahir', 'jenis_kelamin', 'pekerjaan',
            'alamat', 'alamat_rumah', 'kecamatan', 'kelurahan', 'rt', 'rw',
            'no_hp', 'email', 'password_hash', 'dokumen', 'catatan_verifikasi',
        ];
    @endphp

    <div class="p-4 sm:p-6 space-y-6">
        <div class="grid gap-6 lg:grid-cols-3">
            {{-- Kiri: Data Pendaftar Terstruktur --}}
            <div class="lg:col-span-2 rounded-2xl border border-slate-200 dark:border-neutral-800 bg-white dark:bg-neutral-900 shadow-sm overflow-hidden">
                <div class="px-6 py-5 border-b border-slate-100 dark:border-neutral-800 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 class="text-lg font-bold text-slate-900 dark:text-neutral-100">{{ $displayName }}</h1>
                        @if ($instansiName && $instansiName !== $displayName)
                            <p class="text-xs font-semibold text-emerald-700 dark:text-emerald-400 mt-0.5">{{ $instansiName }}</p>
                        @endif
                        <p class="text-xs text-slate-500 dark:text-neutral-400 font-mono mt-1">
                            Kode {{ $registration->kode }}, terdaftar {{ $registration->created_at->translatedFormat('d F Y, H:i') }}
                        </p>
                    </div>
                    <div class="flex items-center gap-2">
                        <a href="{{ route('verifikasi.registrasi.index') }}">
                            <x-secondary-button type="button">{{ __('Kembali') }}</x-secondary-button>
                        </a>
                        <span class="px-3 py-1 text-xs font-semibold rounded-full {{ $statusBadge }}">
                            {{ $registration->status->label() }}
                        </span>
                    </div>
                </div>

                <div class="p-6 space-y-6 text-sm">
                    {{-- Ringkasan Jenis & Akun --}}
                    <div class="grid sm:grid-cols-2 gap-4 rounded-xl border border-slate-100 dark:border-neutral-800 bg-slate-50/70 dark:bg-neutral-800/50 p-4">
                        <div>
                            <dt class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Jenis Pendaftaran</dt>
                            <dd class="mt-1 font-semibold text-slate-900 dark:text-neutral-100">
                                @if ($registration->tipe === 'muzaki_upz')
                                    Muzaki / UPZ (Portal Berakun, {{ ucfirst($registration->kategori) }})
                                @elseif ($registration->tipe === 'muzaki')
                                    Muzaki ({{ ucfirst($registration->kategori) }})
                                @else
                                    Mustahik ({{ ucfirst($registration->kategori) }})
                                @endif
                            </dd>
                        </div>

                        <div>
                            <dt class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Integrasi Sistem</dt>
                            <dd class="mt-1">
                                @if ($isApproved && $registration->muzaki)
                                    @if ($canViewMuzakis)
                                        <a href="{{ route('muzakis.show', $registration->muzaki) }}" class="font-semibold text-emerald-700 hover:underline dark:text-emerald-400">
                                            Terdaftar sebagai Muzakki &rarr;
                                        </a>
                                    @else
                                        <span class="font-semibold text-emerald-700 dark:text-emerald-400">Terdaftar sebagai Muzakki</span>
                                    @endif
                                @elseif ($isApproved && $registration->mustahik)
                                    @if ($canViewMustahiks)
                                        <a href="{{ route('mustahiks.show', $registration->mustahik) }}" class="font-semibold text-emerald-700 hover:underline dark:text-emerald-400">
                                            Terdaftar sebagai Mustahik {{ $registration->mustahik->nrm ? '(' . $registration->mustahik->nrm . ')' : '' }} &rarr;
                                        </a>
                                    @else
                                        <span class="font-semibold text-emerald-700 dark:text-emerald-400">
                                            Terdaftar sebagai Mustahik {{ $registration->mustahik->nrm ? '(' . $registration->mustahik->nrm . ')' : '' }}
                                        </span>
                                    @endif
                                @elseif ($registration->tipe === 'muzaki_upz')
                                    <span class="text-xs text-slate-600 dark:text-neutral-300">Akun Portal UPZ dibuat otomatis saat disetujui</span>
                                @elseif ($registration->user_id)
                                    <span class="text-xs text-sky-700 dark:text-sky-400 font-medium">Terhubung ke Akun Portal Mustahik</span>
                                @else
                                    <span class="text-xs text-slate-500">Menunggu aktivasi data</span>
                                @endif
                            </dd>
                        </div>
                    </div>

                    {{-- Identitas & Kontak --}}
                    <div>
                        <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-neutral-400 mb-3">Identitas &amp; Kontak</h2>
                        <dl class="grid sm:grid-cols-2 gap-x-8 gap-y-4">
                            <div>
                                <dt class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">NIK</dt>
                                <dd class="mt-0.5 font-mono font-medium text-slate-900 dark:text-neutral-100">{{ $registration->nik ?? ($regData['nik'] ?? '-') }}</dd>
                            </div>
                            <div>
                                <dt class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">No. HP / WhatsApp</dt>
                                <dd class="mt-0.5 font-medium text-slate-900 dark:text-neutral-100">{{ $regData['no_hp'] ?? '-' }}</dd>
                            </div>
                            <div>
                                <dt class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Email</dt>
                                <dd class="mt-0.5 font-medium text-slate-900 dark:text-neutral-100">{{ $regData['email'] ?? '-' }}</dd>
                            </div>
                            @if (! empty($regData['jenis_kelamin']))
                                <div>
                                    <dt class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Jenis Kelamin</dt>
                                    <dd class="mt-0.5 font-medium text-slate-900 dark:text-neutral-100">{{ $regData['jenis_kelamin'] === 'L' ? 'Laki-laki' : 'Perempuan' }}</dd>
                                </div>
                            @endif
                            @if (! empty($regData['tempat_lahir']) || ! empty($regData['tanggal_lahir']))
                                <div>
                                    <dt class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Tempat / Tanggal Lahir</dt>
                                    <dd class="mt-0.5 font-medium text-slate-900 dark:text-neutral-100">
                                        {{ $regData['tempat_lahir'] ?? '-' }}
                                        @if (! empty($regData['tanggal_lahir']))
                                            , {{ \Carbon\Carbon::parse($regData['tanggal_lahir'])->translatedFormat('d F Y') }}
                                        @endif
                                    </dd>
                                </div>
                            @endif
                            @if (! empty($regData['pekerjaan']))
                                <div>
                                    <dt class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Pekerjaan</dt>
                                    <dd class="mt-0.5 font-medium text-slate-900 dark:text-neutral-100">{{ $regData['pekerjaan'] }}</dd>
                                </div>
                            @endif
                            @if (! empty($regData['lembaga_instansi'] ?? $regData['nama_lembaga'] ?? null))
                                <div>
                                    <dt class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Lembaga / Instansi</dt>
                                    <dd class="mt-0.5 font-medium text-slate-900 dark:text-neutral-100">{{ $regData['lembaga_instansi'] ?? $regData['nama_lembaga'] }}</dd>
                                </div>
                            @endif
                            @if (! empty($regData['nama_pimpinan']))
                                <div>
                                    <dt class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Pimpinan / Penanggung Jawab</dt>
                                    <dd class="mt-0.5 font-medium text-slate-900 dark:text-neutral-100">{{ $regData['nama_pimpinan'] }}</dd>
                                </div>
                            @endif
                            @if (! empty($regData['nip']))
                                <div>
                                    <dt class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">NIP</dt>
                                    <dd class="mt-0.5 font-mono font-medium text-slate-900 dark:text-neutral-100">{{ $regData['nip'] }}</dd>
                                </div>
                            @endif
                            @if (! empty($regData['npwp']))
                                <div>
                                    <dt class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">NPWP</dt>
                                    <dd class="mt-0.5 font-mono font-medium text-slate-900 dark:text-neutral-100">{{ $regData['npwp'] }}</dd>
                                </div>
                            @endif
                            @if (! empty($regData['nomor_akta']))
                                <div>
                                    <dt class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Nomor Akta</dt>
                                    <dd class="mt-0.5 font-mono font-medium text-slate-900 dark:text-neutral-100">{{ $regData['nomor_akta'] }}</dd>
                                </div>
                            @endif
                        </dl>
                    </div>

                    {{-- Alamat & Wilayah --}}
                    <div class="pt-5 border-t border-slate-100 dark:border-neutral-800">
                        <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-neutral-400 mb-2">Alamat &amp; Wilayah</h2>
                        <p class="text-slate-900 dark:text-neutral-100 font-medium">
                            {{ $regData['alamat_rumah'] ?? ($regData['alamat'] ?? '-') }}
                        </p>
                        @php
                            $kelShow = ! empty($regData['kelurahan']) && ! ctype_digit((string) $regData['kelurahan']) ? $regData['kelurahan'] : null;
                            $kecShow = $regData['kecamatan'] ?? null;
                            $rtRwText = (! empty($regData['rt']) || ! empty($regData['rw']))
                                ? 'RT ' . ($regData['rt'] ?: '00') . '/RW ' . ($regData['rw'] ?: '00')
                                : null;
                            $wilayahParts = array_filter([$rtRwText, $kelShow, $kecShow]);
                        @endphp
                        @if ($wilayahParts !== [])
                            <p class="mt-1 text-xs text-slate-500 dark:text-neutral-400">
                                {{ implode(', ', $wilayahParts) }}
                            </p>
                        @endif
                    </div>

                    {{-- Field Tambahan bila ada --}}
                    @php
                        $extraFields = collect($regData)->filter(fn ($v, $k) => ! in_array($k, $knownKeys, true) && $v !== null && $v !== '' && ! is_array($v));
                    @endphp
                    @if ($extraFields->isNotEmpty())
                        <div class="pt-5 border-t border-slate-100 dark:border-neutral-800">
                            <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-neutral-400 mb-3">Informasi Lainnya</h2>
                            <dl class="grid sm:grid-cols-2 gap-x-8 gap-y-3">
                                @foreach ($extraFields as $key => $value)
                                    <div>
                                        <dt class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">{{ ucwords(str_replace('_', ' ', $key)) }}</dt>
                                        <dd class="mt-0.5 font-medium text-slate-900 dark:text-neutral-100">{{ $value }}</dd>
                                    </div>
                                @endforeach
                            </dl>
                        </div>
                    @endif

                    @if ($registration->alasan_tolak)
                        <div class="rounded-xl border border-rose-200 bg-rose-50 dark:border-rose-900/60 dark:bg-rose-950/30 p-4">
                            <dt class="text-[11px] font-bold uppercase tracking-wide text-rose-700 dark:text-rose-300">Alasan Penolakan</dt>
                            <dd class="mt-1 text-rose-800 dark:text-rose-200">{{ $registration->alasan_tolak }}</dd>
                        </div>
                    @endif

                    @if (! empty($regData['catatan_verifikasi']))
                        <div class="rounded-xl border border-emerald-200 bg-emerald-50 dark:border-emerald-900/60 dark:bg-emerald-950/30 p-4">
                            <dt class="text-[11px] font-bold uppercase tracking-wide text-emerald-700 dark:text-emerald-300">Catatan Verifikator</dt>
                            <dd class="mt-1 text-emerald-900 dark:text-emerald-200">{{ $regData['catatan_verifikasi'] }}</dd>
                        </div>
                    @endif

                    {{-- Dokumen Pembuktian --}}
                    @php
                        $regDocs = is_array($regData['dokumen'] ?? null) ? $regData['dokumen'] : [];
                        $docLabels = [
                            'ktp' => 'Foto / Scan KTP',
                            'kk' => 'Foto / Scan Kartu Keluarga (KK)',
                            'sktm' => 'Scan Surat Keterangan Tidak Mampu (SKTM)',
                        ];
                    @endphp
                    <div class="pt-5 border-t border-slate-100 dark:border-neutral-800">
                        <h3 class="text-xs font-bold text-slate-500 dark:text-neutral-400 uppercase tracking-wider mb-3">Dokumen Pembuktian</h3>
                        @if ($regDocs !== [])
                            <div class="grid sm:grid-cols-3 gap-3">
                                @foreach ($docLabels as $docKey => $docTitle)
                                    @if (! empty($regDocs[$docKey]))
                                        <a href="{{ \Illuminate\Support\Facades\URL::temporarySignedRoute('file.download', now()->addMinutes(60), ['path' => $regDocs[$docKey]]) }}"
                                            target="_blank"
                                            class="flex items-center justify-between gap-2 p-3 rounded-xl border border-emerald-200 dark:border-emerald-800 bg-emerald-50/50 dark:bg-emerald-950/30 hover:bg-emerald-100/70 transition-colors">
                                            <span class="text-xs font-semibold text-emerald-900 dark:text-emerald-200">{{ $docTitle }}</span>
                                            <span class="text-xs font-bold text-emerald-700 dark:text-emerald-400 shrink-0">Lihat / Unduh &rarr;</span>
                                        </a>
                                    @else
                                        <div class="flex items-center justify-between gap-2 p-3 rounded-xl border border-slate-200 dark:border-neutral-700 bg-slate-50 dark:bg-neutral-800/50 text-slate-400">
                                            <span class="text-xs">{{ $docTitle }}</span>
                                            <span class="text-[11px]">Tidak ada</span>
                                        </div>
                                    @endif
                                @endforeach
                            </div>
                        @else
                            <p class="text-xs text-slate-400">Belum ada dokumen KTP / KK / SKTM terlampir pada pendaftaran ini.</p>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Kanan: Panel Keputusan Verifikasi --}}
            <div class="space-y-4 self-start">
                <div class="rounded-2xl border border-slate-200 dark:border-neutral-800 bg-white dark:bg-neutral-900 shadow-sm overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-100 dark:border-neutral-800">
                        <h3 class="text-sm font-bold text-slate-900 dark:text-neutral-100 uppercase tracking-wide">Keputusan Verifikasi</h3>
                    </div>
                    <div class="p-6">
                        @if ($isPending)
                            @if ($canVerify)
                                <div class="mb-4 rounded-xl border border-slate-200 dark:border-neutral-700 bg-slate-50 dark:bg-neutral-800/60 p-3 text-xs text-slate-600 dark:text-neutral-300">
                                    @if ($registration->tipe === 'muzaki_upz')
                                        Menyetujui pendaftaran akan membuat data <strong>Muzakki</strong> dan mengaktifkan akun <strong>Portal Muzaki / UPZ</strong>.
                                    @elseif ($registration->tipe === 'muzaki')
                                        Menyetujui pendaftaran akan memasukkan pendaftar ke daftar <strong>Muzakki</strong>.
                                    @else
                                        Menyetujui pendaftaran akan membuat/mengaktifkan data <strong>Mustahik (NRM otomatis)</strong> dan menautkan akun Portal Mustahik jika tersedia.
                                    @endif
                                </div>

                                <form id="verifikasi-registrasi-form"
                                    method="POST"
                                    action="{{ route('verifikasi.registrasi.verify', $registration) }}"
                                    x-data="{
                                        decision: '{{ old('decision', 'approved') }}',
                                        kecamatan: @js($initialKecamatan),
                                        kelurahan: @js($initialKelurahan),
                                        wilayah: @js($wilayahData),
                                        get kelurahanOptions() {
                                            if (!this.kecamatan || !this.wilayah[this.kecamatan]) return [];
                                            return Object.keys(this.wilayah[this.kecamatan]);
                                        }
                                    }">
                                    @csrf

                                    <div class="space-y-2.5 mb-4">
                                        <label class="flex items-center gap-2 text-sm text-slate-700 dark:text-neutral-200 cursor-pointer">
                                            <input type="radio" name="decision" value="approved" x-model="decision"
                                                class="text-emerald-600 focus:ring-emerald-500">
                                            <span class="font-semibold text-emerald-700 dark:text-emerald-400">Terima &amp; aktifkan</span>
                                        </label>
                                        <label class="flex items-center gap-2 text-sm text-slate-700 dark:text-neutral-200 cursor-pointer">
                                            <input type="radio" name="decision" value="rejected" x-model="decision"
                                                class="text-rose-600 focus:ring-rose-500">
                                            <span class="font-semibold text-rose-700 dark:text-rose-400">Tolak pendaftaran</span>
                                        </label>
                                    </div>

                                    @if ($registration->tipe === 'mustahik')
                                        <div x-show="decision === 'approved'" class="space-y-3 mb-4 rounded-xl border border-emerald-200 dark:border-emerald-900/50 bg-emerald-50/40 dark:bg-emerald-950/20 p-3.5">
                                            <p class="text-[11px] font-bold uppercase tracking-wide text-emerald-800 dark:text-emerald-300">Klasifikasi Mustahik</p>

                                            <div>
                                                <label class="block text-xs font-medium text-slate-700 dark:text-neutral-300 mb-1">Kategori Mustahik</label>
                                                <select name="kategori" class="w-full rounded-lg border-slate-200 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100 text-xs focus:border-emerald-500 focus:ring-emerald-500">
                                                    @foreach ($kategoriOptions as $katVal => $katLabel)
                                                        <option value="{{ $katVal }}" @selected($defaultKategori === $katVal)>{{ $katLabel }}</option>
                                                    @endforeach
                                                </select>
                                            </div>

                                            <div>
                                                <label class="block text-xs font-medium text-slate-700 dark:text-neutral-300 mb-1">Desil Kesejahteraan (Opsional)</label>
                                                <select name="desil" class="w-full rounded-lg border-slate-200 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100 text-xs focus:border-emerald-500 focus:ring-emerald-500">
                                                    <option value="">Belum ditetapkan</option>
                                                    @for ($d = 1; $d <= 10; $d++)
                                                        <option value="{{ $d }}" @selected((int) old('desil') === $d)>Desil {{ $d }}</option>
                                                    @endfor
                                                </select>
                                            </div>

                                            <div>
                                                <label class="block text-xs font-medium text-slate-700 dark:text-neutral-300 mb-1">Kecamatan Kota Kediri</label>
                                                <select name="kecamatan" x-model="kecamatan" @change="kelurahan = ''"
                                                    class="w-full rounded-lg border-slate-200 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100 text-xs focus:border-emerald-500 focus:ring-emerald-500">
                                                    <option value="">Gunakan data pendaftar</option>
                                                    @foreach ($kecamatanList as $kec)
                                                        <option value="{{ $kec }}">{{ $kec }}</option>
                                                    @endforeach
                                                </select>
                                            </div>

                                            <div>
                                                <label class="block text-xs font-medium text-slate-700 dark:text-neutral-300 mb-1">Kelurahan Kota Kediri</label>
                                                <select name="kelurahan" x-model="kelurahan"
                                                    class="w-full rounded-lg border-slate-200 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100 text-xs focus:border-emerald-500 focus:ring-emerald-500">
                                                    <option value="">Gunakan data pendaftar</option>
                                                    <template x-for="kel in kelurahanOptions" :key="kel">
                                                        <option :value="kel" x-text="kel" :selected="kel === kelurahan"></option>
                                                    </template>
                                                </select>
                                            </div>
                                        </div>
                                    @endif

                                    <div x-show="decision === 'approved'" class="mb-4">
                                        <label class="block text-xs font-medium text-slate-700 dark:text-neutral-300 mb-1">Catatan Verifikasi (Opsional)</label>
                                        <input type="text" name="catatan_verifikasi" value="{{ old('catatan_verifikasi') }}"
                                            placeholder="Contoh: Berkas KTP/SKTM sesuai"
                                            class="w-full rounded-lg border-slate-200 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100 text-xs focus:border-emerald-500 focus:ring-emerald-500">
                                    </div>

                                    <div x-show="decision === 'rejected'" x-cloak class="mb-4">
                                        <label class="block text-xs font-medium text-rose-700 dark:text-rose-400 mb-1">Alasan Penolakan (Wajib)</label>
                                        <textarea id="alasan-tolak" name="alasan_tolak" rows="3"
                                            placeholder="Tuliskan alasan penolakan agar pendaftar memahami kekurangan..."
                                            :disabled="decision !== 'rejected'"
                                            class="w-full rounded-lg border-slate-200 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100 focus:border-rose-500 focus:ring-rose-500 text-xs">{{ old('alasan_tolak') }}</textarea>
                                    </div>

                                    <button type="button" id="btn-simpan-keputusan"
                                        class="w-full px-4 py-2.5 bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-semibold rounded-xl shadow-sm transition-colors">
                                        Simpan Keputusan
                                    </button>
                                </form>

                                <script>
                                    document.getElementById('btn-simpan-keputusan')?.addEventListener('click', function () {
                                        const form = document.getElementById('verifikasi-registrasi-form');
                                        const decision = form.querySelector('input[name="decision"]:checked')?.value || 'approved';
                                        const alasanEl = document.getElementById('alasan-tolak');
                                        const isApprove = decision === 'approved';
                                        const registrantLabel = @js($displayName !== '-' ? $displayName : $registration->kode);

                                        if (!isApprove && (!alasanEl || !alasanEl.value.trim())) {
                                            Swal.fire({
                                                icon: 'warning',
                                                title: 'Alasan Penolakan Wajib Diisi',
                                                text: 'Silakan tuliskan alasan penolakan sebelum menyimpan keputusan.',
                                                confirmButtonText: 'Mengerti',
                                                confirmButtonColor: '#047857',
                                            });
                                            return;
                                        }

                                        Swal.fire({
                                            icon: isApprove ? 'question' : 'warning',
                                            title: isApprove ? 'Terima & Aktifkan Pendaftaran?' : 'Tolak Pendaftaran?',
                                            text: isApprove
                                                ? `Data pendaftar ${registrantLabel} akan diaktifkan dalam sistem.`
                                                : `Pendaftaran ${registrantLabel} akan ditandai ditolak.`,
                                            showCancelButton: true,
                                            confirmButtonText: isApprove ? 'Ya, Terima & Aktifkan' : 'Ya, Tolak',
                                            cancelButtonText: 'Batal',
                                            confirmButtonColor: isApprove ? '#047857' : '#dc2626',
                                            cancelButtonColor: '#64748b',
                                            reverseButtons: true,
                                        }).then((result) => {
                                            if (result.isConfirmed) {
                                                form.submit();
                                            }
                                        });
                                    });
                                </script>
                            @else
                                <p class="text-xs text-slate-500 dark:text-neutral-400">
                                    Anda memiliki hak akses lihat saja (diperlukan izin Verifikasi Registrasi untuk menyetujui atau menolak pendaftaran ini).
                                </p>
                            @endif
                        @else
                            <div class="space-y-3 text-xs text-slate-600 dark:text-neutral-300">
                                <p>
                                    Pendaftaran ini telah berstatus <strong>{{ $registration->status->label() }}</strong>
                                    @if ($registration->verified_at)
                                        pada {{ $registration->verified_at->translatedFormat('d F Y, H:i') }}.
                                    @endif
                                </p>
                                @if ($registration->verifier)
                                    <p class="text-slate-500">Verifikator: <strong class="text-slate-700 dark:text-neutral-200">{{ $registration->verifier->name }}</strong></p>
                                @endif

                                @if ($waUrl)
                                    <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer"
                                        class="mt-2 inline-flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 px-4 py-2.5 text-xs font-semibold text-white shadow-sm transition">
                                        Kirim Pemberitahuan WhatsApp
                                    </a>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
