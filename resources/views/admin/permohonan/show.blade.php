<x-app-layout>
    <x-slot name="title">
        {{ __('Detail Permohonan') }}
    </x-slot>

    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="p-6">
            @php
                    $badges = [
                        \App\Enums\StatusPermohonanEnum::PENDING_VERIFIKASI->value => ['Menunggu Verifikasi', 'bg-yellow-100 text-yellow-800'],
                        \App\Enums\StatusPermohonanEnum::VERIFIED->value => ['Terverifikasi', 'bg-blue-100 text-blue-800'],
                        \App\Enums\StatusPermohonanEnum::APPROVED->value => ['Disetujui', 'bg-emerald-100 text-emerald-800'],
                        \App\Enums\StatusPermohonanEnum::PROCESSED->value => ['Diproses', 'bg-teal-100 text-teal-800'],
                        \App\Enums\StatusPermohonanEnum::REJECTED->value => ['Ditolak', 'bg-red-100 text-red-800'],
                    ];
                    [$label, $cls] = $badges[$permohonan->status->value];
                @endphp
                <div class="flex justify-between items-center mb-4">
                    <div>
                        <h2 class="text-lg font-semibold text-gray-900 font-mono">{{ $permohonan->reference_number }}</h2>
                        <p class="text-sm text-gray-500">Diajukan {{ \Carbon\Carbon::parse($permohonan->created_at)->format('d/m/Y H:i') }}</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <a href="{{ route('permohonans.index') }}">
                            <x-secondary-button type="button">{{ __('Kembali') }}</x-secondary-button>
                        </a>
                        <span class="text-sm font-semibold text-gray-500">Status:</span>
                        <span class="px-2 py-1 text-xs font-semibold rounded {{ $cls }}">{{ $label }}</span>
                    </div>
                </div>

            <table class="min-w-full divide-y divide-gray-200">
                <tbody class="divide-y divide-gray-200">
                    <tr>
                        <td class="px-6 py-4 text-sm font-medium text-gray-900 w-1/4">NIK</td>
                        <td class="px-6 py-4 text-sm font-mono text-gray-700">{{ $permohonan->nik }}</td>
                    </tr>
                    <tr>
                        <td class="px-6 py-4 text-sm font-medium text-gray-900">Nama</td>
                        <td class="px-6 py-4 text-sm text-gray-500">{{ $permohonan->nama }}</td>
                    </tr>
                    <tr>
                        <td class="px-6 py-4 text-sm font-medium text-gray-900">Alamat &amp; Wilayah</td>
                        <td class="px-6 py-4 text-sm text-gray-600">
                            <div>{{ $permohonan->alamat ?: '-' }}</div>
                            @php
                                $kelShow = ! empty($permohonan->kelurahan) && ! ctype_digit((string) $permohonan->kelurahan) ? $permohonan->kelurahan : null;
                                $rtRwText = ($permohonan->rt || $permohonan->rw)
                                    ? 'RT ' . ($permohonan->rt ?: '00') . '/RW ' . ($permohonan->rw ?: '00')
                                    : null;
                                $wilayahParts = array_filter([$rtRwText, $kelShow, $permohonan->kecamatan]);
                            @endphp
                            @if ($wilayahParts !== [] || $permohonan->kode_pos)
                                <div class="mt-1 text-xs text-gray-500">
                                    {{ implode(', ', $wilayahParts) }}@if ($permohonan->kode_pos) ({{ $permohonan->kode_pos }})@endif
                                </div>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td class="px-6 py-4 text-sm font-medium text-gray-900">No. HP</td>
                        <td class="px-6 py-4 text-sm text-gray-500">{{ $permohonan->no_hp }}</td>
                    </tr>
                    <tr>
                        <td class="px-6 py-4 text-sm font-medium text-gray-900">Email</td>
                        <td class="px-6 py-4 text-sm text-gray-500">{{ $permohonan->email ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td class="px-6 py-4 text-sm font-medium text-gray-900">Program</td>
                        <td class="px-6 py-4 text-sm text-gray-500 font-semibold text-emerald-700">{{ $permohonan->program?->nama ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td class="px-6 py-4 text-sm font-medium text-gray-900">Nominal Diajukan</td>
                        <td class="px-6 py-4 text-sm font-bold text-gray-900">
                            Rp {{ number_format($permohonan->nominal_pengajuan ?? 0, 0, ',', '.') }}
                        </td>
                    </tr>
                    @if ($permohonan->nominal_disetujui !== null)
                    <tr>
                        <td class="px-6 py-4 text-sm font-medium text-gray-900">Nominal Disetujui</td>
                        <td class="px-6 py-4 text-sm font-bold text-emerald-600">
                            Rp {{ number_format($permohonan->nominal_disetujui, 0, ',', '.') }}
                        </td>
                    </tr>
                    @endif
                    <tr>
                        <td class="px-6 py-4 text-sm font-medium text-gray-900">Keterangan</td>
                        <td class="px-6 py-4 text-sm text-gray-500">{{ $permohonan->keterangan ?? '-' }}</td>
                    </tr>
                    @if ($permohonan->verified_at && $permohonan->verifier)
                        <tr>
                            <td class="px-6 py-4 text-sm font-medium text-gray-900">Diverifikasi Oleh</td>
                            <td class="px-6 py-4 text-sm text-gray-500">{{ $permohonan->verifier->name }}</td>
                        </tr>
                        <tr>
                            <td class="px-6 py-4 text-sm font-medium text-gray-900">Diverifikasi Pada</td>
                            <td class="px-6 py-4 text-sm text-gray-500">{{ \Carbon\Carbon::parse($permohonan->verified_at)->format('d/m/Y H:i') }}</td>
                        </tr>
                        @if ($permohonan->status === \App\Enums\StatusPermohonanEnum::REJECTED && $permohonan->rejection_reason)
                            <tr>
                                <td class="px-6 py-4 text-sm font-medium text-gray-900">Alasan Penolakan</td>
                                <td class="px-6 py-4 text-sm text-gray-500">{{ $permohonan->rejection_reason }}</td>
                            </tr>
                        @endif
                    @endif
                </tbody>
            </table>

            <h3 class="mt-8 mb-2 text-sm font-semibold text-gray-900">Dokumen Pendukung</h3>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tipe</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Ukuran</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse ($permohonan->files()->get() as $file)
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap">{{ $file->file_type->label() }}</td>
                                <td class="px-6 py-4 whitespace-nowrap">{{ number_format($file->file_size / 1024, 1) }} KB</td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <a href="{{ \Illuminate\Support\Facades\URL::temporarySignedRoute('file.download', now()->addMinutes(60), ['path' => $file->file_path]) }}"
                                        target="_blank" class="text-emerald-600 hover:text-emerald-900 underline">Download</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="px-6 py-4 text-center text-gray-500">Tidak ada dokumen.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($permohonan->suratPermohonan)
                <div class="mt-4 rounded-lg border border-sky-200 bg-sky-50 p-4">
                    <div class="flex items-center justify-between gap-4 flex-wrap">
                        <div>
                            <p class="text-sm font-semibold text-sky-900">Tercatat di Arsip Permohonan Kantor</p>
                            <p class="mt-0.5 text-xs text-sky-700">
                                No. Proposal: <span class="font-mono font-bold">{{ $permohonan->suratPermohonan->no_proposal ?: '-' }}</span>,
                                Status Arsip: {{ $permohonan->suratPermohonan->status_selesai }} ({{ $permohonan->suratPermohonan->keterangan }})
                            </p>
                        </div>
                        @if (Auth::user()?->hasPermission(\App\Enums\PermissionEnum::VIEW_ARSIP_SURAT))
                            <a href="{{ route('admin.administrasi.arsip-surat.index', ['tab' => 'permohonan']) }}"
                                class="text-xs font-semibold text-sky-800 hover:underline">Lihat di Arsip Surat &rarr;</a>
                        @endif
                    </div>
                </div>
            @elseif (Auth::user()?->hasPermission(\App\Enums\PermissionEnum::CREATE_ARSIP_SURAT))
                <form method="POST" action="{{ route('admin.administrasi.arsip-surat.permohonan.pull-online') }}"
                    class="mt-4 rounded-lg border border-amber-200 bg-amber-50/70 p-4 flex items-center justify-between gap-4 flex-wrap">
                    @csrf
                    <input type="hidden" name="permohonan_id" value="{{ $permohonan->id }}">
                    <div>
                        <p class="text-sm font-semibold text-amber-900">Belum Masuk Buku Arsip Permohonan Kantor</p>
                        <p class="mt-0.5 text-xs text-amber-800">Tarik permohonan ini ke Arsip Surat &amp; Permohonan Bidang IV tanpa mengetik ulang.</p>
                    </div>
                    <button type="submit"
                        class="rounded-lg bg-amber-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-amber-700 transition">
                        Tarik ke Arsip Kantor
                    </button>
                </form>
            @endif

            @if ($permohonan->mustahik)
                <div class="mt-6 rounded-lg border border-emerald-200 bg-emerald-50 p-4">
                    <div class="flex items-center justify-between gap-4 flex-wrap">
                        <div>
                            <p class="text-sm font-semibold text-emerald-800">Terdaftar sebagai Mustahik</p>
                            <p class="mt-1 text-sm text-emerald-700">{{ $permohonan->mustahik->nama }} ({{ collect([$permohonan->mustahik->kategori?->label(), $permohonan->mustahik->status?->label()])->filter()->implode(', ') }})</p>
                        </div>
                        <a href="{{ route('mustahiks.show', $permohonan->mustahik) }}" class="text-sm font-semibold text-emerald-700 hover:text-emerald-900 underline">Lihat data mustahik</a>
                    </div>
                </div>
            @elseif ($permohonan->status === \App\Enums\StatusPermohonanEnum::APPROVED && Auth::user()?->hasPermission(\App\Enums\PermissionEnum::VERIFY_PERMOHONANS))
                <form method="POST" action="{{ route('permohonans.convert', $permohonan) }}" class="mt-6 rounded-lg border border-emerald-200 bg-emerald-50 p-4">
                    @csrf
                    <p class="text-sm font-semibold text-emerald-800">Daftarkan sebagai Mustahik</p>
                    <p class="mt-1 text-sm text-emerald-700">Salin data permohonan ini ke master mustahik (nama, NIK, alamat, kontak tersalin otomatis).</p>
                    <div class="mt-3 flex items-center gap-3 flex-wrap">
                        <select name="kategori" required
                            class="rounded-md border-emerald-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 text-sm">
                            @foreach (\App\Enums\KategoriMustahikEnum::options() as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        <x-primary-button type="submit">{{ __('Daftarkan sebagai Mustahik') }}</x-primary-button>
                    </div>
                </form>
            @endif

            @auth
                @if (Auth::user()?->hasPermission(\App\Enums\PermissionEnum::VERIFY_PERMOHONANS) && in_array($permohonan->status->value, [
                    \App\Enums\StatusPermohonanEnum::PENDING_VERIFIKASI->value,
                    \App\Enums\StatusPermohonanEnum::VERIFIED->value,
                ], true))
                    <div class="mt-8 border-t border-gray-200 pt-6">
                        <h3 class="text-base font-bold text-gray-900 mb-2">Verifikasi Tim Asesmen & Pimpinan</h3>
                        <p class="text-xs text-gray-500 mb-4">Setujui permohonan dengan nominal yang disetujui (dapat disesuaikan) atau tolak permohonan.</p>

                        <div class="grid md:grid-cols-2 gap-6">
                            {{-- FORM APPROVAL DENGAN EDIT NOMINAL & KAS KELUAR --}}
                            <div class="bg-emerald-50/60 rounded-xl border border-emerald-200 p-5">
                                <h4 class="font-bold text-sm text-emerald-900 mb-3 flex items-center gap-1.5">
                                    <svg class="w-4 h-4 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                    Setujui Permohonan Bantuan
                                </h4>

                                <form method="POST" action="{{ route('permohonans.verify', $permohonan) }}" class="space-y-4">
                                    @csrf
                                    <input type="hidden" name="decision" value="{{ \App\Enums\StatusPermohonanEnum::APPROVED->value }}">

                                    <div>
                                        <label class="block text-xs font-semibold text-gray-700 mb-1">
                                            Nominal Disetujui (Rp) <span class="text-red-500">*</span>
                                        </label>
                                        <div class="relative">
                                            <span class="absolute left-3 top-1/2 -translate-y-1/2 font-bold text-gray-400 text-xs">Rp</span>
                                            <input type="number" name="nominal_disetujui" required min="0" step="5000"
                                                value="{{ old('nominal_disetujui', $permohonan->nominal_pengajuan ?? 0) }}"
                                                class="w-full pl-9 pr-3 py-2 text-sm rounded-lg border-gray-300 focus:border-emerald-500 focus:ring-emerald-500 font-bold text-emerald-800">
                                        </div>
                                        <p class="text-[11px] text-gray-500 mt-1">
                                            Pengajuan Pemohon: <span class="font-semibold text-gray-700">Rp {{ number_format($permohonan->nominal_pengajuan ?? 0, 0, ',', '.') }}</span> (Bisa diedit sesuai hasil asesmen).
                                        </p>
                                    </div>

                                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                        <div>
                                            <label class="block text-xs font-semibold text-gray-700 mb-1">Kategori Mustahik</label>
                                            <select name="kategori" class="w-full text-xs rounded-lg border-gray-300 focus:border-emerald-500 focus:ring-emerald-500">
                                                <option value="miskin">Miskin</option>
                                                <option value="fakir">Fakir</option>
                                                <option value="lainnya">Lainnya</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="block text-xs font-semibold text-gray-700 mb-1">Asnaf Penyaluran</label>
                                            <select name="asnaf" class="w-full text-xs rounded-lg border-gray-300 focus:border-emerald-500 focus:ring-emerald-500">
                                                @foreach ($asnafOptions as $asnafVal => $asnafLabel)
                                                    <option value="{{ $asnafVal }}" @selected(old('asnaf', 'miskin') === $asnafVal)>{{ $asnafLabel }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div>
                                            <label class="block text-xs font-semibold text-gray-700 mb-1">Sumber Dana</label>
                                            <select name="sumber_dana" class="w-full text-xs rounded-lg border-gray-300 focus:border-emerald-500 focus:ring-emerald-500">
                                                @foreach ($sumberDanaOptions as $sVal => $sLabel)
                                                    <option value="{{ $sVal }}" @selected(old('sumber_dana', 'zakat') === $sVal)>{{ $sLabel }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>

                                    <div class="pt-2">
                                        <label class="flex items-start gap-2 cursor-pointer">
                                            <input type="checkbox" name="auto_kas_keluar" value="1" checked class="mt-0.5 rounded text-emerald-600 focus:ring-emerald-500">
                                            <span class="text-xs text-gray-700 leading-tight">
                                                Otomatis daftarkan ke <strong>Data Mustahik</strong> dan langsung catat ke <strong>Kas Keluar Program</strong>
                                            </span>
                                        </label>
                                    </div>

                                    <div class="pt-2">
                                        <button type="submit"
                                            class="w-full py-2.5 px-4 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs rounded-lg shadow-sm transition-all flex items-center justify-center gap-2">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                            Setujui & Realisasikan Bantuan
                                        </button>
                                    </div>
                                </form>
                            </div>

                            {{-- FORM PENOLAKAN --}}
                            <div class="bg-red-50/60 rounded-xl border border-red-200 p-5">
                                <h4 class="font-bold text-sm text-red-900 mb-3 flex items-center gap-1.5">
                                    <svg class="w-4 h-4 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                    Tolak Permohonan
                                </h4>

                                <form method="POST" action="{{ route('permohonans.verify', $permohonan) }}" class="space-y-4">
                                    @csrf
                                    <input type="hidden" name="decision" value="{{ \App\Enums\StatusPermohonanEnum::REJECTED->value }}">

                                    <div>
                                        <label class="block text-xs font-semibold text-gray-700 mb-1">
                                            Alasan Penolakan <span class="text-red-500">*</span>
                                        </label>
                                        <textarea name="rejection_reason" required rows="4" maxlength="1000" placeholder="Tuliskan alasan penolakan secara jelas..."
                                            class="w-full text-xs rounded-lg border-gray-300 focus:border-red-500 focus:ring-red-500">{{ old('rejection_reason') }}</textarea>
                                    </div>

                                    <div class="pt-2">
                                        <button type="submit"
                                            class="w-full py-2.5 px-4 bg-red-600 hover:bg-red-700 text-white font-bold text-xs rounded-lg shadow-sm transition-all flex items-center justify-center gap-2">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                            Konfirmasi Tolak Permohonan
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                @endif
            @endauth
        </div>
    </div>
</x-app-layout>